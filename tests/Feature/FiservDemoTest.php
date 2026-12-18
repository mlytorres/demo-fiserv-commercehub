<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DemoTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FiservDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'demo_auth.username' => 'team',
            'demo_auth.password' => 'secret123',
            'fiserv.mode' => 'sandbox',
            'fiserv.simulate' => false,
            'fiserv.credentials.api_key' => 'TEST_KEY',
            'fiserv.credentials.api_secret' => 'TEST_SECRET',
            'fiserv.credentials.merchant_id' => 'TEST_MID',
            'fiserv.credentials.terminal_id' => '10000001',
            'fiserv.logging.enabled' => false,
        ]);
    }

    public function test_staff_routes_redirect_to_login_when_unauthenticated(): void
    {
        $this->get('/')->assertRedirect(route('fiserv.demo.login'));
        $this->get('/invoices')->assertRedirect(route('fiserv.demo.login'));
    }

    public function test_login_succeeds_with_configured_credentials(): void
    {
        $this->post('/login', [
            'username' => 'team',
            'password' => 'secret123',
        ])->assertRedirect(route('fiserv.demo.index'));

        $this->get('/')->assertOk();

        $this->post('/logout')->assertRedirect(route('fiserv.demo.login'));
    }

    public function test_login_throttles_after_ten_attempts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'username' => 'team',
                'password' => 'wrong',
            ])->assertSessionHasErrors('username');
        }

        $this->post('/login', [
            'username' => 'team',
            'password' => 'wrong',
        ])->assertStatus(429);
    }

    public function test_charge_preauth_capture_void_refund_and_inquire_persist_results(): void
    {
        Http::fake([
            '*/payments/v1/charges' => Http::sequence()
                ->push([
                    'gatewayResponse' => [
                        'transactionState' => 'CAPTURED',
                        'transactionProcessingDetails' => ['transactionId' => 'TXN-SALE-1'],
                    ],
                ], 200)
                ->push([
                    'gatewayResponse' => [
                        'transactionState' => 'AUTHORIZED',
                        'transactionProcessingDetails' => ['transactionId' => 'TXN-PRE-1'],
                    ],
                ], 200)
                ->push([
                    'gatewayResponse' => [
                        'transactionState' => 'CAPTURED',
                        'transactionProcessingDetails' => ['transactionId' => 'TXN-CAP-1'],
                    ],
                ], 200),
            '*/payments/v1/cancels' => Http::response([
                'gatewayResponse' => [
                    'transactionState' => 'VOIDED',
                    'transactionProcessingDetails' => ['transactionId' => 'TXN-VOID-1'],
                ],
            ], 200),
            '*/payments/v1/refunds' => Http::response([
                'gatewayResponse' => [
                    'transactionState' => 'REFUNDED',
                    'transactionProcessingDetails' => ['transactionId' => 'TXN-REF-1'],
                ],
            ], 200),
            '*/payments/v1/transaction-inquiry' => Http::response([
                [
                    'gatewayResponse' => [
                        'transactionState' => 'CAPTURED',
                        'transactionProcessingDetails' => ['transactionId' => 'TXN-SALE-1'],
                    ],
                    'transactionDetails' => ['merchantOrderId' => 'DEMO-ORD-INQ'],
                    'paymentReceipt' => ['approvedAmount' => ['total' => 45.25]],
                ],
            ], 200),
        ]);

        $this->withSession(['demo_authenticated' => true]);

        $this->post('/charge', [
            'amount' => '45.25',
            'card_number' => '4111111111111111',
            'exp_month' => '12',
            'exp_year' => '28',
            'cvv' => '123',
        ])->assertRedirect(route('fiserv.demo.index'));

        $this->post('/pre-auth', [
            'amount' => '100.00',
            'card_number' => '4111111111111111',
            'exp_month' => '12',
            'exp_year' => '28',
            'cvv' => '123',
        ])->assertRedirect(route('fiserv.demo.index'));

        $this->post('/capture', [
            'transaction_id' => 'TXN-PRE-1',
            'amount' => '100.00',
        ])->assertRedirect(route('fiserv.demo.index'));

        $this->post('/void', [
            'transaction_id' => 'TXN-SALE-1',
            'reason' => 'VOID',
        ])->assertRedirect(route('fiserv.demo.index'));

        $this->post('/refund', [
            'transaction_id' => 'TXN-CAP-1',
            'amount' => '25.00',
        ])->assertRedirect(route('fiserv.demo.index'));

        $this->post('/inquire', [
            'transaction_id' => 'TXN-SALE-1',
        ])->assertRedirect(route('fiserv.demo.index'));

        $inquiry = DemoTransaction::where('action', 'inquire')->first();
        $this->assertNotNull($inquiry);
        $this->assertSame('DEMO-ORD-INQ', $inquiry->order_id);
        $this->assertSame('45.25', $inquiry->amount);
        $this->assertTrue($inquiry->approved);
    }
}
