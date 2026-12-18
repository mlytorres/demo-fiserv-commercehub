<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DemoInvoice;
use App\Models\DemoTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Mlytorres\FiservCommerceHub\Facades\FiservCommerceHub;
use Throwable;

/**
 * Demonstrates the "invoice with a payment link" pattern on top of Commerce
 * Hub's Hosted Checkout SDK. Commerce Hub has no native "Pay by Link" yet
 * (Fiserv's own docs list it as "Coming soon"), so this app owns the
 * long-lived link (an invoice's public_token); a fresh, short-lived Commerce
 * Hub session is minted every time the link is opened (see pay()).
 */
class FiservPaymentLinkController extends Controller
{
    public function index(): View
    {
        return view('fiserv.invoices', [
            'invoices' => DemoInvoice::latest()->paginate(20),
            'configured' => FiservCommerceHub::isConfigured(),
        ]);
    }

    /**
     * Create the invoice row only — no Commerce Hub call happens here. The
     * link this generates just points at pay() below, which is where a
     * session actually gets minted (on demand, when someone opens it).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $invoice = DemoInvoice::create($validated);

        return redirect()
            ->route('fiserv.demo.invoices')
            ->with('created_link', route('fiserv.demo.pay', $invoice));
    }

    /**
     * The link page. Mints a fresh Hosted Checkout session every time it's
     * opened — the session expires in 30 minutes, so it can never be baked
     * into the link itself the way the link's own URL is.
     */
    public function pay(DemoInvoice $invoice): View
    {
        if ($invoice->isPaid()) {
            return view('fiserv.pay-result', [
                'invoice' => $invoice,
                'success' => true,
                'alreadyPaid' => true,
            ]);
        }

        try {
            $session = FiservCommerceHub::createHostedCheckoutSession(
                amount: (float) $invoice->amount,
                orderId: $invoice->public_token,
            );
        } catch (Throwable $exception) {
            return view('fiserv.pay-result', [
                'invoice' => $invoice,
                'success' => false,
                'error' => $exception->getMessage(),
            ]);
        }

        $invoice->update([
            'checkout_session_id' => $session->sessionId,
            'checkout_session_created_at' => now(),
        ]);

        // Simulation mode mints a fake SIM-SESSION-xxxx above, but Commerce Hub's
        // real hosted checkout.js only exists on Fiserv's own servers — it would
        // reject that fake session immediately. So instead of loading the real SDK
        // against fake credentials (guaranteed failure), render a stand-in panel
        // that lets a tester pick the outcome and jumps straight to complete()
        // with the same query params Commerce Hub itself would redirect back with.
        if (config('fiserv.simulate')) {
            return view('fiserv.pay', [
                'invoice' => $invoice,
                'simulated' => true,
                'sessionId' => $session->sessionId,
            ]);
        }

        return view('fiserv.pay', [
            'invoice' => $invoice,
            'simulated' => false,
            'credentials' => $session->toSdkCredentials(
                apiKey: (string) config('fiserv.credentials.api_key'),
                merchantId: (string) config('fiserv.credentials.merchant_id'),
                terminalId: (string) config('fiserv.credentials.terminal_id'),
                pageId: (string) config('fiserv.hosted_checkout.page_id'),
                pageVersion: (string) config('fiserv.hosted_checkout.page_version'),
                environment: (string) config('fiserv.hosted_checkout.environment'),
            ),
            'sdkUrl' => config('fiserv.hosted_checkout.sdk_url')
                ?: 'https://commercehub-checkout.fiservapps.com/sdk/'.config('fiserv.hosted_checkout.sdk_version').'/checkout.js',
        ]);
    }

