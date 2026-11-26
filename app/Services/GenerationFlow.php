<?php

namespace App\Services;

use App\Jobs\SubmitGeneration;
use App\Models\Generation;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class GenerationFlow
{
    public function create(User $user, array $input, array $pricing): Generation
    {
        return DB::transaction(function () use ($user, $input, $pricing) {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            $existing = Generation::where('user_id', $user->id)->where('request_key', $input['request_key'])->first();
            if ($existing) {
                foreach (['prompt', 'size', 'quality', 'reference_images'] as $key) {
                    if ($input[$key] !== $existing->$key) {
                        throw ValidationException::withMessages(['prompt' => 'This request was already used with different settings. Please submit a new request.']);
                    }
                }

                return $existing;
            }
            $quote = app(Pricing::class)->estimate($input['prompt'], $input['size'], $input['quality'], count($input['reference_images']), $pricing);
            if ($account->balance_units < $quote['reserved_units']) {
                throw ValidationException::withMessages(['balance' => 'Add demo credits to cover the maximum estimated price of $'.$quote['maximum_usd'].'.']);
            }
            $generation = Generation::create([
                'id' => (string) Str::uuid(), 'user_id' => $user->id, 'request_key' => $input['request_key'],
                'prompt' => $input['prompt'], 'size' => $input['size'], 'quality' => $input['quality'],
                'reference_images' => $input['reference_images'], 'pricing' => $pricing,
                'estimated_units' => $quote['estimated_units'], 'reserved_units' => $quote['reserved_units'],
            ]);
            $account->decrement('balance_units', $quote['reserved_units']);
            DB::table('credit_entries')->insert(['user_id' => $user->id, 'generation_id' => $generation->id,
                'kind' => 'reserve', 'amount_units' => -$quote['reserved_units'], 'idempotency_key' => 'reserve:'.$generation->id, 'created_at' => now(), 'updated_at' => now()]);
            SubmitGeneration::dispatch($generation->id)->afterCommit();

            return $generation;
        }, 3);
    }

    public function submit(Generation $generation): void
    {
        if ($generation->terminal() || $generation->provider_id) {
            return;
        }
        $snapshot = app(Pixelforge::class)->create([
            'prompt' => $generation->prompt, 'size' => $generation->size, 'quality' => $generation->quality,
            'reference_images' => $generation->reference_images,
            'metadata' => ['app_generation_id' => $generation->id],
        ], $generation->id);
        $this->apply($snapshot, $generation->id);
    }

    /** A single settlement path is shared by POST responses, webhooks and polling. */
    public function apply(array $snapshot, ?string $localId = null): void
    {
        $providerId = $snapshot['id'] ?? null;
        $status = $snapshot['status'] ?? null;
        if (! is_string($providerId) || ! str_starts_with($providerId, 'gen_') || ! in_array($status, ['queued', 'processing', 'succeeded', 'failed'], true)) {
            throw new \UnexpectedValueException('Invalid provider generation.');
        }
        $localId ??= $snapshot['metadata']['app_generation_id'] ?? null;
        $candidate = Generation::where('provider_id', $providerId)->first();
        if (! $candidate && is_string($localId)) {
            $candidate = Generation::find($localId);
        }
        if (! $candidate) {
            return;
        } // Another application/key's event cannot create a local bill.

        DB::transaction(function () use ($candidate, $snapshot, $providerId, $status) {
            // All balance-changing paths acquire locks in user -> generation order.
            $user = User::query()->lockForUpdate()->findOrFail($candidate->user_id);
            $g = Generation::query()->lockForUpdate()->findOrFail($candidate->id);
            if ($g->provider_id && $g->provider_id !== $providerId) {
                throw new \UnexpectedValueException('Provider id mismatch.');
            }
            foreach (['prompt', 'size', 'quality', 'reference_images'] as $key) {
                if (! array_key_exists($key, $snapshot) || $snapshot[$key] !== $g->$key) {
                    throw new \UnexpectedValueException('Provider request mismatch.');
                }
            }
            if ($g->terminal()) {
                return;
            }
            $g->provider_id = $providerId;
            $g->synced_at = now();
            $ranks = ['submitting' => 0, 'queued' => 1, 'processing' => 2, 'succeeded' => 3, 'failed' => 3];
            if ($ranks[$status] < $ranks[$g->status]) {
                $g->save();

                return;
            }
            $g->status = $status;
            $g->error_code = null;
            $g->error_message = null;
            if (in_array($status, ['succeeded', 'failed'], true)) {
                $providerCost = $status === 'succeeded' ? Money::cost($snapshot['usage'] ?? [], $snapshot['rates'] ?? []) : 0;
                $charge = Money::charge($providerCost);
                $refund = $g->reserved_units - $charge;
                $user->increment('balance_units', $refund);
                DB::table('credit_entries')->insert(['user_id' => $user->id, 'generation_id' => $g->id,
                    'kind' => 'settle', 'amount_units' => $refund, 'idempotency_key' => 'settle:'.$g->id,
                    'created_at' => now(), 'updated_at' => now()]);
                $g->provider_cost_units = $providerCost;
                $g->charge_units = $charge;
                $g->usage = $snapshot['usage'] ?? null;
                $g->rates = $snapshot['rates'] ?? null;
                $g->provider_completed_at = $snapshot['completed_at'] ?? now();
                $g->settled_at = now();
                $g->image_url = $status === 'succeeded' ? ($snapshot['image_url'] ?? null) : null;
                $g->image_expires_at = $snapshot['image_url_expires_at'] ?? null;
                if ($status === 'failed') {
                    $g->error_code = $snapshot['error']['code'] ?? 'generation_failed';
                    $g->error_message = 'The provider could not finish this image. You were not charged. Try a new generation.';
                }
            }
            $g->save();
        }, 3);
    }

    /** Only use for a definitive provider rejection which created no generation. */
    public function reject(Generation $candidate, string $code): void
    {
        DB::transaction(function () use ($candidate, $code) {
            $user = User::query()->lockForUpdate()->findOrFail($candidate->user_id);
            $g = Generation::query()->lockForUpdate()->findOrFail($candidate->id);
            if ($g->terminal() || $g->provider_id) {
                return;
            }
            $user->increment('balance_units', $g->reserved_units);
            DB::table('credit_entries')->insert(['user_id' => $user->id, 'generation_id' => $g->id,
                'kind' => 'release', 'amount_units' => $g->reserved_units, 'idempotency_key' => 'settle:'.$g->id, 'created_at' => now(), 'updated_at' => now()]);
            $g->update(['status' => 'failed', 'provider_cost_units' => 0, 'charge_units' => 0, 'settled_at' => now(),
                'error_code' => $code, 'error_message' => 'The request could not be accepted ('.$code.'). You were not charged. Please try again later.']);
        }, 3);
    }

    public function credit(User $user, string $key, int $units): void
    {
        DB::transaction(function () use ($user, $key, $units) {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            if (DB::table('credit_entries')->where('idempotency_key', $key)->exists()) {
                return;
            }
            if ($account->balance_units + $units > Money::units('1000')) {
                throw ValidationException::withMessages(['balance' => 'The demo balance limit is $1,000.']);
            }
            $account->increment('balance_units', $units);
            DB::table('credit_entries')->insert(['user_id' => $user->id, 'kind' => 'topup', 'amount_units' => $units,
                'idempotency_key' => $key, 'created_at' => now(), 'updated_at' => now()]);
        }, 3);
    }
}
