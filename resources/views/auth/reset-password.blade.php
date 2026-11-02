<x-guest-layout heading="Reset Password" subtitle="Create a new password for your account.">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <x-input-label dark for="email" :value="__('Email Address')" class="mb-1.5" />
            <x-text-input dark id="email" class="block w-full rounded-lg px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error dark :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label dark for="password" :value="__('Password')" class="mb-1.5" />
            <x-password-input dark id="password" name="password" required autocomplete="new-password" />
            <x-input-error dark :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label dark for="password_confirmation" :value="__('Confirm Password')" class="mb-1.5" />
            <x-password-input dark id="password_confirmation" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error dark :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <!-- Reset Password Button -->
        <x-auth-primary-button>
            {{ __('Reset Password') }}
        </x-auth-primary-button>
    </form>
</x-guest-layout>
