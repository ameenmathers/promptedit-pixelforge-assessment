# Stillframe — PromptEdit assessment

A Laravel 12, Vue 3 and Inertia image-generation workspace integrating the simulated Pixelforge API. The implementation prioritizes exact money, idempotent requests, signed webhooks and reliable asynchronous state.

## Requirements

PHP 8.3+, Composer 2, Node 22+, and SQLite, MySQL or PostgreSQL. A dedicated Pixelforge API key and webhook signing secret are required for real provider generations.

## Local setup

```sh
composer install
npm ci
cp .env.example .env
php artisan key:generate
# Configure your database and Pixelforge credentials in .env.
php artisan migrate
npm run build
php artisan serve
```

Run a database-backed queue worker and scheduler in separate terminals:

```sh
php artisan queue:work database --sleep=2 --tries=8 --timeout=35
php artisan schedule:work
```

Sign up through the application. New accounts receive $5 in simulated credits. The “Buy credits” control adds another $5 without taking a payment. All generations are user-owned; the spending report is administrator-only. Grant report access explicitly:

```sh
php artisan studio:admin reviewer@example.com
```

Set your provider key's webhook URL to the public application's `/webhooks/pixelforge` endpoint. Local webhooks require a public tunnel; localhost URLs are rejected by the provider. Use separate keys for separate environments. Do not use the production key for unrelated local experiments, because provider usage is reconciled per key.

## Billing decisions

- Money is stored as integer picodollars (USD × 10^12), never floating-point currency. This preserves Pixelforge's nine-decimal provider amounts and the exact 25% markup, including fractional nanodollars.
- The estimate uses published token rules and midpoint reasoning usage. The full documented upper estimate is reserved before submission; failed/rejected requests release it. Unused reservation is returned when a generation settles.
- Final cost always uses the generation's own rate snapshot and actual token usage, rather than today's pricing. If the provider changes prices between the quote and acceptance, the authoritative final charge may exceed the old reservation; the resulting balance remains exact and prevents further spending until topped up.
- Each local generation UUID is its provider Idempotency-Key. Repeating a browser request cannot reserve twice. Retrying after a timeout uses exactly the same provider payload and key.
- The local record exists before the outbound request, with its UUID in provider metadata. A webhook arriving before the POST response can therefore settle the correct record.
- Webhook signatures are checked against the raw body with constant-time HMAC comparison and a five-minute timestamp tolerance. Event IDs are unique and recorded in the same transaction as their state changes.
- User and generation rows are locked in a consistent order. A terminal generation never regresses or settles again. POST responses, webhooks and polling all use the same settlement service.
- Transient 429/503 failures respect Retry-After and bounded backoff. An ambiguous timeout holds the reservation: it cannot safely be treated as a rejection because the provider may already have created the image.
- Browser status polling and the scheduler recover missed webhooks. Recovery pauses after 20 checks, leaving unresolved reservations visible for operator investigation rather than inventing a refund.
- Provider costs are grouped on UTC completion date, matching `/v1/usage`. Admin reconciliation compares the production key's exact provider total to local totals. Expired image URLs are treated as expired content, not failed/billable regenerations.

## Tests

```sh
php artisan test --compact
vendor/bin/pint --test
npm run build
```

Tests cover the documented maximum-cost example, fractional-nanodollar markup, duplicate requests/events, out-of-order events, webhook-before-response races, failure refunds, stale/invalid signatures, safe retries, missed-webhook recovery, balance reservations, idempotent top-ups and access boundaries. HTTP is faked and stray provider requests are prohibited in tests.

## Forge deployment

See `deploy/forge-checklist.txt` and `deploy/forge.sh`. Use an isolated site and a dedicated database. The queue worker and the once-a-minute scheduler are required; an app that only serves HTTP will accept requests without processing them.

Live app: https://stillframe-promptedit.on-forge.com

