<?php

namespace App\Http\Controllers;

use App\Jobs\ReconcileGeneration;
use App\Models\Generation;
use App\Services\GenerationFlow;
use App\Services\Pixelforge;
use App\Services\Pricing;
use App\Services\ProviderException;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class StudioController extends Controller
{
    public function index(Request $request, Pixelforge $provider)
    {
        $pricing = null;
        $pricingError = null;
        try {
            $pricing = $provider->pricing();
        } catch (ProviderException) {
            $pricingError = 'Pricing is temporarily unavailable. Refresh before starting a generation.';
        }
        $history = Generation::where('user_id', $request->user()->id)->latest()->paginate(12)->through(fn ($g) => $g->forClient());

        return Inertia::render('Studio', ['history' => $history, 'pricing' => $pricing, 'pricingError' => $pricingError, 'providerReady' => (bool) config('pixelforge.key')]);
    }

    private function input(Request $request, bool $withKey = false): array
    {
        return $request->validate(['prompt' => 'required|string|max:4000', 'size' => ['required', Rule::in(['1024x1024', '1536x1024', '1024x1536'])],
            'quality' => ['required', Rule::in(['low', 'medium', 'high'])], 'reference_images' => 'present|array|max:4',
            'reference_images.*' => 'required|url:http,https|max:2048', ...($withKey ? ['request_key' => 'required|uuid'] : [])]);
    }

    public function estimate(Request $request, Pixelforge $provider, Pricing $pricing)
    {
        $input = $this->input($request);
        try {
            return response()->json($pricing->estimate($input['prompt'], $input['size'], $input['quality'], count($input['reference_images']), $provider->pricing()));
        } catch (ProviderException) {
            return response()->json(['message' => 'Pricing is unavailable. Try again shortly.'], 503);
        }
    }

    public function store(Request $request, Pixelforge $provider, GenerationFlow $flow)
    {
        $input = $this->input($request, true);
        if (! config('pixelforge.key')) {
            throw ValidationException::withMessages(['provider' => 'The provider connection is not configured yet. Please try again after setup.']);
        }
        try {
            $flow->create($request->user(), $input, $provider->pricing());
        } catch (ProviderException) {
            throw ValidationException::withMessages(['provider' => 'Pricing is unavailable. No credits were reserved. Try again shortly.']);
        }

        return redirect()->route('studio')->with('notice', 'Your image request is queued. Its status will update here.');
    }

    public function refresh(Request $request)
    {
        $userId = $request->user()->id;
        if (Cache::add('reconcile:user:'.$userId, true, 20)) {
            Generation::where('user_id', $userId)->whereIn('status', ['submitting', 'queued', 'processing'])->where('recovery_attempts', '<', 20)
                ->where('updated_at', '<', now()->subSeconds(10))->limit(3)->get()->each(fn ($g) => ReconcileGeneration::dispatch($g->id));
        }

        return response()->json(['items' => Generation::where('user_id', $userId)->latest()->limit(12)->get()->map->forClient(), 'balance_usd' => Money::usd($request->user()->fresh()->balance_units)]);
    }

    public function topup(Request $request, GenerationFlow $flow)
    {
        $data = $request->validate(['request_key' => 'required|uuid']);
        $flow->credit($request->user(), 'topup:'.$request->user()->id.':'.$data['request_key'], Money::units('5'));

        return back()->with('notice', '$5 in demo credits added. No payment was taken.');
    }
}
