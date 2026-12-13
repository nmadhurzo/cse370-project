<x-layouts.app title="Log in">
    <x-auth-shell heading="Welcome back" subheading="Log in to order fresh organic food." aside-title="Good food starts at the farm." aside-text="Log in to see your orders and check out faster." art="🥭">
        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="form-check mb-4">
                <input id="remember" type="checkbox" name="remember" value="1" class="form-check-input" @checked(old('remember'))>
                <label for="remember" class="form-check-label">Remember me</label>
            </div>

            <button type="submit" class="btn btn-brand w-100">Log in</button>
        </form>

        <p class="text-center small mt-4 mb-0">
        New here? <a href="{{ route('register') }}" class="text-brand">Create an account</a>
                        </p>
    </x-auth-shell>
</x-layouts.app>
