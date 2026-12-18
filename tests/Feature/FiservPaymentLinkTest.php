<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DemoInvoice;
use App\Models\DemoTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FiservPaymentLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'fiserv.mode' => 'sandbox',
            'fiserv.simulate' => false,
            'fiserv.credentials.api_key' => 'TEST_KEY',
            'fiserv.credentials.api_secret' => 'TEST_SECRET',
            'fiserv.credentials.merchant_id' => 'TEST_MID',
            'fiserv.credentials.terminal_id' => '10000001',
            'fiserv.hosted_checkout.page_id' => 'PAGE-1',
            'fiserv.hosted_checkout.page_version' => '1',
            'fiserv.logging.enabled' => false,
        ]);
    }

    public function test_public_pay_page_mints_and_binds_checkout_session_without_staff_login(): void
    {
        Http::fake([
            '*/payments-vas/v1/security/credentials' => Http::response([
                'sessionId' => 'SESSION-MINT-1',
                'accessToken' => 'TOKEN-1',
            ], 200),
        ]);

        $invoice = DemoInvoice::create([
            'description' => 'Consult Deposit',
            'amount' => 250.00,
        ]);

        $this->get(route('fiserv.demo.pay', $invoice))
            ->assertOk()
            ->assertSee('Consult Deposit');

        $invoice->refresh();
        $this->assertSame('SESSION-MINT-1', $invoice->checkout_session_id);
        $this->assertNotNull($invoice->checkout_session_created_at);
    }

    public function test_complete_marks_invoice_paid_and_ignores_subsequent_replay(): void
    {
        Http::fake([
            '*/payments/v1/charges' => Http::response([
                'gatewayResponse' => [
                    'transactionState' => 'CAPTURED',
                    'transactionProcessingDetails' => ['transactionId' => 'TXN-HC-1'],
                ],
                'paymentReceipt' => ['approvedAmount' => ['total' => 250.00]],
            ], 200),
        ]);

        $invoice = DemoInvoice::create([
            'description' => 'Deposit',
            'amount' => 250.00,
            'checkout_session_id' => 'SESSION-VALID-1',
            'checkout_session_created_at' => now(),
        ]);

        $this->get(route('fiserv.demo.pay.complete', [
            'invoice' => $invoice,
            'cardCaptureResult' => 'SUCCESS',
            'sessionId' => 'SESSION-VALID-1',
        ]))->assertOk();

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('TXN-HC-1', $invoice->transaction_id);
        $this->assertNull($invoice->checkout_session_id);

        // Replaying complete() must not call Commerce Hub again.
        $this->get(route('fiserv.demo.pay.complete', [
            'invoice' => $invoice,
            'cardCaptureResult' => 'SUCCESS',
            'sessionId' => 'SESSION-VALID-1',
        ]))->assertOk();

        Http::assertSentCount(1);
    }

    public function test_complete_rejects_mismatched_session_without_calling_commerce_hub(): void
    {
        Http::fake();

        $invoice = DemoInvoice::create([
            'description' => 'Deposit',
            'amount' => 120.00,
            'checkout_session_id' => 'SESSION-EXPECTED',
            'checkout_session_created_at' => now(),
        ]);

        $this->get(route('fiserv.demo.pay.complete', [
            'invoice' => $invoice,
            'cardCaptureResult' => 'SUCCESS',
            'sessionId' => 'SESSION-ATTACKER',
        ]))->assertOk()
            ->assertSee('Invalid or expired checkout session');

        Http::assertNothingSent();

        $invoice->refresh();
        $this->assertSame('pending', $invoice->status);
    }

    public function test_declined_hosted_checkout_keeps_invoice_pending_for_retry(): void
    {
        Http::fake([
            '*/payments/v1/charges' => Http::response([
                'gatewayResponse' => [
                    'transactionState' => 'DECLINED',
                    'transactionApprovalStatus' => 'DECLINED',
                ],
                'error' => ['message' => [['description' => 'Insufficient funds']]],
            ], 200),
        ]);

        $invoice = DemoInvoice::create([
            'description' => 'Deposit',
            'amount' => 300.00,
            'checkout_session_id' => 'SESSION-DEC-1',
            'checkout_session_created_at' => now(),
        ]);

        $this->get(route('fiserv.demo.pay.complete', [
            'invoice' => $invoice,
            'cardCaptureResult' => 'SUCCESS',
            'sessionId' => 'SESSION-DEC-1',
        ]))->assertOk();

        $invoice->refresh();
        $this->assertSame('pending', $invoice->status);
        $this->assertNull($invoice->checkout_session_id);

        $tx = DemoTransaction::where('order_id', $invoice->public_token)->first();
        $this->assertNotNull($tx);
        $this->assertFalse($tx->approved);
        $this->assertSame('Insufficient funds', $tx->failure_reason);
    }
}
