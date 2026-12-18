# Fiserv Commerce Hub — Sandbox Demo

A small Laravel app for hand-testing [`mlytorres/laravel-fiserv-commercehub`](https://github.com/mlytorres/laravel-fiserv-commercehub) against the real Fiserv Commerce Hub sandbox before (and alongside) integrating that package into other Laravel projects. This is a test harness and reference implementation, not production code — no real customers, no real money, built for **Miami Life Cosmetic Center**'s team to click through every payment operation and see exactly what Commerce Hub sends back.

Everything here runs against Fiserv's live cert sandbox (not mocks) unless simulation mode is on — see [Simulation mode](#simulation-mode) below.

> **Using the package in another project?** See [`docs/IMPLEMENTATION.md`](docs/IMPLEMENTATION.md) for how this demo wires up the package, and the package's [`README.md`](../miamilife-crm/packages/laravel-fiserv-commercehub/README.md) & [`IMPLEMENTATION_GUIDE.md`](../miamilife-crm/packages/laravel-fiserv-commercehub/docs/IMPLEMENTATION_GUIDE.md) for full developer documentation.

## What's implemented

- **Charge (sale)** — auth + capture in one step via `FiservCommerceHub::charge()`
- **Pre-Auth + Capture** — hold funds now (`preAuth()`), capture later (`capture()`)
- **Void** — full or partial via `void()`, with a `ReversalReasonCode` picker, same-day/pre-settlement only
- **Refund** — against an already-settled transaction via `refund()`
- **Status inquiry** — look up any transaction id via `inquire()`, surfacing `$result->orderId`, `$result->amount`, and `$result->status->label()` directly from `TransactionResult`
- **Test-card presets** — real Fiserv-documented sandbox cards for approvals per network, plus CVV/AVS match-response simulation (there's no self-service decline simulator in this sandbox tier — see the note on the Charge tab)
- **Invoices / payment links (hardened Hosted Checkout flow)** — generates a shareable link per invoice; opening `/pay/{invoice}` mints a fresh Commerce Hub Hosted Checkout session (currently blocked on sandbox VAS — see [Known limitation](#known-limitation-hosted-checkout-blocked) below). Each minted `sessionId` is bound to the invoice (`checkout_session_id` + `checkout_session_created_at`, 30-minute TTL, `hash_equals()` check), finalized inside `DB::transaction()` + `lockForUpdate()` to block concurrent/replayed callbacks, passed a deterministic `idempotencyKey` (`demo-invoice-{id}-{sessionId}`), and keeps the invoice `pending` on decline so the payment link stays retryable. In simulation mode, the pay page swaps the real SDK for a stand-in panel (pick success/declined/abandoned) so the whole invoice → pay → complete loop is testable offline.
- **Wallets tab** — simulate-only Apple Pay / Google Pay charges via `FiservCommerceHub::chargeWithWallet()`. Real wallet tokens can't be produced from this app (Apple Pay JS only runs in Safari and needs a real public domain; Google Pay needs live client-side wiring this demo doesn't have), so the buttons always build a structurally-correct-but-fake token and only work with simulation mode on. Wallet charges use the same Terminal API credentials as a regular charge — confirmed live, no separate VAS entitlement needed.
- **Transaction history** and **webhook log** viewers
- **Team login gate** — the staff-facing pages require sign-in (rate-limited at `throttle:10,1` on `POST /login`; see [Access control](#access-control)); the customer-facing `/pay/{invoice}` links stay public
- **Dashboard stats + tabs** on the main page
- **Toast notifications** — every action (Charge, Capture, Void, Refund, Inquire, Wallets, payment links) surfaces a dismissable success/warning/declined toast in addition to the inline result card.

**Built at the package level and documented for adopting apps (not wired into demo UI forms):** AVS billing address fields on `ChargeRequest`, `refundOrVoid()` automatic unsettled fallback, multi-merchant `withCredentials()` + `WebhookController::resolveCredentialsUsing()`, webhook event listeners (`PaymentApproved`, `RefundProcessed`, `PaymentVoided`, `PaymentDeclined`, `WebhookReceived`), `php artisan fiserv:poll-status`, and custom `Client-Request-Id` idempotency keys on direct card charges (see [`docs/IMPLEMENTATION.md`](docs/IMPLEMENTATION.md#package-features-beyond-the-demo-ui)).

See [`MONDAY-VAS-CHECKLIST.md`](MONDAY-VAS-CHECKLIST.md) for what to verify once Fiserv enables VAS/Hosted Checkout on this sandbox account.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Then fill in `.env` — see [Environment variables](#environment-variables) below — and serve it with Herd (or `php artisan serve`).

### Installing the Fiserv package

`composer.json` (the tracked, default file — used by `composer install` everywhere, including production/CI) requires `mlytorres/laravel-fiserv-commercehub: ^1.0` via **only** a `vcs` repository:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/mlytorres/laravel-fiserv-commercehub" }
]
```

This is deliberate. An earlier version of this setup also declared a local `path` repository (pointing at the sibling `../miamilife-crm/packages/laravel-fiserv-commercehub` checkout) so editing the package locally was immediately reflected here. That broke production with `Source path "../miamilife-crm/..." is not found` — Composer's path repository throws immediately if the path doesn't exist, *before* the solver ever gets to consider a fallback repository, so simply adding a `vcs` repository alongside it didn't help. The tracked `composer.json` now never references a path that might not exist, so a plain `composer install` works identically everywhere: it pulls tagged releases matching `^1.0` (e.g. `v1.0.0`) straight from GitHub.

**For live-editable local development** (this repo checked out next to `miamilife-crm`, e.g. your own Herd setup), use `composer.local.json` instead — a copy of `composer.json` with the path repository added back in, listed first — and open [`demo-fiserv-commercehub.code-workspace`](demo-fiserv-commercehub.code-workspace) in your IDE to work across both folders together:

```bash
COMPOSER=composer.local.json composer install
```

```powershell
# Windows PowerShell
$env:COMPOSER = 'composer.local.json'; composer install
```

This resolves the package from the live symlinked path instead — editing the package's source (e.g. in the sibling `miamilife-crm/packages/laravel-fiserv-commercehub` folder) is reflected here immediately, no reinstall needed. It generates its own `composer.local.lock` (gitignored, machine-specific — see `.gitignore`), so it never conflicts with the tracked `composer.lock`. `composer.local.json` is tracked in git as a shared template — if you add/remove a dependency or script in `composer.json`, mirror the change there too (only the `repositories` section is meant to differ).

**Keeping GitHub in sync:** production and CI only ever see tagged releases/commits pushed to `github.com/mlytorres/laravel-fiserv-commercehub`. Local path-repo development doesn't require pushing anything — but a change to the package won't reach production until it's pushed and tagged (or updated in `composer.lock`).

## Environment variables

```env
# Fiserv Commerce Hub — Terminal API (charges, refunds, cancels, inquiry)
FISERV_MODE=sandbox
FISERV_API_KEY=
FISERV_API_SECRET=
FISERV_MERCHANT_ID=
FISERV_TERMINAL_ID=10000001
FISERV_SIMULATE_SUCCESS=false

# Hosted Checkout (payment links) — requires separate "VAS" product access, see below
FISERV_HOSTED_PAGE_ID=
FISERV_HOSTED_PAGE_VERSION=1
FISERV_HOSTED_SDK_VERSION=v1
FISERV_HOSTED_SDK_URL=
FISERV_HOSTED_ENV=CERT

# Demo access gate — one shared team login, not a real user system
DEMO_AUTH_USERNAME=
DEMO_AUTH_PASSWORD=
```

Get `FISERV_API_KEY` / `FISERV_API_SECRET` / `FISERV_MERCHANT_ID` by registering at [developer.fiserv.com](https://developer.fiserv.com) (product: **CommerceHub**), which issues a pre-generated Test Sandbox Key — or through your Fiserv/Bank of America merchant rep. Full config reference lives in the package's `config/fiserv.php` and [`docs/IMPLEMENTATION_GUIDE.md`](../miamilife-crm/packages/laravel-fiserv-commercehub/docs/IMPLEMENTATION_GUIDE.md#configuration-reference).

## Access control

The staff-facing pages (charge/void/refund harness, invoices admin, transaction history, webhook logs) require signing in with the single shared team login from `DEMO_AUTH_USERNAME` / `DEMO_AUTH_PASSWORD`. Login submissions (`POST /login`) are rate-limited to 10 attempts per minute (`throttle:10,1`). This is **not** a real user system — one shared password, no registration, no per-person accounts — just enough to keep a sandbox with a real (if fake-money) payment integration off the open internet. Change the password any time by editing `.env`; it takes effect on the next login attempt, no migration needed.

The customer-facing `/pay/{invoice}` payment link pages are deliberately **outside** this gate (see `routes/web.php` — they're the one route group not wrapped in the `demo.auth` middleware), so a link you share with an actual test "customer" doesn't require your team's internal login.

See `app/Http/Middleware/EnsureDemoAuthenticated.php` and `app/Http/Controllers/DemoAuthController.php` for the implementation.

## Simulation mode

Set `FISERV_SIMULATE_SUCCESS=true` to get instant mocked-approved responses without hitting the network at all — useful if the sandbox is down or you just want to click through the UI. The package's `CommerceHubService` checks this flag at the top of every method and short-circuits before building a request. Leave it `false` (the default) to actually exercise the sandbox, which is what this demo is for.

Two parts of the UI change behavior specifically because of this flag, not just the response speed:

- **Invoices → pay page**: normally loads Commerce Hub's real Hosted Checkout SDK. In simulation mode it can't (a real SDK against a fake session would just fail), so it shows a stand-in panel instead — pick success/declined/abandoned and it jumps straight to `complete()` with the same query params Commerce Hub's real redirect would send.
- **Wallets tab**: the Apple Pay / Google Pay buttons are only enabled in simulation mode, for the same reason — a real wallet token can't be produced here, and sending a fake one to the real sandbox would just fail signature validation rather than prove anything.

## Known limitation: Hosted Checkout blocked

The Invoices → payment link flow calls Commerce Hub's Security Credentials API (`/payments-vas/v1/security/credentials`), which is gated behind a separate "Value Added Services" (VAS) product entitlement from the core Terminal API this sandbox key already has. Right now that returns `401 ApiKey and/or Authentication supplied are invalid` — confirmed live, not a bug in this app or the package. Fiserv needs to enable VAS for this sandbox account before payment links (and Tokenization / Risk Assessment / 3-D Secure) will work. Charges, pre-auth/capture, void, and refund are all on the Terminal API and unaffected.

## Routes

| Route | Auth | Purpose |
|---|---|---|
| `GET /login`, `POST /login` (`throttle:10,1`), `POST /logout` | — | Team sign-in |
| `GET /` | gated | Charge / Pre-Auth / Capture / Void / Refund / Inquire / Wallets harness |
| `POST /charge`, `POST /pre-auth`, `POST /capture`, `POST /void`, `POST /refund`, `POST /inquire` | gated | Execute Terminal API operations |
| `POST /wallet` | gated | Simulate-only Apple Pay / Google Pay charge |
| `GET /invoices`, `POST /invoices` | gated | Create payment-link invoices |
| `GET /transactions` | gated | Every attempt made through this app |
| `GET /webhook-logs` | gated | Every webhook Commerce Hub has sent this app |
| `GET /pay/{invoice:public_token}`, `GET /pay/{invoice:public_token}/complete` | **public** | Customer-facing payment link + Hosted Checkout finalization |

## Project structure

```
app/Http/Controllers/
  FiservDemoController.php        Charge/Pre-Auth/Capture/Void/Refund/Inquire/Wallet + dashboard stats
  FiservPaymentLinkController.php Invoices + hardened Hosted Checkout payment links
  DemoAuthController.php          Team login gate
app/Http/Middleware/
  EnsureDemoAuthenticated.php     Gates staff routes behind the session flag DemoAuthController sets
app/Models/
  DemoTransaction.php             Every attempt made through this app (successes and failures)
  DemoInvoice.php                 Payment-link invoices + hasValidCheckoutSession() validation
database/migrations/
  ...create_fiserv_webhook_logs_table.php
  ...create_demo_transactions_table.php
  ...create_demo_invoices_table.php
  2026_12_18_000000_add_checkout_session_to_demo_invoices_table.php
docs/
  IMPLEMENTATION.md               Walkthrough of how the demo wires the package
resources/views/fiserv/
  layout.blade.php                Shared chrome: nav, branding, badges, tabs/stat-tile CSS, JS helpers
  demo.blade.php                  Main harness (tabs + dashboard strip)
  invoices.blade.php, transactions.blade.php, webhook-logs.blade.php
  login.blade.php                 Team sign-in
  pay.blade.php, pay-result.blade.php   Customer-facing, public, no staff nav
tests/Feature/
  ExampleTest.php                 Auth gate redirect smoke test
  FiservDemoTest.php              Login throttling + Charge/Pre-Auth/Capture/Void/Refund/Inquire flows
  FiservPaymentLinkTest.php       Session binding, replay protection, mismatched session rejection, retryable declines
demo-fiserv-commercehub.code-workspace  Multi-root IDE workspace (demo + local package)
```

## Testing

Run the demo app's automated feature suite (uses `Http::fake()` and an in-memory SQLite database via `RefreshDatabase` — 10 tests, 69 assertions):

```bash
php artisan test
# or
composer test
```

Run the package's own Pest test suite (58 tests, 175 assertions) from the sibling package checkout:

```bash
cd ../miamilife-crm/packages/laravel-fiserv-commercehub && composer test
```

## Adopting the Package in Other Projects

- **Demo reference walkthrough:** [`docs/IMPLEMENTATION.md`](docs/IMPLEMENTATION.md) — explains how this app installs, configures, and calls the package across controllers, models, migrations, and feature tests.
- **Package README:** [`packages/laravel-fiserv-commercehub/README.md`](../miamilife-crm/packages/laravel-fiserv-commercehub/README.md) (also on [GitHub](https://github.com/mlytorres/laravel-fiserv-commercehub)) — quick start and feature summary.
- **Complete Developer Handbook:** [`packages/laravel-fiserv-commercehub/docs/IMPLEMENTATION_GUIDE.md`](../miamilife-crm/packages/laravel-fiserv-commercehub/docs/IMPLEMENTATION_GUIDE.md) — full inventory, configuration table, copy-paste patterns, multi-merchant architecture, webhook security, and go-live checklist.
