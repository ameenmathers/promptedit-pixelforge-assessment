<?php

namespace App\Http\Controllers;

use App\Services\GenerationFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebhookController extends Controller
{
    public function __invoke(Request $request, GenerationFlow $flow)
    {
        $secret = config('pixelforge.webhook_secret');
        abort_unless(is_string($secret) && $secret !== '', 503);
        $raw = $request->getContent();
        abort_if(strlen($raw) > 100_000, 413);
        $signature = [];
        foreach (explode(',', (string) $request->header('Pixelforge-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $signature[$key] = $value;
        }
        $timestamp = $signature['t'] ?? '';
        abort_unless(ctype_digit($timestamp) && abs(time() - (int) $timestamp) <= 300
            && hash_equals(hash_hmac('sha256', $timestamp.'.'.$raw, $secret), $signature['v1'] ?? ''), 400);
        try {
            $event = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            abort(400);
        }
        abort_unless(is_array($event) && is_string($event['id'] ?? null) && strlen($event['id']) <= 255 && is_string($event['type'] ?? null), 400);
        if ($event['type'] === 'ping') {
            return response()->noContent();
        }
        abort_unless(in_array($event['type'], ['generation.processing', 'generation.succeeded', 'generation.failed'], true), 400);
        $object = $event['data']['object'] ?? null;
        abort_unless(is_array($object) && $event['type'] === 'generation.'.($object['status'] ?? ''), 400);
        DB::transaction(function () use ($event, $object, $flow) {
            if (! DB::table('webhook_events')->insertOrIgnore(['id' => $event['id'], 'type' => $event['type'],
                'provider_id' => $object['id'] ?? null, 'received_at' => now()])) {
                return;
            }
            $flow->apply($object);
        }, 3);

        return response()->noContent();
    }
}
