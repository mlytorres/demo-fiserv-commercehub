# Demo App — Package Implementation Reference

This document explains how `demo-fiserv-commercehub` installs, configures, and exercises **`mlytorres/laravel-fiserv-commercehub` (`^1.0`)**. Use it as a working reference alongside the package's full [`IMPLEMENTATION_GUIDE.md`](../../miamilife-crm/packages/laravel-fiserv-commercehub/docs/IMPLEMENTATION_GUIDE.md) when adopting the package in a new Laravel project.

---

## 1. How the Package Is Installed Here

This repo demonstrates the recommended dual-mode Composer setup for teams maintaining both a consuming app and the package:

- **Production / CI / clean checkouts (`composer.json`):**
  Requires `"mlytorres/laravel-fiserv-commercehub": "^1.0"` from the GitHub VCS repository (`https://github.com/mlytorres/laravel-fiserv-commercehub`). No relative filesystem path is referenced, so `composer install` works everywhere.
- **Local live-editing (`composer.local.json`):**
  Prepends a symlinked `path` repository pointing to `../miamilife-crm/packages/laravel-fiserv-commercehub` so local package edits take effect immediately:
  ```bash
  COMPOSER=composer.local.json composer install
  ```
- **Multi-root IDE workspace ([`demo-fiserv-commercehub.code-workspace`](../demo-fiserv-commercehub.code-workspace)):**
  Opens both the demo app (`.`) and the package (`../miamilife-crm/packages/laravel-fiserv-commercehub`) in a single IDE window.

Auto-discovery registers `FiservCommerceHubServiceProvider` and the `FiservCommerceHub` facade automatically, merges `config/fiserv.php`, binds `CommerceHubService` as a singleton, mounts `POST /fiserv/webhook`, and sets up the daily `fiserv` log channel.

---

## 2. How Each Package Feature Is Wired

### A. Terminal API Operations (`FiservDemoController`)

[`app/Http/Controllers/FiservDemoController.php`](../app/Http/Controllers/FiservDemoController.php) exercises the synchronous `FiservCommerceHub` facade methods:

| Demo Action | Route | Package Call | Notes |
|---|---|---|---|
| **Charge (Sale)** | `POST /charge` | `FiservCommerceHub::charge(ChargeRequest)` | Builds `ChargeRequest` (`amount`, `orderId`, `cardNumber`, `expMonth`, `expYear`, `securityCode`) and persists outcome in `DemoTransaction`. |
| **Pre-Auth** | `POST /pre-auth` | `FiservCommerceHub::preAuth(ChargeRequest)` | Returns `TransactionState::Authorized` (`$result->isPending() === true`, `$result->isApproved() === false`) and stores `transactionId` for later capture or void. |
| **Capture** | `POST /capture` | `FiservCommerceHub::capture($txId, $amount)` | Captures funds against an existing `preAuth` transaction ID without re-sending card data. |
| **Void (Cancel)** | `POST /void` | `FiservCommerceHub::void($txId, $reason, $amount)` | Uses `ReversalReasonCode::tryFrom(...)` (defaulting to `ReversalReasonCode::Void`); supports full (`$amount = null`) or partial voids. |
| **Refund** | `POST /refund` | `FiservCommerceHub::refund($txId, $amount)` | Refunds an already-settled transaction. |
| **Status Inquiry** | `POST /inquire` | `FiservCommerceHub::inquire($txId)` | Reads `$result->status->label()`, `$result->transactionId`, `$result->orderId`, `$result->amount`, and `$result->failureReason` directly from `TransactionResult`. |
| **Digital Wallets** | `POST /wallet` | `FiservCommerceHub::chargeWithWallet(WalletChargeRequest)` | Gated to `FISERV_SIMULATE_SUCCESS=true` in the demo; constructs `WalletChargeRequest::applePay(...)` or `WalletChargeRequest::googlePay(...)`. |
| **Webhook Logs** | `GET /webhook-logs` | `WebhookLog::latest()->paginate(20)` | Queries the package's `fiserv_webhook_logs` table via `Mlytorres\FiservCommerceHub\Models\WebhookLog`. |

Every attempt — including exceptions (`Throwable`) — is recorded via `rememberResult()` / `rememberFailure()` into `demo_transactions` (`App\Models\DemoTransaction`), which also powers the dashboard summary strip (`transactions`, `approved`, `pending`, `declined`, `approval_rate`, `invoices`, `webhook_logs`).

### B. Hardened Hosted Checkout / Payment Links (`FiservPaymentLinkController` + `DemoInvoice`)

[`app/Http/Controllers/FiservPaymentLinkController.php`](../app/Http/Controllers/FiservPaymentLinkController.php) and [`app/Models/DemoInvoice.php`](../app/Models/DemoInvoice.php) implement a production-grade payment-link pattern on top of Hosted Checkout:

1. **Create invoice (`POST /invoices` → `store()`):**
   Creates a `DemoInvoice` row with a unique `public_token` and `status = 'pending'`. No Commerce Hub API call happens yet.
