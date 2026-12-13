@php
    $selectedAddress = $addresses->firstWhere('id', $selectedAddressId);
    $deliveryCharge = $selectedAddress?->district->deliveryZone->charge;
    $total = $subtotal + $vatTotal + (float) ($deliveryCharge ?? 0);
    $showAddressForm = $addresses->isEmpty() || $errors->address->any();
    $itemCount = $cart->itemCount();
@endphp

<x-layouts.app title="Checkout">
    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('cart.index') }}">Cart</a></li>
                <li class="breadcrumb-item active" aria-current="page">Checkout</li>
            </ol>
        </nav>

        <div class="text-center mb-4 mb-lg-5">
            <h1 class="display-title cart-title mb-3">Checkout</h1>
            <ol class="checkout-steps list-unstyled">
                <li class="is-done"><span><i class="bi bi-check"></i></span>Cart</li>
                <li class="is-current"><span>2</span>Delivery &amp; payment</li>
                <li><span>3</span>Confirmation</li>
            </ol>
        </div>

        @error('address_id')
            <div class="alert alert-warning border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $message }}</div>
        @enderror
        @error('payment_method')
            <div class="alert alert-warning border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $message }}</div>
        @enderror

        <div class="row g-4 justify-content-center">
            <div class="col-lg-7">
                {{-- 1. Address --}}
                <section class="checkout-section" aria-labelledby="address-heading">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 id="address-heading" class="checkout-heading"><span class="step-number">1</span>Delivery address</h2>
                        @if ($addresses->isNotEmpty())
                            <button class="btn btn-link text-brand text-decoration-none fw-semibold p-0" type="button" data-bs-toggle="collapse" data-bs-target="#new-address" aria-expanded="{{ $showAddressForm ? 'true' : 'false' }}" aria-controls="new-address">
                                <i class="bi bi-plus-lg"></i> Add new
                            </button>
                        @endif
                    </div>

                    <div class="d-grid gap-2">
                        @forelse ($addresses as $address)
                            @php($zone = $address->district->deliveryZone)
                            <label class="choice-card">
                                <input type="radio" name="address_id" value="{{ $address->id }}" form="checkout-form" class="form-check-input" data-delivery-charge="{{ $zone->charge }}" @checked($address->id === $selectedAddressId)>
                                <span class="choice-card-body">
                                    <span class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <strong>{{ $address->label ?? 'Address' }}</strong>
                                        @if ($address->is_default)
                                            <span class="category-pill mb-0">Default</span>
                                        @endif
                                    </span>
                                    <span class="d-block small">{{ $address->recipient_name }} &middot; {{ $address->phone }}</span>
                                    <span class="d-block small text-body-secondary">{{ $address->address_line }}, {{ $address->area }}, {{ $address->district->name }}</span>
                                </span>
                                <span class="choice-card-aside">
                                    <x-money :amount="$zone->charge" class="fw-semibold" />
                                    <small class="d-block text-body-secondary">{{ $zone->name }}</small>
                                    <small class="d-block text-body-secondary">{{ $zone->estimated_delivery }}</small>
                                </span>
                            </label>
                        @empty
                            <p class="text-body-secondary mb-0">You have no saved address yet. Add one below.</p>
                        @endforelse
                    </div>

                    <div id="new-address" @class(['collapse', 'show' => $showAddressForm])>
                        <form method="POST" action="{{ route('addresses.store') }}" class="address-form mt-3" novalidate>
                            @csrf
                            <h3 class="h6 fw-semibold mb-3" style="font-family: var(--font-body)">New address</h3>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label for="recipient_name" class="form-label small">Recipient name</label>
                                    <input id="recipient_name" name="recipient_name" value="{{ old('recipient_name', auth()->user()->name) }}" class="form-control @error('recipient_name', 'address') is-invalid @enderror" maxlength="100" required>
                                    @error('recipient_name', 'address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="address_phone" class="form-label small">Mobile number</label>
                                    <input id="address_phone" name="phone" type="tel" value="{{ old('phone', auth()->user()->phone) }}" class="form-control @error('phone', 'address') is-invalid @enderror" placeholder="01XXXXXXXXX" required>
                                    @error('phone', 'address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12">
                                    <label for="address_line" class="form-label small">House, road, block</label>
                                    <input id="address_line" name="address_line" value="{{ old('address_line') }}" class="form-control @error('address_line', 'address') is-invalid @enderror" placeholder="House 12, Road 5, Block C" maxlength="255" required>
                                    @error('address_line', 'address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="area" class="form-label small">Area / thana</label>
                                    <input id="area" name="area" value="{{ old('area') }}" class="form-control @error('area', 'address') is-invalid @enderror" placeholder="Dhanmondi" maxlength="100" required>
                                    @error('area', 'address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="district_id" class="form-label small">District</label>
                                    <select id="district_id" name="district_id" class="form-select @error('district_id', 'address') is-invalid @enderror" required>
                                        <option value="">Choose district</option>
                                        @foreach ($districtsByDivision as $division => $districts)
                                            <optgroup label="{{ $division }} Division">
                                                @foreach ($districts as $district)
                                                    <option value="{{ $district->id }}" @selected((int) old('district_id') === $district->id)>{{ $district->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    @error('district_id', 'address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="label" class="form-label small">Save as</label>
                                    <select id="label" name="label" class="form-select">
                                        @foreach (['Home', 'Office', 'Other'] as $label)
                                            <option value="{{ $label }}" @selected(old('label', 'Home') === $label)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6 d-flex align-items-end">
                                    <div class="form-check mb-2">
                                        <input id="is_default" type="checkbox" name="is_default" value="1" class="form-check-input" @checked(old('is_default', $addresses->isEmpty()))>
                                        <label for="is_default" class="form-check-label small">Make this my default address</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-brand mt-3">Save address</button>
                        </form>
                    </div>
                </section>

                {{-- 2. Payment --}}
                <section class="checkout-section" aria-labelledby="payment-heading">
                    <h2 id="payment-heading" class="checkout-heading mb-3"><span class="step-number">2</span>Payment method</h2>
                    <div class="d-grid gap-2">
                        @foreach (App\Enums\PaymentMethod::cases() as $method)
                            <label class="choice-card">
                                <input type="radio" name="payment_method" value="{{ $method->value }}" form="checkout-form" class="form-check-input" @checked($method === $selectedPaymentMethod)>
                                <x-payment-icon :method="$method" />
                                <span class="choice-card-body">
                                    <strong class="d-block">{{ $method->label() }}</strong>
                                    <span class="small text-body-secondary">
                                        @if ($method->isMobileBanking())
                                            Pay now from your {{ $method->label() }} wallet <span class="badge text-bg-light border ms-1">Simulated</span>
                                        @else
                                            Pay in cash when your order arrives
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- 3. Notes --}}
                <section class="checkout-section" aria-labelledby="notes-heading">
                    <h2 id="notes-heading" class="checkout-heading mb-3"><span class="step-number">3</span>Delivery notes <small class="text-body-secondary fw-normal">(optional)</small></h2>
                    <textarea name="notes" form="checkout-form" rows="2" maxlength="500" class="form-control @error('notes') is-invalid @enderror" placeholder="e.g. Call before delivery, gate code, best time to deliver">{{ old('notes') }}</textarea>
                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </section>
            </div>

            <div class="col-lg-5 col-xl-4">
                <div class="summary-card">
                    <h2 class="h4 mb-3">Order summary</h2>

                    <ul class="list-unstyled checkout-items mb-3">
                        @foreach ($cart->items as $item)
                            <li>
                                <span class="checkout-item-image"><x-product-image :product="$item->product" /></span>
                                <span class="flex-grow-1">
                                    <span class="d-block fw-semibold small">{{ $item->product->name }}</span>
                                    <span class="d-block small text-body-secondary">{{ $item->quantity }} &times; <x-money :amount="$item->product->price" /> &middot; {{ $item->product->unit }}</span>
                                </span>
                                <x-money :amount="$item->lineTotal()" class="fw-semibold small" />
                            </li>
                        @endforeach
                    </ul>

                    <dl class="summary-lines">
                        <div><dt>Subtotal ({{ $itemCount }} {{ Str::plural('item', $itemCount) }})</dt><dd><x-money :amount="$subtotal" /></dd></div>
                        <div>
                            <dt>VAT</dt>
                            <dd><x-money :amount="$vatTotal" /></dd>
                        </div>
                        <div>
                            <dt>Delivery</dt>
                            <dd data-summary-delivery>
                                @if ($deliveryCharge !== null)
                                    <x-money :amount="$deliveryCharge" />
                                @else
                                    <span class="text-body-secondary fw-normal">Choose an address</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <div class="summary-total">
                        <span>Total</span>
                        <x-money :amount="$total" class="amount" data-summary-total />
                    </div>

                    <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}">
                        @csrf
                        <button type="submit" class="btn btn-brand btn-lg w-100">
                            Place order &middot; <span data-summary-button><x-money :amount="$total" /></span>
                        </button>
                    </form>

                    <p class="small text-body-secondary text-center mt-3 mb-0">
                        <i class="bi bi-shield-check text-brand"></i> Stock is reserved for you as soon as you place the order.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const subtotal = {{ json_encode((float) $subtotal) }};
            const vat = {{ json_encode((float) $vatTotal) }};
            const taka = (amount) => '৳' + amount.toLocaleString('en-US', {
                minimumFractionDigits: Number.isInteger(amount) ? 0 : 2,
                maximumFractionDigits: 2,
            });

            document.querySelectorAll('input[name="address_id"]').forEach((radio) => {
                radio.addEventListener('change', () => {
                    const charge = Number(radio.dataset.deliveryCharge);
                    const total = Math.round((subtotal + vat + charge) * 100) / 100;
                    document.querySelector('[data-summary-delivery]').textContent = taka(charge);
                    document.querySelector('[data-summary-total]').textContent = taka(total);
                    document.querySelector('[data-summary-button]').textContent = taka(total);
                });
            });
        })();
    </script>
</x-layouts.app>
