<?php

namespace Tests\Feature;

use App\Jobs\SubmitGeneration;
use App\Models\Generation;
use App\Models\User;
use App\Services\GenerationFlow;
use App\Services\Pricing;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private array $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 11, 26)->setTime(12, 0));
        config(['pixelforge.key' => 'test-only-key']);
        Http::preventStrayRequests();
        Queue::fake();
        $this->pricing = json_decode(file_get_contents(base_path('tests/Fixtures/pricing.json')), true);
        Http::fake(['*/pricing' => Http::response($this->pricing)]);
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->create(['balance_units' => Money::units('5'), ...$attributes]);
    }

    private function generation(User $user, string $prompt = 'A quiet courtyard'): Generation
    {
        return app(GenerationFlow::class)->create($user, ['request_key' => (string) Str::uuid(), 'prompt' => $prompt,
            'size' => '1024x1024', 'quality' => 'medium', 'reference_images' => []], $this->pricing);
    }

    private function settle(Generation $generation, string $completed, bool $failure = false, array $usage = [], ?array $rates = null): void
    {
        app(GenerationFlow::class)->apply(['id' => 'gen_'.$generation->id, 'status' => $failure ? 'failed' : 'succeeded',
            'prompt' => $generation->prompt, 'size' => $generation->size, 'quality' => $generation->quality, 'reference_images' => [],
            'metadata' => ['app_generation_id' => $generation->id], 'completed_at' => $completed,
            'usage' => $failure ? null : [...['input_text_tokens' => 20, 'input_image_tokens' => 0, 'output_tokens' => 1100, 'reasoning_tokens' => 400], ...$usage],
            'rates' => $rates ?? $this->pricing['rates'], 'image_url' => null]);
    }

    public function test_history_is_paginated_filtered_and_owned_by_the_signed_in_user(): void
    {
        $user = $this->account();
        for ($i = 0; $i < 13; $i++) {
            $g = $this->generation($user, 'Own image '.$i);
            $g->update(['status' => $i < 11 ? 'queued' : 'processing', 'created_at' => now()->subMinutes($i)]);
        }
        $this->generation($this->account(), 'Private other user prompt');
        $this->actingAs($user)->get('/history?per_page=10')->assertInertia(fn (Assert $page) => $page->component('History')
            ->has('history.data', 10)->where('history.total', 13)->where('history.last_page', 2)->where('history.data.0.prompt', 'Own image 0'));
        $this->get('/history?per_page=10&page=2')->assertInertia(fn (Assert $page) => $page
            ->has('history.data', 3)->where('history.current_page', 2)->where('history.data.0.prompt', 'Own image 10'));
        $this->get('/history?status=queued&per_page=10&page=2')->assertInertia(fn (Assert $page) => $page
            ->has('history.data', 1)->where('history.total', 11)->where('filters.status', 'queued')
            ->where('history.data.0.status', 'queued')->where('history.prev_page_url', fn ($url) => str_contains($url, 'status=queued') && str_contains($url, 'per_page=10')));
    }

    public function test_history_rejects_invalid_filters_and_guests_cannot_read_it(): void
    {
        $this->get('/history')->assertRedirect('/login');
        $this->actingAs($this->account())->getJson('/history?status=madeup&per_page=10000&page=0')->assertUnprocessable()->assertJsonValidationErrors(['status', 'per_page', 'page']);
    }

    public function test_status_polling_updates_requested_rows_on_any_page_without_exposing_other_users(): void
    {
        $user = $this->account();
        $old = $this->generation($user);
        for ($i = 0; $i < 13; $i++) {
            $this->generation($user);
        }
        $other = $this->generation($this->account());
        $url = '/generations/status?'.http_build_query(['ids' => [$old->id, $other->id]]);
        $this->actingAs($user)->getJson($url)->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $old->id);
    }

    public function test_test_markers_become_readable_labels_without_mutating_provider_request_data(): void
    {
        $g = $this->generation($this->account(), '[succeed] [slow] [duplicate] A garden');
        $client = $g->forClient();
        $this->assertSame('A garden', $client['prompt']);
        $this->assertSame(['Successful generation demo', 'Slow processing demo', 'Duplicate delivery demo'], $client['scenario_labels']);
        $this->assertSame('[succeed] [slow] [duplicate] A garden', $g->fresh()->prompt);
    }

    public function test_reusing_a_prompt_cannot_access_another_users_generation(): void
    {
        $owner = $this->account();
        $g = $this->generation($owner, '[slow] A garden');
        $this->actingAs($owner)->get('/studio?reuse='.$g->id)->assertInertia(fn (Assert $page) => $page->where('reuse.prompt', 'A garden'));
        $this->actingAs($this->account())->get('/studio?reuse='.$g->id)->assertNotFound();
    }

    public function test_public_tour_only_exposes_explicitly_selected_completed_examples(): void
    {
        $user = $this->account();
        $selected = $this->generation($user);
        $this->settle($selected, '2026-11-25T10:00:00Z');
        $unselected = $this->generation($user, 'Unselected private prompt');
        $this->settle($unselected, '2026-11-25T11:00:00Z');
        $pending = $this->generation($user);
        config(['pixelforge.demo_ids' => [$selected->id, $pending->id]]);
        $this->get('/demo')->assertInertia(fn (Assert $page) => $page->component('Demo')
            ->has('examples', 1)->where('examples.0.id', $selected->id)
            ->missing('examples.0.user_id')->missing('examples.0.email')->where('totals.provider_usd', '0.049100000000')->where('totals.charged_usd', '0.061375000000'));
        config(['pixelforge.demo_ids' => []]);
        $this->get('/demo')->assertInertia(fn (Assert $page) => $page->has('examples', 0));
    }

    public function test_report_totals_by_day_and_user_match_the_provider_exactly(): void
    {
        $alice = $this->account(['name' => 'Alice', 'is_admin' => true]);
        $bob = $this->account(['name' => 'Bob']);
        $first = $this->generation($alice);
        $first->update(['created_at' => '2026-11-24 23:00:00']);
        $this->settle($first, '2026-11-25T23:59:59Z');
        $this->settle($this->generation($bob), '2026-11-26T00:00:00Z', usage: ['input_text_tokens' => 40, 'output_tokens' => 280, 'reasoning_tokens' => 0]);
        $this->settle($this->generation($alice), '2026-11-26T01:00:00Z', failure: true);
        Http::fake(['*/usage*' => Http::response(['data' => [['date' => '2026-11-25', 'cost_usd' => '0.049100000'], ['date' => '2026-11-26', 'cost_usd' => '0.011400000']], 'total' => ['cost_usd' => '0.060500000']])]);
        $this->actingAs($alice)->get('/report?start_date=2026-11-25&end_date=2026-11-26')->assertInertia(fn (Assert $page) => $page->component('Report')
            ->has('days', 2)->where('days.0.date', '2026-11-25')->where('days.0.provider_usd', '0.049100000000')
            ->where('days.1.count', 2)->where('days.1.charged_usd', '0.014250000000')
            ->has('users', 2)->where('users.0.name', 'Alice')->where('users.0.count', 2)->where('users.0.profit_usd', '0.012275000000')
            ->has('userDays', 3)->where('userDays.0.date', '2026-11-25')
            ->where('dailyMatch', true)->where('dailyComparison.0.difference_usd', '0.000000000000')
            ->where('difference_usd', '0.000000000000'));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/usage') && $request['start_date'] === '2026-11-25' && $request['end_date'] === '2026-11-26');
    }

    public function test_report_shows_provider_outage_without_claiming_a_match(): void
    {
        Http::fake(['*/usage*' => Http::response(['error' => ['code' => 'overloaded']], 503)]);
        $this->actingAs($this->account(['is_admin' => true]))->get('/report')->assertInertia(fn (Assert $page) => $page
            ->where('providerUsage', null)->where('difference_usd', null)->where('providerError', fn ($message) => str_contains($message, 'reconciliation is unavailable')));
    }

    public function test_equal_period_totals_do_not_hide_a_daily_reconciliation_mismatch(): void
    {
        $user = $this->account(['is_admin' => true]);
        $this->settle($this->generation($user), '2026-11-25T23:59:59Z');
        Http::fake(['*/usage*' => Http::response(['data' => [['date' => '2026-11-25', 'cost_usd' => '0.000000000'], ['date' => '2026-11-26', 'cost_usd' => '0.049100000']], 'total' => ['cost_usd' => '0.049100000']])]);
        $this->actingAs($user)->get('/report?start_date=2026-11-25&end_date=2026-11-26')->assertInertia(fn (Assert $page) => $page
            ->where('difference_usd', '0.000000000000')->where('dailyMatch', false)
            ->where('dailyComparison.0.difference_usd', '0.049100000000')->where('dailyComparison.1.difference_usd', '-0.049100000000'));
    }

    public function test_report_restricts_date_windows_and_non_admin_access(): void
    {
        $this->actingAs($this->account())->get('/report')->assertForbidden();
        $this->actingAs($this->account(['is_admin' => true]))->get('/report?start_date=2026-01-01&end_date=2026-11-26')->assertUnprocessable();
        $this->getJson('/report?start_date=2026-11-26&end_date=2026-11-25')->assertUnprocessable();
    }

    public function test_final_bill_uses_the_creation_rate_snapshot_not_current_pricing(): void
    {
        $g = $this->generation($this->account());
        $snapshotRates = [...$this->pricing['rates'], 'output_tokens' => '20.00'];
        $this->settle($g, '2026-11-26T00:00:00Z', rates: $snapshotRates);
        $this->assertSame('0.027100000000', Money::usd($g->fresh()->provider_cost_units));
        $this->assertSame('0.033875000000', Money::usd($g->fresh()->charge_units));
    }

    public function test_registration_grants_demo_credit_once_and_cannot_grant_admin(): void
    {
        $this->post('/register', ['name' => 'New user', 'email' => 'new@example.test', 'password' => 'An-example-password', 'password_confirmation' => 'An-example-password', 'is_admin' => true, 'balance_units' => 999999])->assertRedirect('/studio');
        $user = User::where('email', 'new@example.test')->sole();
        $this->assertSame(Money::units('5'), $user->balance_units);
        $this->assertFalse($user->is_admin);
        $this->assertAuthenticatedAs($user);
        $key = (string) Str::uuid();
        $this->post('/credits', ['request_key' => $key])->assertRedirect();
        $this->post('/credits', ['request_key' => $key])->assertRedirect();
        $this->assertSame(Money::units('10'), $user->fresh()->balance_units);
    }

    public function test_invalid_reference_urls_cannot_queue_work_and_unicode_estimates_use_characters(): void
    {
        $user = $this->account();
        $this->actingAs($user)->postJson('/generations', ['request_key' => (string) Str::uuid(), 'prompt' => 'A garden', 'size' => '1024x1024', 'quality' => 'medium', 'reference_images' => ['file:///etc/passwd']])->assertUnprocessable()->assertJsonValidationErrors('reference_images.0');
        Queue::assertNothingPushed();
        $unicode = app(Pricing::class)->estimate(str_repeat('🌿', 400), '1024x1024', 'medium', 0, $this->pricing);
        $ascii = app(Pricing::class)->estimate(str_repeat('a', 400), '1024x1024', 'medium', 0, $this->pricing);
        $this->assertSame($ascii, $unicode);
    }

    public function test_429_respects_retry_after_and_holds_the_reservation(): void
    {
        $user = $this->account();
        $g = $this->generation($user);
        Http::fake(['*/generations' => Http::response(['error' => ['code' => 'concurrency_limit_exceeded']], 429, ['Retry-After' => '37'])]);
        $job = (new SubmitGeneration($g->id))->withFakeQueueInteractions();
        $job->handle(app(GenerationFlow::class));
        $job->assertReleased();
        $this->assertGreaterThanOrEqual(37, $job->job->releaseDelay);
        $this->assertSame('submitting', $g->fresh()->status);
        $this->assertNull($g->fresh()->charge_units);
        $this->assertSame(Money::units('5') - $g->reserved_units, $user->fresh()->balance_units);
    }

    public function test_ambiguous_connection_failure_does_not_refund_an_accepted_request(): void
    {
        $g = $this->generation($this->account());
        Http::fake(['*/generations' => Http::failedConnection()]);
        $job = (new SubmitGeneration($g->id))->withFakeQueueInteractions();
        $job->handle(app(GenerationFlow::class));
        $job->assertReleased();
        $this->assertSame('submitting', $g->fresh()->status);
        $this->assertNull($g->fresh()->charge_units);
        $this->assertDatabaseCount('credit_entries', 1);
    }

    public function test_daily_quota_rejection_is_not_retried_and_is_free(): void
    {
        $user = $this->account();
        $g = $this->generation($user);
        Http::fake(['*/generations' => Http::response(['error' => ['code' => 'daily_limit_exceeded']], 429)]);
        $job = (new SubmitGeneration($g->id))->withFakeQueueInteractions();
        $job->handle(app(GenerationFlow::class));
        $job->assertNotReleased();
        $this->assertSame('failed', $g->fresh()->status);
        $this->assertSame(0, $g->fresh()->charge_units);
        $this->assertSame(Money::units('5'), $user->fresh()->balance_units);
    }
}
