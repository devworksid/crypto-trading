@extends(auth()->user()->role === 'admin' ? 'layouts.admin' : 'layouts.users')

@section('title', 'Profile')

@section('content')
    <div class="mx-auto max-w-3xl space-y-4">
        <div class="mb-2">
            <h2 class="text-xl font-bold tracking-tight text-white">Profile</h2>
            <p class="mt-1 text-sm text-slate-400">Manage your account information and security settings.</p>
        </div>

        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5 shadow-lg shadow-black/20 sm:p-6">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5 shadow-lg shadow-black/20 sm:p-6">
            @include('profile.partials.update-password-form')
        </div>

        @if (auth()->user()->role === 'user')
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5 shadow-lg shadow-black/20 sm:p-6">
                @include('profile.partials.update-withdrawal-password-form')
            </div>
        @endif

        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5 shadow-lg shadow-black/20 sm:p-6">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
@endsection
