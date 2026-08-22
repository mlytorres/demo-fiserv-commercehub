@extends('fiserv.layout')

@section('title', 'Payment ' . ($success ? 'complete' : 'failed'))
@section('theme', 'customer')

@section('content')
    <div class="card">
        @if ($success)
            <div class="status-icon ok">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="var(--success-text)" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
            </div>
            <h1 class="result-headline">{{ $alreadyPaid ?? false ? 'Already paid' : 'Payment received' }}</h1>
            <p class="result-subcopy">A confirmation has been recorded for your Miami Life Cosmetic Center invoice.</p>
            <div class="amount-display">${{ number_format((float) $invoice->amount, 2) }}</div>

            @php $txnId = $transactionId ?? $invoice->transaction_id ?? null; @endphp
            @if ($txnId)
                <hr class="divider">
                <dl class="result-fields" style="grid-template-columns: auto 1fr; justify-content: center; display: inline-grid; text-align: left;">
                    <dt>Transaction ID</dt>
                    <dd>{{ $txnId }} <button type="button" class="copy-btn" data-copy="{{ $txnId }}">Copy</button></dd>
                </dl>
            @endif
        @else
            <div class="status-icon bad">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="var(--danger-text)" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </div>
            <h1 class="result-headline">Payment couldn't be processed</h1>
            <p class="result-subcopy">{{ $error ?? 'Something went wrong.' }}</p>
        @endif
    </div>
@endsection