Public source: https://github.com/ameenmathers/promptedit-pixelforge-assessment

Deployed on 26 November 2026 to a dedicated Forge site, isolated Unix user and database. A supervised database queue worker and a per-site minute scheduler are installed. The signed provider ping returned HTTP 204. Three live provider samples were verified: a successful image with duplicate/reordered deliveries, a failed generation charged zero, and a slow successful generation. All completed events returned HTTP 204.

Verification totals: provider cost `$0.409340000000`; user charges `$0.511675000000`; profit `$0.102335000000`; reconciliation difference `$0.000000000000`. These are point-in-time sample totals, not fixed values the report should always display. More generations will change them. Samples belong to the account that created them; new users see their own empty history.

## Provider contract

Reviewers can inspect selected examples at `/demo` without credentials. Configure their UUIDs in `PIXELFORGE_DEMO_GENERATION_IDS`; its default is empty and never exposes all users' history. Only completed examples are eligible, and the public page omits account identities.

History now lives at `/history`, with its own sidebar navigation, server-side status filtering, 10/25/50-row pagination and updates for visible pending rows on any page. The creation page retains only its latest result. Provider test markers are displayed as readable scenario labels; stored provider requests stay unchanged so idempotent retries and settlement comparisons remain valid. Original provider image captions are provider-owned content and may retain markers.

The operator report includes per-day, per-user and per-user/day totals, plus exact reconciliation against each UTC day's provider cost. Equal period totals cannot conceal costs assigned to the wrong day.

- https://pixelforge.promptedit.dev/assessment
- https://pixelforge.promptedit.dev/docs

The provider is simulated: images are captioned abstract placeholders, and no real money is charged. AI coding assistance was used in development. The author should review the implementation and understand its choices before the technical interview.

## Reading the implementation

### Assessment instructions and implementation map

