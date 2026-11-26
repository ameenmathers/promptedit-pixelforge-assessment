# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack
Laravel 12, Vue 3 and Inertia 2, as required by PromptEdit's assessment. User selected Laravel Forge for hosting. SQLite locally; portable migrations for MySQL or PostgreSQL in production.

## Users
Signed-in assessment users create simulated images and inspect their costs. PromptEdit reviewers inspect correctness, product usability and the public source repository.

## Product Purpose
Integrate Pixelforge's asynchronous image API with a usable generation workspace and precise billing. A successful submission has a public GitHub repository, working public deployment, and real provider generations that can be reconciled with the provider's usage report.

## Operating Context
The assessment at https://pixelforge.promptedit.dev/assessment is the specification; https://pixelforge.promptedit.dev/docs is the provider contract. The user does not yet have a Pixelforge account. User account setup and a deployment API key remain required before live provider verification.

## Capabilities and Constraints
- Laravel, Vue, Inertia; authenticated generation and per-user ownership.
- Prompt, size, quality and up to four reference image URLs.
- Estimated price before submission; final exact provider cost plus 25 percent markup.
- Asynchronous state history, live updates, failures charged zero.
- Signed webhooks, replay rejection, duplicate event handling and terminal-state monotonicity.
- Retries respecting rate limits and idempotency; polling recovery when webhooks are missed.
- Optional balances and admin spend reconciliation are in scope after the required paths work.
- Public deployment on user's Forge account; credentials and account-specific details are not yet supplied.

## Product Principles
- Correct money before decorative complexity.
- A failed generation is free; a duplicate delivery never charges twice.
- Preserve state across transient failures and make recovery visible.
- Keep provider credentials on the server and isolate users' histories.
