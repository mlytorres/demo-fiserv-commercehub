@extends('fiserv.layout')

@section('title', 'Pay invoice — ' . ($invoice->description ?? 'Fiserv demo'))
@section('theme', 'customer')

@push('styles')
    #checkout-container { margin-top: 4px; min-height: 220px; border: 1px solid var(--border); border-radius: 12px; padding: 12px; text-align: left; }
    #checkout-status { font-size: 13px; color: var(--text-muted); margin-top: 10px; }
@endpush

@section('content')
    <div class="card">
        <p class="eyebrow">Invoice</p>
        <h1>{{ $invoice->description ?? 'Payment' }}</h1>
        <div class="amount-display">${{ number_format((float) $invoice->amount, 2) }}</div>

        <hr class="divider">

        @if ($simulated)
            <div class="sandbox-note">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path></svg>
                <p>This is a sandbox simulation — Commerce Hub's real Hosted Checkout SDK only runs on Fiserv's own servers, so it can't render here with a fake session. Pick an outcome below to exercise the rest of the flow (<code>complete()</code>, transaction recording, invoice status) exactly as Commerce Hub's real redirect would trigger it.</p>
            </div>
            <p class="session-line">Session {{ $sessionId }}</p>

            <div class="actions">
                <a class="btn btn-primary" href="{{ route('fiserv.demo.pay.complete', ['invoice' => $invoice, 'cardCaptureResult' => 'SUCCESS', 'sessionId' => $sessionId]) }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Simulate successful payment
                </a>
                <a class="btn btn-outline-danger" href="{{ route('fiserv.demo.pay.complete', ['invoice' => $invoice, 'cardCaptureResult' => 'FAILED', 'sessionId' => $sessionId]) }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    Simulate declined payment
                </a>
                <a class="btn btn-text" href="{{ route('fiserv.demo.pay.complete', ['invoice' => $invoice]) }}">Simulate customer abandonment</a>
            </div>
        @else
            <div id="checkout-container"></div>
            <div id="checkout-status">Loading secure checkout…</div>
        @endif
    </div>
@endsection

@push('scripts')
    @unless ($simulated)
        <script src="{{ $sdkUrl }}"></script>
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                const statusEl = document.getElementById('checkout-status');

                if (!window.fiserv || !window.fiserv.components) {
                    statusEl.textContent = 'Could not load Commerce Hub\'s checkout SDK. Check FISERV_HOSTED_SDK_URL and that this domain is whitelisted.';
                    return;
                }

                try {
                    window.fiserv.components.hostedCheckout({
                        credentials: @json($credentials),
                        integrationOptions: {
                            type: 'REDIRECT',
                            onCompleteUrl: '{{ route('fiserv.demo.pay.complete', $invoice) }}',
                        },
                    });
                    statusEl.textContent = '';
                } catch (error) {
                    statusEl.textContent = 'Checkout failed to initialize: ' + error.message;
                }
            });
        </script>
    @endunless
@endpush
