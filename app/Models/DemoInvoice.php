<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A minimal invoice used to demonstrate the "invoice with a payment link" flow
 * against Commerce Hub's Hosted Checkout SDK. The `public_token` is the
 * long-lived link — Commerce Hub's own session behind it is minted fresh each
 * time /pay/{public_token} is opened (see FiservPaymentLinkController).
 */
class DemoInvoice extends Model
{
    protected $fillable = [
        'public_token',
        'checkout_session_id',
        'checkout_session_created_at',
        'description',
        'amount',
        'status',
        'transaction_id',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'checkout_session_created_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $invoice): void {
            $invoice->public_token ??= Str::random(10);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_token';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Confirm that an incoming Hosted Checkout `sessionId` matches the most
     * recently minted session for this invoice and has not expired.
     */
    public function hasValidCheckoutSession(string $sessionId, int $ttlMinutes = 30): bool
    {
        if (! is_string($this->checkout_session_id) || $this->checkout_session_id === '' || $sessionId === '') {
            return false;
        }

        if (! hash_equals($this->checkout_session_id, $sessionId)) {
            return false;
        }

        if ($this->checkout_session_created_at === null) {
            return false;
        }

        return $this->checkout_session_created_at->greaterThanOrEqualTo(now()->subMinutes($ttlMinutes));
    }
}
