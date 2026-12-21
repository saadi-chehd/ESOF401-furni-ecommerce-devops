<x-guest-layout>
    <h1 class="f-auth__title">Choose new password</h1>
    <p class="f-auth__sub">Set a new password for your Furni account.</p>

    <form method="POST" action="{{ route('password.store') }}" class="f-form-grid">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label class="f-label" for="email">{{ __('Email') }}</label>
            <input id="email" class="f-input" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
            @error('email')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="f-label" for="password">{{ __('Password') }}</label>
            <input id="password" class="f-input" type="password" name="password" required autocomplete="new-password">
            @error('password')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="f-label" for="password_confirmation">{{ __('Confirm Password') }}</label>
            <input id="password_confirmation" class="f-input" type="password" name="password_confirmation" required autocomplete="new-password">
            @error('password_confirmation')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="f-btn f-btn--primary f-btn--full">
            {{ __('Reset Password') }}
        </button>
    </form>
</x-guest-layout>
