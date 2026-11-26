<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class Pixelforge
{
    public function pricing(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('pixelforge.pricing');
        }

        return Cache::remember('pixelforge.pricing', 60, fn () => $this->call('GET', '/pricing', authenticated: false));
    }

    public function create(array $payload, string $idempotency): array
    {
        return $this->call('POST', '/generations', $payload, $idempotency);
    }

    public function retrieve(string $id): array
    {
        return $this->call('GET', '/generations/'.rawurlencode($id));
    }

    public function usage(string $start, string $end): array
    {
        return $this->call('GET', '/usage', ['start_date' => $start, 'end_date' => $end]);
    }

    private function call(string $method, string $path, array $payload = [], ?string $idempotency = null, bool $authenticated = true): array
    {
        if ($authenticated && ! config('pixelforge.key')) {
            throw new ProviderException('provider_not_configured');
        }
        $client = Http::acceptJson()->asJson()->connectTimeout(5)->timeout(20);
        if ($authenticated) {
            $client = $client->withToken(config('pixelforge.key'));
        }
        if ($idempotency) {
            $client = $client->withHeaders(['Idempotency-Key' => $idempotency]);
        }
        try {
            $response = $method === 'GET'
                ? $client->get(rtrim(config('pixelforge.url'), '/').$path, $payload)
                : $client->post(rtrim(config('pixelforge.url'), '/').$path, $payload);
        } catch (ConnectionException) {
            throw new ProviderException('connection_error', 5, true, true);
        }
        if (! $response->successful()) {
            $code = (string) $response->json('error.code', 'provider_error');
            $status = $response->status();
            throw new ProviderException($code, max(1, min(3600, (int) $response->header('Retry-After'))),
                $status === 429 && $code !== 'daily_limit_exceeded' || $status >= 500,
                $status >= 500 && $code !== 'overloaded');
        }
        $data = $response->json();
        if (! is_array($data)) {
            throw new ProviderException('invalid_provider_response', 5, true, true);
        }

        return $data;
    }
}
