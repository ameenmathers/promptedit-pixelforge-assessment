<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class Generation extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['reference_images' => 'array', 'pricing' => 'array', 'usage' => 'array', 'rates' => 'array',
            'image_expires_at' => 'datetime', 'provider_completed_at' => 'datetime', 'settled_at' => 'datetime', 'synced_at' => 'datetime',
            'estimated_units' => 'integer', 'reserved_units' => 'integer', 'provider_cost_units' => 'integer', 'charge_units' => 'integer'];
    }

    public function terminal(): bool
    {
        return in_array($this->status, ['succeeded', 'failed'], true);
    }

    public function forClient(): array
    {
        return [
            'id' => $this->id, 'status' => $this->status, 'prompt' => $this->prompt,
            'size' => $this->size, 'quality' => $this->quality, 'reference_images' => $this->reference_images,
            'estimated_usd' => Money::usd($this->estimated_units),
            'actual_usd' => $this->charge_units === null ? null : Money::usd($this->charge_units),
            'image_url' => $this->image_url, 'image_expired' => $this->image_expires_at?->isPast() ?? false,
            'error_message' => $this->error_message, 'created_at' => $this->created_at->toIso8601String(),
            'usage' => $this->usage, 'rates' => $this->rates,
        ];
    }
}
