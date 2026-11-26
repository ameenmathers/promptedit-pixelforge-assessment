<?php

namespace App\Jobs;

use App\Models\Generation;
use App\Services\GenerationFlow;
use App\Services\ProviderException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SubmitGeneration implements ShouldQueue
{
    use Queueable;

    public int $tries = 8;

    public int $timeout = 30;

    public function __construct(public string $generationId) {}

    public function handle(GenerationFlow $flow): void
    {
        $g = Generation::find($this->generationId);
        if (! $g || $g->terminal() || $g->provider_id) {
            return;
        }
        try {
            $flow->submit($g);
        } catch (ProviderException $e) {
            if (! $e->retryable || (! $e->ambiguous && $this->attempts() >= $this->tries)) {
                $flow->reject($g, $e->providerCode);

                return;
            }
            // A timeout may mean the provider created the generation: keep its reservation
            // and idempotency key until reconciliation learns the authoritative result.
            $g->update(['error_message' => 'Waiting for the provider. This request will be retried safely.']);
            $this->release(max($e->retryAfter, min(300, 2 ** $this->attempts())) + random_int(0, 2));
        }
    }

    public function failed(?\Throwable $exception): void
    {
        Generation::whereKey($this->generationId)->where('status', 'submitting')->update([
            'error_message' => 'The provider has not confirmed this request yet. Recovery will retry the same request; no second charge is created.',
        ]);
    }
}
