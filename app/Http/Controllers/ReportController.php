<?php

namespace App\Http\Controllers;

use App\Models\Generation;
use App\Models\User;
use App\Services\Pixelforge;
use App\Services\ProviderException;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function __invoke(Request $request, Pixelforge $provider)
    {
        abort_unless($request->user()->is_admin, 403);
        $data = $request->validate(['start_date' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date|before_or_equal:today']);
        $start = $data['start_date'] ?? now('UTC')->subDays(6)->toDateString();
        $end = $data['end_date'] ?? now('UTC')->toDateString();
        abort_if(CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) > 91, 422, 'Select at most 92 UTC days.');
        $rows = Generation::whereNotNull('provider_completed_at')->whereBetween('provider_completed_at', [$start.' 00:00:00', $end.' 23:59:59'])->get();
        $sum = fn ($group) => ['count' => $group->count(), 'provider_usd' => Money::usd((int) $group->sum('provider_cost_units')), 'charged_usd' => Money::usd((int) $group->sum('charge_units')), 'profit_usd' => Money::usd((int) $group->sum('charge_units') - (int) $group->sum('provider_cost_units'))];
        $byDay = $rows->groupBy(fn ($g) => $g->provider_completed_at->utc()->toDateString())->map(fn ($group, $date) => ['date' => $date, ...$sum($group)])->sortKeys()->values();
        $users = User::whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');
        $byUser = $rows->groupBy('user_id')->map(fn ($group, $id) => ['name' => $users[$id]->name, ...$sum($group)])->values();
        $byUserDay = $rows->groupBy(fn ($g) => $g->provider_completed_at->utc()->toDateString().'|'.$g->user_id)
            ->map(fn ($group) => ['date' => $group->first()->provider_completed_at->utc()->toDateString(),
                'name' => $users[$group->first()->user_id]->name, ...$sum($group)])->sortBy('date')->values();
        $remote = null;
        $remoteError = null;
        try {
            $remote = $provider->usage($start, $end);
        } catch (ProviderException) {
            $remoteError = 'Provider usage could not be fetched. Local totals are shown; reconciliation is unavailable.';
        }
        $localCost = (int) $rows->sum('provider_cost_units');
        $localDays = $byDay->keyBy('date');
        $dailyComparison = collect($remote['data'] ?? [])->map(fn ($day) => ['date' => $day['date'],
            'local_usd' => $localDays->get($day['date'])['provider_usd'] ?? Money::usd(0), 'provider_usd' => $day['cost_usd'],
            'difference_usd' => Money::usd(Money::units($localDays->get($day['date'])['provider_usd'] ?? '0') - Money::units($day['cost_usd']))])->values();

        return Inertia::render('Report', ['start' => $start, 'end' => $end, 'days' => $byDay, 'users' => $byUser, 'userDays' => $byUserDay,
            'dailyComparison' => $dailyComparison, 'dailyMatch' => $remote !== null && $dailyComparison->every(fn ($day) => $day['difference_usd'] === Money::usd(0)),
            'providerUsage' => $remote, 'providerError' => $remoteError, 'difference_usd' => $remote ? Money::usd($localCost - Money::units($remote['total']['cost_usd'])) : null]);
    }
}
