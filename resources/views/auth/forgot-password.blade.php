<x-guest-layout>
    <h1 class="f-auth__title">Reset password</h1>
    <p class="f-auth__sub">
        {{ __('Forgot your password? Enter your email address and we will send you a secure reset link.') }}
    </p>

    <x-auth-session-status class="f-flash f-flash--success" style="margin-bottom: 1.5rem;" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="f-form-grid">
        @csrf

        <div>
            <label class="f-label" for="email">{{ __('Email') }}</label>
            <input id="email" class="f-input" type="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="f-btn f-btn--primary f-btn--full">
            {{ __('Email Password Reset Link') }}
        </button>
    </form>

    <div class="f-auth__foot">
        Remembered your password? <a href="{{ route('login') }}">Back to sign in</a>
    </div>
</x-guest-layout>
