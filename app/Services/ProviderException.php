<?php

namespace App\Services;

final class ProviderException extends \RuntimeException
{
    public function __construct(public readonly string $providerCode, public readonly int $retryAfter = 0, public readonly bool $retryable = false, public readonly bool $ambiguous = false)
    {
        parent::__construct($providerCode);
    }
}
