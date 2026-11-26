<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/** Integer picodollars: provider nanodollars and a 25% markup remain exact. */
final class Money
{
    public const SCALE = 1_000_000_000_000;

    public static function units(string $usd): int
    {
        return BigDecimal::of($usd)->multipliedBy(self::SCALE)->toBigInteger()->toInt();
    }

    public static function usd(int $units): string
    {
        return (string) BigDecimal::of($units)->dividedBy(self::SCALE, 12);
    }

    public static function cost(array $usage, array $rates): int
    {
        $total = BigDecimal::zero();
        foreach (['input_text_tokens', 'input_image_tokens', 'output_tokens', 'reasoning_tokens'] as $type) {
            if (! isset($usage[$type], $rates[$type]) || ! is_int($usage[$type]) || $usage[$type] < 0 || ! is_string($rates[$type]) || ! preg_match('/^\d+(\.\d+)?$/D', $rates[$type])) {
                throw new \UnexpectedValueException('Invalid provider token usage or rates.');
            }
            $total = $total->plus(BigDecimal::of($rates[$type])->multipliedBy($usage[$type])->dividedBy(1_000_000, 15));
        }

        // Pixelforge's documented exact provider cost has nine decimal places.
        return self::units((string) $total->toScale(9, RoundingMode::UNNECESSARY));
    }

    public static function charge(int $provider): int
    {
        return BigDecimal::of($provider)->multipliedBy('1.25')->toBigInteger()->toInt();
    }
}
