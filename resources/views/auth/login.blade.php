<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <h2 class="text-2xl font-bold text-gray-800 mb-2">Welcome Back</h2>
    <p class="text-sm text-gray-500 mb-6">Login to your account</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Username or Email -->
        <div class="mb-4">
            <label for="email" class="block text-sm font-medium text-gray-700">Username or Email</label>
            <input
                id="email"
                class="block mt-1 w-full rounded-lg border-gray-300 focus:ring-green-500 focus:border-green-500"
                type="text"
                name="email"
                value="{{ old('email') }}"
                placeholder="Enter your username or email"
                required
                autofocus
                autocomplete="username"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mb-4">
            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
            <input
                id="password"
                class="block mt-1 w-full rounded-lg border-gray-300 focus:ring-green-500 focus:border-green-500"
                type="password"
                name="password"
                placeholder="Enter password"
                required
                autocomplete="current-password"
            >
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me / Forgot -->
        <div class="flex items-center justify-between mb-6">
            <label class="flex items-center text-sm text-gray-600">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-green-600 shadow-sm focus:ring-green-500 mr-2" name="remember">
                {{ __('Remember me') }}
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm text-green-700 hover:underline" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <!-- Button -->
        <button type="submit"
            class="w-full bg-green-700 text-white py-2 rounded-lg hover:bg-green-800 transition shadow">
            Log In
        </button>

        <!-- Register -->
        <p class="text-sm text-center mt-6">
            Don't have an account?
            <a href="{{ route('register') }}" class="text-green-700 hover:underline">
                Register here
            </a>
        </p>
    </form>
</x-guest-layout>
