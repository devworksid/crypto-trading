<x-guest-layout heading="Forgot Password?" subtitle="Enter your email address and we'll send you a password reset link.">
    <!-- Session Status -->
    <x-auth-session-status dark class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label dark for="email" :value="__('Email Address')" class="mb-1.5" />
            <x-text-input dark id="email" class="block w-full rounded-lg px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error dark :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Send Reset Link Button -->
        <x-auth-primary-button>
            {{ __('Send Reset Link') }}
        </x-auth-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-400">
        <a href="{{ route('login') }}" class="font-medium text-white hover:text-slate-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-slate-900 focus:ring-blue-600 rounded-sm">
            {{ __('Back to Login') }}
        </a>
    </p>
</x-guest-layout>
