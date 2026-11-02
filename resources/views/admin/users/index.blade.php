@extends('layouts.admin')

@section('title', 'Users')

@section('content')
    <!--
        -mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so the navy header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar — same technique used on
        admin/kyc/index.blade.php and admin/payment-methods/index.blade.php.
        Everything below the header reintroduces that horizontal padding on
        itself (px-4 sm:px-6 lg:px-10) so cards/text land where they did before.
    -->
    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @click="if ($event.target.closest('a')) loading = true"
    >
        <!-- Navy hero header + floating summary cards, same composition as admin/kyc/index.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-10 pt-6 sm:px-6 sm:pb-14 sm:pt-8 lg:px-10 lg:pb-16">
                <h2 class="text-xl font-semibold tracking-tight text-white">Users</h2>
                <p class="mt-1 text-sm text-slate-300">Kelola akun pengguna yang terdaftar pada sistem &middot; {{ number_format($users->total()) }} {{ Str::plural('user', $users->total()) }}</p>
            </div>

            <!-- Floating summary cards: pulled up into the header's reserved bottom padding via negative margin, so they overlap the navy header. -->
            <div class="relative z-10 -mt-6 grid grid-cols-1 gap-4 px-4 sm:-mt-8 sm:grid-cols-3 sm:px-6 lg:-mt-10 lg:px-10">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Total Users</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ number_format($userStats['total']) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Admin</p>
                    <p class="mt-1 text-xl font-semibold text-blue-600 sm:text-2xl">{{ number_format($userStats['admin']) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">User</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ number_format($userStats['user']) }}</p>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">

            <!-- Search, filter & users table — unified in one white card, same as admin/kyc/index.blade.php -->
            <div class="rounded-2xl bg-white shadow-sm">
                <!-- Search & filter -->
                <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                    <form method="GET" action="{{ route('admin.users.index') }}" class="space-y-3">
                        <div>
                            <label for="search" class="sr-only">Search users</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <x-icon name="search" class="h-4 w-4" />
                                </span>
                                <input
                                    type="text"
                                    id="search"
                                    name="search"
                                    value="{{ request('search') }}"
                                    placeholder="Search users..."
                                    class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-4 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                            <div>
                                <label for="role" class="mb-1.5 block text-xs font-medium text-slate-500">Role</label>
                                <select id="role" name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All Roles</option>
                                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                                    <option value="user" @selected(request('role') === 'user')>User</option>
                                </select>
                            </div>

                            <div>
                                <label for="account_status" class="mb-1.5 block text-xs font-medium text-slate-500">Account Status</label>
                                <select id="account_status" name="account_status" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    <option value="active" @selected(request('account_status') === 'active')>Active</option>
                                    <option value="frozen" @selected(request('account_status') === 'frozen')>Frozen</option>
                                </select>
                            </div>

                            <div>
                                <label for="kyc_status" class="mb-1.5 block text-xs font-medium text-slate-500">KYC Status</label>
                                <select id="kyc_status" name="kyc_status" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    <option value="unverified" @selected(request('kyc_status') === 'unverified')>Unverified</option>
                                    <option value="pending" @selected(request('kyc_status') === 'pending')>Pending</option>
                                    <option value="verified" @selected(request('kyc_status') === 'verified')>Verified</option>
                                    <option value="rejected" @selected(request('kyc_status') === 'rejected')>Rejected</option>
                                </select>
                            </div>

                            <div class="flex gap-2">
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-blue-700">
                                    Apply Filters
                                </button>
                                @if (request()->hasAny(['search', 'role', 'account_status', 'kyc_status']))
                                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                @if ($users->isEmpty())
                    <div class="flex flex-col items-center gap-2 px-6 py-14 text-center">
                        <x-icon name="users" class="h-7 w-7 text-slate-300" />
                        <p class="text-sm font-medium text-slate-500">
                            @if (request()->hasAny(['search', 'role', 'account_status', 'kyc_status']))
                                No users match your current filters.
                            @else
                                No users found.
                            @endif
                        </p>
                    </div>
                @else
                    <!-- Desktop / tablet: table -->
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[820px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/60">
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">No</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">User</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Role</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Account</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">KYC</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Total Assets</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Created</th>
                                    <th scope="col" class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($users as $index => $user)
                                    <x-admin.user-row :user="$user" :number="$users->firstItem() + $index" />
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile: card list -->
                    <div class="space-y-3 bg-slate-50/60 p-4 md:hidden">
                        @foreach ($users as $user)
                            <x-admin.user-card :user="$user" />
                        @endforeach
                    </div>

                    @if ($users->hasPages())
                        <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                            {{ $users->links() }}
                        </div>
                    @endif
                @endif
            </div>

        </div>

        <!--
            Global full-page loading overlay: same mechanism/markup style as
            admin/kyc/index.blade.php and admin/adjustment-history/index.blade.php.
        -->
        <div
            x-show="loading"
            style="display: none;"
            class="fixed inset-0 z-[60] flex items-center justify-center gap-2 bg-white/80 backdrop-blur-sm"
            role="status"
            aria-live="polite"
            aria-label="Loading"
        >
            <div class="h-6 w-6 animate-spin rounded-full border-2 border-slate-200 border-t-blue-600"></div>
            <span class="text-sm text-slate-600">Loading...</span>
        </div>
    </div>
@endsection