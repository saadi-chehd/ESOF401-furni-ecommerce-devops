<x-guest-layout>

    <div class="text-center mb-4">

        <h2 style="
            color:#3b5d50;
            font-size:32px;
            font-weight:700;
        ">
            Create Account
        </h2>

        <p style="color:#777;">
            Join Furni and start shopping
        </p>

    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label">Full Name</label>

            <input
                type="text"
                name="name"
                value="{{ old('name') }}"
                required
                class="form-control"
            >

            @error('name')
            <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>

            <input
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                class="form-control"
            >

            @error('email')
            <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>

            <input
                type="password"
                name="password"
                required
                class="form-control"
            >

            @error('password')
            <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-4">
            <label class="form-label">
                Confirm Password
            </label>

            <input
                type="password"
                name="password_confirmation"
                required
                class="form-control"
            >
        </div>

        <button
            type="submit"
            class="btn w-100"
            style="
                background:#3b5d50;
                color:white;
                padding:12px;
                border-radius:10px;
            "
        >
            Create Account
        </button>

        <div class="text-center mt-3">

            <a
                href="{{ route('login') }}"
                style="
                    color:#3b5d50;
                    text-decoration:none;
                    font-weight:600;
                "
            >
                Already have an account?
            </a>

        </div>

    </form>

</x-guest-layout>