2. **Mint & bind session on visit (`GET /pay/{invoice:public_token}` → `pay()`):**
   - Short-circuits to `pay-result` if `$invoice->isPaid()`.
   - Calls `FiservCommerceHub::createHostedCheckoutSession(amount: ..., orderId: $invoice->public_token)`.
   - Persists `checkout_session_id` and `checkout_session_created_at` on `demo_invoices` (added by [`2026_12_18_000000_add_checkout_session_to_demo_invoices_table.php`](../database/migrations/2026_12_18_000000_add_checkout_session_to_demo_invoices_table.php)).
   - When `config('fiserv.simulate')` is `true`, renders a simulation stand-in panel (`fiserv.pay`); otherwise passes `$session->toSdkCredentials(...)` and the SDK URL to Commerce Hub's frontend `window.fiserv.components.hostedCheckout(...)`.
3. **Validate, lock, and finalize (`GET /pay/{invoice:public_token}/complete` → `complete()`):**
   - Runs an initial `DB::transaction()` with `lockForUpdate()` to:
     - Return `already_paid` immediately if the invoice is already paid (safe against duplicate redirects/replays).
     - Clear session columns and record a failed `DemoTransaction` if `cardCaptureResult !== 'SUCCESS'` or `sessionId` is empty.
     - Validate `$locked->hasValidCheckoutSession($sessionId)` (uses constant-time `hash_equals()` and enforces the 30-minute session TTL) before touching Commerce Hub.
   - Calls `FiservCommerceHub::finalizeHostedCheckoutCharge()` with a deterministic `idempotencyKey` (`'demo-invoice-'.$invoice->id.'-'.$sessionId`).
   - Runs a final `DB::transaction()` with `lockForUpdate()` to record the `DemoTransaction` and either mark the invoice `paid` (clearing session columns) or clear session columns while keeping `status = 'pending'` on decline so the customer can reopen the link and retry.

### C. Access Control (`DemoAuthController` + `EnsureDemoAuthenticated`)

[`routes/web.php`](../routes/web.php) separates internal staff tools from customer-facing links:
- Staff routes (`/`, `/charge`, `/pre-auth`, `/capture`, `/void`, `/refund`, `/inquire`, `/wallet`, `/invoices`, `/transactions`, `/webhook-logs`) sit behind `EnsureDemoAuthenticated` (`demo.auth`).
- `POST /login` is protected by `throttle:10,1`.
- `/pay/{invoice:public_token}` and `/pay/{invoice:public_token}/complete` remain **public** so customers can open shared payment links without staff credentials.
- `POST /fiserv/webhook` is registered automatically by the package (`routes/webhooks.php`) outside `demo.auth`, protected by HMAC-SHA256 verification and `throttle:60,1`.

---

## 3. Package Features Beyond the Demo UI

The demo UI intentionally stays minimal. When building a full application with `mlytorres/laravel-fiserv-commercehub`, you also get these built-in package capabilities (all documented in [`IMPLEMENTATION_GUIDE.md`](../../miamilife-crm/packages/laravel-fiserv-commercehub/docs/IMPLEMENTATION_GUIDE.md)):

- **AVS Billing Address Fields:** Pass `billingStreet`, `billingCity`, `billingState`, `billingPostalCode`, and `billingCountry` on `ChargeRequest` (or via `ChargeRequest::fromArray()`).
- **Automatic Refund-or-Void Fallback (`refundOrVoid()`):** Attempts `refund()` and automatically falls back to `void()` only when Commerce Hub explicitly rejects the refund because the transaction hasn't settled yet (never on network errors or `401`/`403`).
- **Multi-Merchant Isolation (`withCredentials()` & `WebhookController::resolveCredentialsUsing()`):** Route API calls and verify inbound webhooks across multiple merchant accounts/tenants without mutating the container singleton.
- **Webhook Event Listeners:** Listen to `WebhookReceived`, `PaymentApproved`, `RefundProcessed`, `PaymentVoided`, and `PaymentDeclined` to reconcile asynchronous or out-of-band updates.
- **Explicit Idempotency Keys on Card Charges:** Pass `idempotencyKey` on `ChargeRequest` (tied to an immutable payment-attempt ID) for network-retry safety.
- **Artisan Status Poller (`php artisan fiserv:poll-status`):** Recover or check pending transactions from the CLI or scheduled jobs.

---

## 4. Test Coverage Overview

The demo app includes 10 automated feature tests (69 assertions) using `RefreshDatabase` and `Http::fake()` against realistic Commerce Hub responses:

- [`tests/Feature/ExampleTest.php`](../tests/Feature/ExampleTest.php) — verifies unauthenticated requests redirect to `/login`.
- [`tests/Feature/FiservDemoTest.php`](../tests/Feature/FiservDemoTest.php) — verifies staff login/logout, `429` throttling after 10 failed login attempts, and end-to-end `charge`, `preAuth`, `capture`, `void`, `refund`, and `inquire` persistence (including `order_id` and `amount` mapping on `inquire`).
- [`tests/Feature/FiservPaymentLinkTest.php`](../tests/Feature/FiservPaymentLinkTest.php) — verifies public `/pay/{invoice}` session minting and DB binding without staff login, `complete()` marking paid and ignoring subsequent replays (`Http::assertSentCount(1)`), rejecting mismatched `sessionId` values (`Http::assertNothingSent()`), and keeping declined invoices `pending` for retry.

Run the demo suite with:

```bash
php artisan test
```
