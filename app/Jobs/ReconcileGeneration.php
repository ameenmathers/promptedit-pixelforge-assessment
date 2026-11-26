<?php

namespace App\Jobs;

use App\Models\Generation;
use App\Services\GenerationFlow;
use App\Services\Pixelforge;
use App\Services\ProviderException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReconcileGeneration implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 30;

    public function __construct(public string $generationId) {}

    public function handle(Pixelforge $provider, GenerationFlow $flow): void
    {
        $g = Generation::find($this->generationId);
        if (! $g || $g->terminal() || $g->recovery_attempts >= 20) {
            return;
        }
        $g->increment('recovery_attempts');
        try {
            if ($g->provider_id) {
                $flow->apply($provider->retrieve($g->provider_id), $g->id);
            } else {
                $flow->submit($g);
            }
        } catch (ProviderException $e) {
            if ($e->retryable && $this->attempts() < $this->tries) {
                $this->release(max($e->retryAfter, 10 * $this->attempts()));
            }
            // Never release an uncertain reservation on a failed read.
            elseif (! $g->provider_id && ! $e->ambiguous && ! $e->retryable) {
                $flow->reject($g, $e->providerCode);
            }
            if ($g->fresh()->recovery_attempts >= 20 && ! $g->fresh()->terminal()) {
                $g->update(['error_message' => 'Automatic recovery has paused after repeated provider errors. Please contact the operator; your reservation is held until the provider confirms the result.']);
            }
        }
    }
}
