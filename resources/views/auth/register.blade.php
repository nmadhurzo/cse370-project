<x-layouts.app title="Create account">
    <x-auth-shell heading="Create your account" subheading="Order fresh, chemical-free food delivered to your door." aside-title="Join us for farm-fresh food." aside-text="Create an account to order from growers across Bangladesh." art="🥬">
        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="name" class="form-label">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus autocomplete="name" maxlength="100">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="col-sm-6 mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 mb-3">
                    <label for="phone" class="form-label">Mobile number</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" required autocomplete="tel" placeholder="01XXXXXXXXX">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="row">
                <div class="col-sm-6 mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 mb-4">
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="btn btn-brand w-100">Create account</button>
        </form>

        <p class="text-center small mt-4 mb-0">
        Already have an account? <a href="{{ route('login') }}" class="text-brand">Log in</a>
                        </p>
    </x-auth-shell>
</x-layouts.app>