Read the [official assessment instructions](https://pixelforge.promptedit.dev/assessment) for the exact, unedited brief and the [API reference](https://pixelforge.promptedit.dev/docs) for protocol details. This table is a paraphrased implementation checklist, not a replacement for their wording.

| Requested capability | Implementation |
| --- | --- |
| Authenticated Laravel/Vue/Inertia image generation with settings and a quote | `AuthController`, `StudioController`, `Pricing`, `Pages/Studio.vue` |
| Final token-based billing with 25% markup; failures free | `Money`, `GenerationFlow::apply` and billing tests |
| History with changing status, estimates, actual charges and images | User-scoped paginated history and status polling in `Studio.vue` |
| Signed webhooks that tolerate duplicate and reordered events | `WebhookController`, unique event IDs, transactional monotonic settlement |
| Public deployment and sample generations | Forge deployment; verify live samples before submission |
| Bonus operator totals matching provider usage | `ReportController` and `Pages/Report.vue` |
| Bonus balances, simulated purchases and spending checks | Credit ledger, reservation checks and fake top-up endpoint |
| Application deliverables | Public repository URL, live app URL and Pixelforge account email |

Their stated emphasis is financial correctness and resilient provider integration. Their interview includes explaining and modifying the submitted code. AI assistance is permitted.

Start with `routes/web.php`, then follow one generation through `StudioController`, `GenerationFlow`, `SubmitGeneration`, `Pixelforge`, and back through `WebhookController` to `GenerationFlow::apply`. The Vue page consumes a deliberately limited representation from `Generation::forClient`.

### Models and schema

| Table/model | Purpose | Important constraints |
| --- | --- | --- |
| `users` / `User` | Laravel authentication, available demo balance and operator flag | Email unique; passwords hashed; admin access granted explicitly, never through registration |
| `generations` / `Generation` | One requested image, request settings, provider identity, status, estimate, reservation, actual costs and result | UUID primary key; provider ID unique; `(user_id, request_key)` unique; user foreign key |
| `credit_entries` | Append-only balance movements: top-ups, reservations and settlement adjustments | Unique `idempotency_key` prevents a movement being recorded twice |
| `webhook_events` | Receipt log for accepted provider events | Provider event ID is the primary key, making duplicate events harmless |
| `jobs`, `failed_jobs`, `job_batches` | Laravel's database queue infrastructure | Keeps provider work outside the browser request |
| `sessions`, `cache`, `cache_locks` | Laravel session and cache infrastructure | Pricing caching, throttling and recovery coordination |

The custom migration is `database/migrations/2026_11_26_000001_create_studio_tables.php`. JSON columns preserve the original quote, returned rate snapshot, token usage and reference URL list. Nullable final money fields distinguish “not known yet” from a real zero charge. `provider_completed_at` groups costs by UTC completion day; `settled_at` records local financial settlement. `recovery_attempts` bounds automatic recovery.

`Generation` casts JSON and timestamps to useful PHP values, exposes `terminal()` for final states and `forClient()` for safe browser data. `User` retains Laravel's authentication behavior and casts balance/admin values. The ledger and event receipt log use the query builder rather than extra Eloquent models because they currently need only small, transaction-scoped inserts and lookups. Explicit Eloquent relationships are a useful extension; current queries filter directly by `user_id`.

### Controllers and responsibilities

| Controller | Responsibility |
| --- | --- |
| `AuthController` | Register/login/logout, validate credentials, rotate the session, and grant the initial simulated credit |
| `StudioController` | Validate prompt/settings, render the user's paginated history, request estimates, start generation work, refresh status and add demo credits |
| `WebhookController` | Check the raw-body signature and timestamp, deduplicate the event inside a transaction, then hand the generation snapshot to the settlement service |
| `ReportController` | Enforce operator access, aggregate daily and per-user charges/costs/profit, then compare local provider cost with Pixelforge usage |

Controllers handle HTTP input/output. The financially significant operations live in `GenerationFlow`, so a webhook, queued job and polling response cannot implement three conflicting versions of billing. Laravel resolves these service dependencies through its container.

### One request, end to end

1. Vue debounces a POST to `/estimate`. `Pricing` applies the public token rules and returns an estimate, range and maximum reservation. This step does not create a provider generation.
2. The browser submits settings and a UUID request key to `/generations`. The server validates them again; the browser's estimate is never trusted for billing.
3. `GenerationFlow::create` opens a database transaction and locks the user. It returns an existing identical request when the key was already used, otherwise checks the balance, creates a local UUID record and reserves the maximum quoted amount.
4. `SubmitGeneration` is dispatched after the transaction commits. Its provider request uses the local generation UUID as `Idempotency-Key` and includes that UUID in metadata. A retry therefore refers to the same provider operation.
5. Pixelforge processes asynchronously. The UI polls local status; the provider normally sends signed webhooks. Scheduler recovery also checks pending work if a webhook is missed.
6. Every source of provider state calls `GenerationFlow::apply`. It locks user then generation, checks identity and settings, and refuses to move a final state backwards.
7. On success, `Money` calculates actual provider token cost and adds exactly 25%. The service returns unused reserved credits and records one settlement entry. On failure it returns the entire reservation and charges zero.
8. The browser receives safe status, cost and result data. Operator reporting sums settled generations using their provider completion date.

The important distinction is between a definite rejection and an uncertain network result. A timeout does not prove that no generation exists. Uncertain work retains its reservation and is retried with the same key; automatically refunding it could let an accepted provider generation escape billing.

### Money example

`app/Support/Money.php` uses decimal arithmetic and stores integer picodollars. If provider cost is `$0.000000005`, the user charge is exactly `$0.000000006250`; rounding to cents or even nine decimals would lose money. The implementation preserves twelve decimals internally and sends decimal strings to JavaScript. UI formatting does not calculate the bill.

### Extending it

| Extension | Suggested implementation |
| --- | --- |
| Real payments | Replace the fake credit endpoint with a checkout provider. Grant credits only after a verified payment webhook, using the payment ID as a unique ledger key. Never trust a successful browser redirect as proof of payment. |
| Multiple providers | Introduce a provider interface plus adapters, store provider/account on generations, and preserve immutable rates and request IDs per provider. Keep settlement in one service. |
| Teams and shared balances | Add organizations, memberships and an organization ledger; lock the billing account rather than the individual user. Apply authorization consistently to history and reports. |
| Email verification/password reset | Add Laravel's standard notification-backed flows and verified middleware before exposing a public service beyond this assessment. |
| Realtime progress | Broadcast status changes after database commit through Laravel Reverb/Echo. Retain polling as a recovery path; messages alone must not determine billing. |
| Durable images | Copy successful images into object storage before provider URLs expire, using a queued download with strict size/type/host validation and explicit retention rules. |
| Larger workloads | Move queue/cache to Redis, add provider-wide concurrency/rate coordination, and add a transactional outbox so a database commit cannot be separated from job delivery by a process crash. |
| Operations and financial audit | Add a recovery dashboard for held reservations, alerts for exhausted jobs and reconciliation differences, immutable adjustment entries, and a scheduled reconciliation report. |
| More domain structure | Add enums for statuses, Form Requests for validation, Eloquent relationships and policies, and separate ledger/event models once their behavior grows. |

Before a commercial launch, add monitoring, backups, email verification, bot/abuse controls, a real payment ledger, secret rotation and a retention policy. The demo's freely available fake credits and limited automatic recovery are deliberate assessment choices.

### Interview preparation

Be ready to explain why money uses integers, why reservation is different from final charge, why a local record exists before the provider call, why event receipt and settlement share a transaction, and why duplicate delivery can never settle twice. Useful live exercises are adding a status enum, adding a `User::generations()` relationship, introducing a second provider adapter, or exposing an operator recovery action without bypassing the ledger.

## Verification matrix

| Requirement or failure mode | Automated evidence |
| --- | --- |
| Prompt/settings, Unicode estimates and reference URL validation | `ProductWorkflowTest::test_invalid_reference_urls_cannot_queue_work_and_unicode_estimates_use_characters` |
| Exact token money, fractional nanodollars and 25% markup | `GenerationBillingTest` maximum-cost and fractional-nanodollar cases |
| Generation's immutable rate snapshot | `ProductWorkflowTest::test_final_bill_uses_the_creation_rate_snapshot_not_current_pricing` |
| Duplicate browser requests, changed parameters, duplicated/reordered webhooks and webhook-before-response | `GenerationBillingTest` request and webhook cases |
| Verified signatures and stale-event rejection | `GenerationBillingTest::test_webhooks_reject_bad_and_stale_signatures` |
| Failure refunds and missed-webhook recovery | `GenerationBillingTest` failure and polling cases |
| 429 Retry-After, uncertain connection results and daily-quota rejection | `ProductWorkflowTest` provider error cases |
| User-owned history, pagination, filters and old-page status updates | `ProductWorkflowTest` history/status cases |
| Readable scenario labels without changing provider data; safe reuse | `ProductWorkflowTest` marker/reuse cases |
| Bonus balances, free purchases, no overspend and duplicate top-up protection | Both feature test classes' balance and registration cases |
| Bonus admin access, UTC daily/user accounting, exact provider reconciliation and outage handling | `ProductWorkflowTest` report cases |
| Public tour cannot expose unselected or pending records | `ProductWorkflowTest::test_public_tour_only_exposes_explicitly_selected_completed_examples` |

The suite currently has 30 passing tests and 251 assertions. Laravel's test database is isolated; provider HTTP and queue dispatch are faked, with stray HTTP prohibited. Local browser pagination checks use synthetic local-only fixtures. Production verification uses actual simulated-provider generations, not those fixtures. CI runs the tests, Pint and a Vite production build on each push.
