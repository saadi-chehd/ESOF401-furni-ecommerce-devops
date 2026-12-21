<x-guest-layout>
    <h1 class="f-auth__title">Welcome back</h1>
    <p class="f-auth__sub">Sign in to access your shopping bag, orders, and saved details.</p>

    <x-auth-session-status class="f-flash f-flash--success" style="margin-bottom: 1.5rem;" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="f-form-grid">
        @csrf

        <div>
            <label class="f-label" for="email">{{ __('Email') }}</label>
            <input id="email"
                   class="f-input"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="username">
            @error('email')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="f-label" for="password">{{ __('Password') }}</label>
            <input id="password"
                   class="f-input"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password">
            @error('password')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="f-auth__row">
            <label for="remember_me" class="f-auth__check">
                <input id="remember_me" type="checkbox" name="remember">
                <span>{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="f-text-btn" style="text-transform: none; letter-spacing: 0; font-size: 0.88rem;" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <button type="submit" class="f-btn f-btn--primary f-btn--full">
            {{ __('Log in') }}
        </button>
    </form>

    <div class="f-auth__foot">
        New to Furni? <a href="{{ route('register') }}">Create an account</a>
    </div>
</x-guest-layout>
