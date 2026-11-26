<?php

namespace App\Http\Controllers;

use App\Models\Generation;
use App\Support\Money;
use Inertia\Inertia;

class DemoController extends Controller
{
    public function __invoke()
    {
        $examples = Generation::whereIn('id', config('pixelforge.demo_ids'))->whereNotNull('settled_at')->latest()->get();
        $provider = (int) $examples->sum('provider_cost_units');
        $charged = (int) $examples->sum('charge_units');

        return Inertia::render('Demo', ['examples' => $examples->map->forClient(),
            'totals' => ['provider_usd' => Money::usd($provider), 'charged_usd' => Money::usd($charged), 'profit_usd' => Money::usd($charged - $provider)]]);
    }
}
