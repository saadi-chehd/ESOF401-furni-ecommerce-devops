<x-guest-layout>
    <h1 class="f-auth__title">Create an account</h1>
    <p class="f-auth__sub">Join Furni for seamless checkout, delivery tracking, and order history.</p>

    <form method="POST" action="{{ route('register') }}" class="f-form-grid">
        @csrf

        <div>
            <label class="f-label" for="name">Full Name</label>
            <input id="name"
                   type="text"
                   name="name"
                   value="{{ old('name') }}"
                   required
                   autofocus
                   autocomplete="name"
                   class="f-input">
            @error('name')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="f-label" for="email">Email Address</label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autocomplete="username"
                   class="f-input">
            @error('email')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="f-label" for="password">Password</label>
            <input id="password"
                   type="password"
                   name="password"
                   required
                   autocomplete="new-password"
                   class="f-input">
            @error('password')
                <p class="f-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="f-label" for="password_confirmation">Confirm Password</label>
            <input id="password_confirmation"
                   type="password"
                   name="password_confirmation"
                   required
                   autocomplete="new-password"
                   class="f-input">
        </div>

        <button type="submit" class="f-btn f-btn--primary f-btn--full">
            Create Account
        </button>
    </form>

    <div class="f-auth__foot">
        Already have an account? <a href="{{ route('login') }}">Sign in</a>
    </div>
</x-guest-layout>