    /**
     * Commerce Hub redirects here after the customer completes (or abandons)
     * the Hosted Checkout form, with `cardCaptureResult` and the session's
     * `sessionId` passed back as query parameters.
     */
    public function complete(Request $request, DemoInvoice $invoice): View
    {
        $captureResult = $request->query('cardCaptureResult');
        $sessionId = (string) $request->query('sessionId', '');

        $precheck = DB::transaction(function () use ($invoice, $captureResult, $sessionId): array {
            /** @var DemoInvoice $locked */
            $locked = DemoInvoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                return ['status' => 'already_paid', 'invoice' => $locked];
            }

            if ($captureResult !== 'SUCCESS' || $sessionId === '') {
                $locked->update([
                    'checkout_session_id' => null,
                    'checkout_session_created_at' => null,
                ]);

                return ['status' => 'capture_failed', 'invoice' => $locked];
            }

            if (! $locked->hasValidCheckoutSession($sessionId)) {
                return ['status' => 'invalid_session', 'invoice' => $locked];
            }

            return ['status' => 'ready', 'invoice' => $locked];
        });

        $invoice = $precheck['invoice'];

        if ($precheck['status'] === 'already_paid') {
            return view('fiserv.pay-result', [
                'invoice' => $invoice,
                'success' => true,
                'alreadyPaid' => true,
                'transactionId' => $invoice->transaction_id,
            ]);
        }

        if ($precheck['status'] === 'capture_failed') {
            DemoTransaction::create([
                'action' => 'payment_link',
                'order_id' => $invoice->public_token,
                'amount' => $invoice->amount,
                'approved' => false,
                'status_label' => 'Failed',
                'failure_reason' => $captureResult === 'FAILED'
                    ? 'Customer capture failed at Hosted Checkout.'
                    : 'No successful capture result returned.',
            ]);

            return view('fiserv.pay-result', [
                'invoice' => $invoice,
                'success' => false,
                'error' => 'Payment was not completed.',
            ]);
        }

        if ($precheck['status'] === 'invalid_session') {
            DemoTransaction::create([
                'action' => 'payment_link',
                'order_id' => $invoice->public_token,
                'amount' => $invoice->amount,
                'approved' => false,
                'status_label' => 'Failed',
                'failure_reason' => 'Invalid or expired Hosted Checkout session.',
            ]);

            return view('fiserv.pay-result', [
                'invoice' => $invoice,
                'success' => false,
                'error' => 'Invalid or expired checkout session. Please reopen the payment link to try again.',
            ]);
        }

        try {
            $result = FiservCommerceHub::finalizeHostedCheckoutCharge(
                sessionId: $sessionId,
                orderId: $invoice->public_token,
                idempotencyKey: 'demo-invoice-'.$invoice->id.'-'.$sessionId,
            );
        } catch (Throwable $exception) {
            DemoTransaction::create([
                'action' => 'payment_link',
                'order_id' => $invoice->public_token,
                'amount' => $invoice->amount,
                'approved' => false,
                'status_label' => 'Error',
                'failure_reason' => $exception->getMessage(),
            ]);

            return view('fiserv.pay-result', [
                'invoice' => $invoice,
                'success' => false,
                'error' => $exception->getMessage(),
            ]);
        }

        $finalInvoice = DB::transaction(function () use ($invoice, $result): DemoInvoice {
            /** @var DemoInvoice $locked */
            $locked = DemoInvoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                return $locked;
            }

            DemoTransaction::create([
                'action' => 'payment_link',
                'transaction_id' => $result->transactionId,
                'order_id' => $locked->public_token,
                'amount' => $locked->amount,
                'approved' => $result->isApproved(),
                'status_label' => $result->status->label(),
                'failure_reason' => $result->failureReason,
                'raw' => $result->rawResponse,
            ]);

            if ($result->isApproved()) {
                $locked->update([
                    'status' => 'paid',
                    'transaction_id' => $result->transactionId,
                    'paid_at' => now(),
                    'checkout_session_id' => null,
                    'checkout_session_created_at' => null,
                ]);
            } else {
                // Keep status as 'pending' on decline so the invoice payment link stays retryable.
                $locked->update([
                    'checkout_session_id' => null,
                    'checkout_session_created_at' => null,
                ]);
            }

            return $locked->fresh();
        });

        return view('fiserv.pay-result', [
            'invoice' => $finalInvoice,
            'success' => $result->isApproved(),
            'error' => $result->failureReason,
            'transactionId' => $result->transactionId,
        ]);
    }
}
