<?php

namespace App\Services;

use App\Support\Money;

final class Pricing
{
    public function estimate(string $prompt, string $size, string $quality, int $references, array $pricing): array
    {
        $tokens = $pricing['tokens'];
        $text = (int) ceil(mb_strlen($prompt) / $tokens['characters_per_text_token']);
        $reasoning = $tokens['reasoning'][$quality];
        $base = ['input_text_tokens' => $text, 'input_image_tokens' => $references * $tokens['per_reference_image'],
            'output_tokens' => $tokens['output'][$quality][$size], 'reasoning_tokens' => (int) ceil(($reasoning['min'] + $reasoning['max']) / 2)];
        $minimum = $base;
        $maximum = $base;
        $minimum['input_text_tokens'] = max(0, (int) floor($text * (1 - $tokens['text_token_variance'])));
        $maximum['input_text_tokens'] = (int) ceil($text * (1 + $tokens['text_token_variance']));
        $minimum['reasoning_tokens'] = $reasoning['min'];
        $maximum['reasoning_tokens'] = $reasoning['max'];
        $estimated = Money::charge(Money::cost($base, $pricing['rates']));
        $reserved = Money::charge(Money::cost($maximum, $pricing['rates']));

        return ['estimated_units' => $estimated, 'reserved_units' => $reserved,
            'estimate_usd' => Money::usd($estimated), 'maximum_usd' => Money::usd($reserved),
            'minimum_usd' => Money::usd(Money::charge(Money::cost($minimum, $pricing['rates']))), 'currency' => 'USD'];
    }
}
