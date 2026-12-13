<x-layouts.app title="My account">
    <div class="container py-5">
        <p class="eyebrow mb-1">Account</p>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h1 class="h2 mb-0">My account</h1>
            <a href="{{ route('orders.index') }}" class="btn btn-outline-brand"><i class="bi bi-receipt me-1"></i> My orders</a>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="panel h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Your details</h2>

                        <form method="POST" action="{{ route('account.update') }}" novalidate>
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input id="email" type="email" value="{{ $user->email }}" class="form-control" disabled>
                            </div>

                            <div class="mb-3">
                                <label for="name" class="form-label">Full name</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="100">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-4">
                                <label for="phone" class="form-label">Mobile number</label>
                                <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" required placeholder="01XXXXXXXXX">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <button type="submit" class="btn btn-brand">Save details</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="panel h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Change password</h2>

                        <form method="POST" action="{{ route('account.password.update') }}" novalidate>
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current password</label>
                                <input id="current_password" type="password" name="current_password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" required autocomplete="current-password">
                                @error('current_password', 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label">New password</label>
                                <input id="new_password" type="password" name="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" required autocomplete="new-password">
                                @error('password', 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-4">
                                <label for="new_password_confirmation" class="form-label">Confirm new password</label>
                                <input id="new_password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                            </div>

                            <button type="submit" class="btn btn-outline-brand">Change password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
