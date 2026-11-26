<?php

namespace Tests\Feature;

use App\Jobs\ReconcileGeneration;
use App\Jobs\SubmitGeneration;
use App\Models\Generation;
use App\Models\User;
use App\Services\GenerationFlow;
use App\Services\Pixelforge;
use App\Services\Pricing;
use App\Services\ProviderException;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GenerationBillingTest extends TestCase
{
    use RefreshDatabase;

    private array $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['pixelforge.key' => 'test-only-key', 'pixelforge.webhook_secret' => 'test-only-signing-secret']);
        Http::preventStrayRequests();
        Queue::fake();
        $this->pricing = json_decode(file_get_contents(base_path('tests/Fixtures/pricing.json')), true);
    }

    private function user(): User
    {
        return User::factory()->create(['balance_units' => Money::units('5')]);
    }

    private function input(): array
    {
        return ['request_key' => (string) Str::uuid(), 'prompt' => str_repeat('a', 400), 'size' => '1536x1024', 'quality' => 'high', 'reference_images' => ['https://example.com/one.png', 'https://example.com/two.png']];
    }

    private function create(?User $user = null): Generation
    {
        return app(GenerationFlow::class)->create($user ?? $this->user(), $this->input(), $this->pricing);
    }

    private function snapshot(Generation $g, string $status = 'succeeded'): array
    {
        return ['id' => 'gen_'.$g->id, 'object' => 'generation', 'status' => $status,
            'prompt' => $g->prompt, 'size' => $g->size, 'quality' => $g->quality, 'reference_images' => $g->reference_images,
            'metadata' => ['app_generation_id' => $g->id], 'rates' => $this->pricing['rates'],
            'usage' => $status === 'succeeded' ? ['input_text_tokens' => 115, 'input_image_tokens' => 1530, 'output_tokens' => 6450, 'reasoning_tokens' => 8000, 'total_tokens' => 16095] : null,
            'image_url' => $status === 'succeeded' ? 'https://pixelforge.promptedit.dev/images/test.png' : null,
            'image_url_expires_at' => $status === 'succeeded' ? now()->addDay()->toIso8601String() : null,
            'completed_at' => in_array($status, ['succeeded', 'failed']) ? now()->toIso8601String() : null,
            'error' => $status === 'failed' ? ['code' => 'generation_failed', 'message' => 'Failed'] : null];
    }

    private function webhook(array $event, ?int $timestamp = null, bool $valid = true)
    {
        $raw = json_encode($event);
        $timestamp ??= time();
        $sig = hash_hmac('sha256', $timestamp.'.'.$raw, $valid ? 'test-only-signing-secret' : 'wrong-secret');

        return $this->call('POST', '/webhooks/pixelforge', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_PIXELFORGE_SIGNATURE' => 't='.$timestamp.',v1='.$sig], content: $raw);
    }

    public function test_documented_maximum_and_markup_are_exact(): void
    {
        $input = $this->input();
        $quote = app(Pricing::class)->estimate($input['prompt'], $input['size'], $input['quality'], 2, $this->pricing);
        $this->assertSame('0.467343750000', $quote['maximum_usd']);
        $this->assertSame('0.373875000000', Money::usd(Money::cost(['input_text_tokens' => 115, 'input_image_tokens' => 1530, 'output_tokens' => 6450, 'reasoning_tokens' => 8000], $this->pricing['rates'])));
    }

    public function test_fractional_nanodollars_survive_the_markup(): void
    {
        $this->assertSame('0.000000001250', Money::usd(Money::charge(Money::units('0.000000001'))));
    }

    public function test_duplicate_requests_reserve_and_dispatch_once(): void
    {
        $user = $this->user();
        $input = $this->input();
        $flow = app(GenerationFlow::class);
        $one = $flow->create($user, $input, $this->pricing);
        $two = $flow->create($user, $input, $this->pricing);
        $this->assertSame($one->id, $two->id);
        $this->assertDatabaseCount('generations', 1);
        $this->assertDatabaseCount('credit_entries', 1);
        $this->assertSame(Money::units('5') - $one->reserved_units, $user->fresh()->balance_units);
        Queue::assertPushed(SubmitGeneration::class, 1);
    }

    public function test_changed_parameters_cannot_reuse_a_request_key(): void
    {
        $user = $this->user();
        $input = $this->input();
        app(GenerationFlow::class)->create($user, $input, $this->pricing);
        $input['prompt'] = 'Different';
        $this->expectException(ValidationException::class);
        app(GenerationFlow::class)->create($user, $input, $this->pricing);
    }

    public function test_duplicate_webhook_settles_one_charge_and_processing_cannot_regress_it(): void
    {
        $user = $this->user();
        $g = $this->create($user);
        $snap = $this->snapshot($g);
        $event = ['id' => 'evt_success', 'type' => 'generation.succeeded', 'data' => ['object' => $snap]];
        $this->webhook($event)->assertNoContent();
        $this->webhook($event)->assertNoContent();
        $this->webhook(['id' => 'evt_late', 'type' => 'generation.processing', 'data' => ['object' => $this->snapshot($g, 'processing')]])->assertNoContent();
        $this->assertSame('succeeded', $g->fresh()->status);
        $this->assertSame(Money::units('0.467343750000'), $g->fresh()->charge_units);
        $this->assertSame(Money::units('4.532656250000'), $user->fresh()->balance_units);
        $this->assertSame(1, DB::table('credit_entries')->where('kind', 'settle')->count());
        $this->assertDatabaseCount('webhook_events', 2);
    }

    public function test_a_webhook_can_arrive_before_the_create_response(): void
    {
        $user = $this->user();
        $g = $this->create($user);
        $flow = app(GenerationFlow::class);
        $flow->apply($this->snapshot($g));
        $flow->apply($this->snapshot($g, 'queued'), $g->id);
        $this->assertSame('succeeded', $g->fresh()->status);
        $this->assertSame(1, DB::table('credit_entries')->where('kind', 'settle')->count());
    }

    public function test_failed_generations_release_the_entire_reservation(): void
    {
        $user = $this->user();
        $g = $this->create($user);
        app(GenerationFlow::class)->apply($this->snapshot($g, 'failed'));
        $this->assertSame(0, $g->fresh()->charge_units);
        $this->assertSame(Money::units('5'), $user->fresh()->balance_units);
    }

    public function test_webhooks_reject_bad_and_stale_signatures(): void
    {
        $g = $this->create();
        $e = ['id' => 'evt_forged', 'type' => 'generation.succeeded', 'data' => ['object' => $this->snapshot($g)]];
        $this->webhook($e, valid: false)->assertStatus(400);
        $this->webhook($e, time() - 301)->assertStatus(400);
        $this->assertDatabaseCount('webhook_events', 0);
        $this->assertNull($g->fresh()->charge_units);
    }

    public function test_polling_recovers_a_missed_webhook(): void
    {
        $g = $this->create();
        $snap = $this->snapshot($g);
        $g->update(['provider_id' => $snap['id'], 'status' => 'processing']);
        Http::fake(['*/generations/*' => Http::response($snap)]);
        (new ReconcileGeneration($g->id))->handle(app(Pixelforge::class), app(GenerationFlow::class));
        $this->assertSame('succeeded', $g->fresh()->status);
        $this->assertNotNull($g->fresh()->settled_at);
    }

    public function test_provider_retries_keep_the_same_idempotency_key(): void
    {
        $g = $this->create();
        $snap = $this->snapshot($g, 'queued');
        Http::fake(['*/generations' => Http::sequence()->push(['error' => ['code' => 'overloaded']], 503, ['Retry-After' => '2'])->push($snap, 202)]);
        try {
            app(GenerationFlow::class)->submit($g);
        } catch (ProviderException $e) {
            $this->assertTrue($e->retryable);
        }
        app(GenerationFlow::class)->submit($g->fresh());
        Http::assertSentCount(2);
        foreach (Http::recorded() as [$request]) {
            $this->assertSame($g->id, $request->header('Idempotency-Key')[0]);
        }
        $this->assertSame('queued', $g->fresh()->status);
    }

    public function test_balance_prevents_generating_and_topups_are_idempotent(): void
    {
        $user = User::factory()->create(['balance_units' => 0]);
        $flow = app(GenerationFlow::class);
        try {
            $flow->create($user, $this->input(), $this->pricing);
            $this->fail('Expected insufficient balance.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('generations', 0);
        }
        $flow->credit($user, 'same-topup', Money::units('5'));
        $flow->credit($user, 'same-topup', Money::units('5'));
        $this->assertSame(Money::units('5'), $user->fresh()->balance_units);
    }

    public function test_history_is_private_and_report_requires_admin(): void
    {
        $one = $this->user();
        $two = $this->user();
        $this->create($one);
        $this->actingAs($two)->getJson('/generations/status')->assertOk()->assertJsonCount(0, 'items');
        $this->get('/report')->assertForbidden();
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/studio')->assertRedirect('/login');
    }
}
