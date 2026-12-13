@php($isBkash = $payment->method === App\Enums\PaymentMethod::Bkash)

<x-layouts.app :title="$payment->method->label().' payment'">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6 col-xl-5">
                <div class="gateway-card {{ $isBkash ? 'gateway-bkash' : 'gateway-nagad' }}">
                    <div class="gateway-header">
                        <div class="d-flex align-items-center gap-2">
                            <x-payment-icon :method="$payment->method" class="bg-white" />
                            <strong class="fs-5">{{ $payment->method->label() }}</strong>
                        </div>
                        <span class="badge bg-white text-dark">Simulation</span>
                    </div>

                    <div class="gateway-body">
                        <div class="alert alert-light border small mb-4">
                            <i class="bi bi-info-circle me-1"></i>
                            This is a <strong>simulated</strong> {{ $payment->method->label() }} payment for this demo shop. No real money moves and nothing is sent to {{ $payment->method->label() }}.
                        </div>

                        <dl class="gateway-details">
                            <div><dt>Merchant</dt><dd>{{ config('app.name') }}</dd></div>
                            <div><dt>Order</dt><dd>{{ $order->order_number }}</dd></div>
                            @if ($deadline = $order->onlinePaymentDeadline())
                                <div><dt>Pay by</dt><dd>{{ $deadline->format('j M, g:i a') }}</dd></div>
                            @endif
                            <div><dt>Amount</dt><dd><x-money :amount="$payment->amount" class="fs-4 fw-bold" /></dd></div>
                        </dl>

                        <form method="POST" action="{{ route('payments.complete', $order) }}" novalidate>
                            @csrf
                            <label for="payer_phone" class="form-label">Your {{ $payment->method->label() }} wallet number</label>
                            <input id="payer_phone" type="tel" name="payer_phone" value="{{ old('payer_phone', auth()->user()->phone) }}" class="form-control form-control-lg @error('payer_phone') is-invalid @enderror" placeholder="01XXXXXXXXX" autocomplete="tel">
                            @error('payer_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <p class="small text-body-secondary mt-2 mb-4"><i class="bi bi-lock"></i> The simulation never asks for a PIN or OTP.</p>

                            <button type="submit" name="decision" value="confirm" class="btn btn-gateway btn-lg w-100 mb-2">
                                Confirm payment of <x-money :amount="$payment->amount" />
                            </button>
                            <button type="submit" name="decision" value="cancel" class="btn btn-link w-100 text-body-secondary text-decoration-none">
                                Cancel payment
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
