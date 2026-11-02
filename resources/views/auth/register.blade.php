<x-auth-split-layout heading="Create Account" subtitle="Sign up to get started">
    <form method="POST" action="{{ route('register') }}" class="space-y-5 lg:space-y-4">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Full Name')" class="mb-1.5" />
            <x-text-input gold id="name" class="block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Enter your full name" />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email Address')" class="mb-1.5" />
            <x-text-input gold id="email" class="block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="Enter your email" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" class="mb-1.5" />
            <x-password-input gold id="password" name="password" required autocomplete="new-password" placeholder="Enter your password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" class="mb-1.5" />
            <x-password-input gold id="password_confirmation" name="password_confirmation" required autocomplete="new-password" placeholder="Re-enter your password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <!-- Create Account Button -->
        <x-auth-primary-button variant="gold">
            {{ __('Register') }}
        </x-auth-primary-button>
    </form>

    <p class="mt-5 lg:mt-4 text-center text-sm text-slate-500">
        {{ __('Already have an account?') }}
        <a href="{{ route('login') }}" class="font-medium text-[#06142F] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-amber-400/50 rounded-sm">
            {{ __('Login') }}
        </a>
    </p>
</x-auth-split-layout>
