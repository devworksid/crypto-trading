@extends('layouts.admin')

@section('title', 'KYC Submission Detail')

@section('content')
    @php
        $statusColor = match (strtolower($submission->status)) {
            'verified' => 'text-[#06142F]',
            'rejected' => 'text-red-600',
            default => 'text-slate-500',
        };
    @endphp

    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @pageshow="loading = false"
        @click="const kycLink = $event.target.closest('a'); if (kycLink && kycLink.target !== '_blank') loading = true"
    >
        <!-- Navy hero header + floating identity card, same composition as admin/users/show.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-16 pt-6 sm:px-6 sm:pb-20 sm:pt-8 lg:px-10 lg:pb-24">
                <h2 class="text-xl font-semibold tracking-tight text-white">KYC Submission Detail</h2>
                <p class="mt-1 text-sm text-slate-300">Review user identity submission and take appropriate action.</p>
                <nav aria-label="Breadcrumb" class="mt-2 flex items-center gap-1.5 text-xs">
                    <a href="{{ route('admin.kyc.index') }}" class="text-slate-400 transition-colors hover:text-slate-200">KYC Verification</a>
                    <span class="text-slate-500">&gt;</span>
                    <span class="font-medium text-slate-300">Submission #{{ $submission->id }}</span>
                </nav>
            </div>

            <!-- Floating identity card: pulled up into the header's reserved bottom padding via negative margin, so it overlaps the navy header. -->
            <div class="relative z-10 -mt-10 px-4 sm:-mt-12 sm:px-6 lg:-mt-14 lg:px-10">
                <div class="flex flex-wrap items-center gap-4 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-600 text-lg font-semibold text-white">
                        {{ Str::of($submission->user->name)->substr(0, 1)->upper() }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="truncate text-lg font-semibold text-[#06142F]">{{ $submission->user->name }}</h3>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold {{ $statusColor }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ ucfirst($submission->status) }}
                            </span>
                        </div>
                        <p class="mt-0.5 truncate text-sm text-slate-500">{{ $submission->user->email }}</p>
                        <p class="text-xs text-slate-400">Submission #{{ $submission->id }} &middot; submitted {{ $submission->created_at->format('d M Y H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">

            @if (session('status') === 'kyc-approved')
                <x-auth-session-status class="mb-4" status="KYC submission approved. The user is now verified." />
            @elseif (session('status') === 'kyc-rejected')
                <x-auth-session-status class="mb-4" status="KYC submission rejected." />
            @endif

            <!-- Submission Information -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-semibold text-[#06142F]">Submission Information</h3>

                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs text-slate-400">Full Name</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $submission->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Citizenship Type</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">
                            {{ strtoupper($submission->citizenship_type) }}
                            @if ($submission->citizenship_type === 'wna' && $submission->country)
                                — {{ $submission->country }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Nationality</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $submission->nationality }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Phone</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $submission->phone ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Date of Birth</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $submission->date_of_birth?->format('d M Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Occupation</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $submission->occupation ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-3">
                        <dt class="text-xs text-slate-400">Address</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $submission->address ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">ID Number</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $submission->id_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Status</dt>
                        <dd class="mt-0.5">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold {{ $statusColor }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ ucfirst($submission->status) }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Submitted At</dt>
                        <dd class="mt-0.5 text-sm text-slate-600">{{ $submission->created_at->format('d M Y H:i') }}</dd>
                    </div>
                </dl>
            </div>

            @if ($submission->status === 'pending')
                <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-semibold text-[#06142F]">Actions</h3>

                    <p class="mt-4 text-sm text-slate-500">Review this submission and decide whether to approve or reject the user's identity.</p>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <button
                            type="button"
                            x-data=""
                            x-on:click="$dispatch('open-modal', 'approve-kyc')"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700"
                        >
                            Approve
                        </button>
                        <button
                            type="button"
                            x-data=""
                            x-on:click="$dispatch('open-modal', 'reject-kyc')"
                            class="inline-flex items-center gap-2 rounded-lg border border-red-500/30 px-4 py-2.5 text-sm font-semibold text-red-600 transition-colors hover:bg-red-50"
                        >
                            Reject
                        </button>
                    </div>
                </div>
            @endif

            <!-- User Information -->
            <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-semibold text-[#06142F]">User Information</h3>

                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Nickname</dt>
                        <dd class="mt-0.5 truncate text-sm font-medium text-[#06142F]">{{ $submission->user->name }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Email</dt>
                        <dd class="mt-0.5 truncate text-sm font-medium text-[#06142F]">{{ $submission->user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">User ID</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">#{{ $submission->user->id }}</dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-slate-100 pt-4">
                    <a href="{{ route('admin.users.show', $submission->user) }}" class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">View User</a>
                </div>
            </div>

            <!-- Documents -->
            <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-semibold text-[#06142F]">Documents</h3>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <p class="mb-1.5 text-xs font-medium text-slate-500">ID Front</p>
                        @if ($submission->id_front_url)
                            <a href="{{ $submission->id_front_url }}" target="_blank" class="group block">
                                <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                    <img src="{{ $submission->id_front_url }}" alt="ID Front" class="aspect-[4/3] w-full object-cover transition-opacity group-hover:opacity-90">
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500 group-hover:text-blue-600">Klik untuk memperbesar</p>
                            </a>
                        @else
                            <div class="flex aspect-[4/3] items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400">Not provided</div>
                        @endif
                    </div>
                    <div>
                        <p class="mb-1.5 text-xs font-medium text-slate-500">ID Back</p>
                        @if ($submission->id_back_url)
                            <a href="{{ $submission->id_back_url }}" target="_blank" class="group block">
                                <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                    <img src="{{ $submission->id_back_url }}" alt="ID Back" class="aspect-[4/3] w-full object-cover transition-opacity group-hover:opacity-90">
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500 group-hover:text-blue-600">Klik untuk memperbesar</p>
                            </a>
                        @else
                            <div class="flex aspect-[4/3] items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400">Not provided</div>
                        @endif
                    </div>
                    <div>
                        <p class="mb-1.5 text-xs font-medium text-slate-500">Selfie + KTP</p>
                        @if ($submission->selfie_url)
                            <a href="{{ $submission->selfie_url }}" target="_blank" class="group block">
                                <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                    <img src="{{ $submission->selfie_url }}" alt="Selfie" class="aspect-[4/3] w-full object-cover transition-opacity group-hover:opacity-90">
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500 group-hover:text-blue-600">Klik untuk memperbesar</p>
                            </a>
                        @else
                            <div class="flex aspect-[4/3] items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400">Not provided</div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Review Information -->
            <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-semibold text-[#06142F]">Review Information</h3>

                @if ($submission->reviewed_by)
                    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-400">Reviewed By</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $submission->reviewer->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Reviewed At</dt>
                            <dd class="mt-0.5 text-sm text-slate-600">{{ $submission->reviewed_at->format('d M Y H:i') }}</dd>
                        </div>
                    </dl>

                    @if ($submission->status === 'rejected' && $submission->rejection_reason)
                        <div class="mt-4 rounded-lg border border-red-100 bg-red-50/50 p-4">
                            <dt class="text-xs font-medium text-red-500">Rejection Reason</dt>
                            <dd class="mt-1 text-sm text-red-700">{{ $submission->rejection_reason }}</dd>
                        </div>
                    @endif
                @else
                    <p class="mt-4 text-sm text-slate-500">Not reviewed yet.</p>
                @endif
            </div>
        </div>

        @if ($submission->status === 'pending')
            <x-modal name="approve-kyc" focusable>
                <form method="post" action="{{ route('admin.kyc.approve', $submission) }}" class="bg-white p-6">
                    @csrf

                    <h2 class="text-base font-semibold text-[#06142F]">Approve KYC Submission</h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Are you sure you want to approve this submission? The user's account will become verified.
                    </p>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close')" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                            Cancel
                        </button>
                        <button type="submit" :disabled="loading" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-blue-700 disabled:opacity-50">
                            Approve
                        </button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="reject-kyc" :show="$errors->rejectKyc->isNotEmpty()" focusable>
                <form
                    method="post"
                    action="{{ route('admin.kyc.reject', $submission) }}"
                    class="bg-white p-6"
                    x-effect="! show && $el.reset()"
                >
                    @csrf

                    <h2 class="text-base font-semibold text-[#06142F]">Reject KYC Submission</h2>

                    <p class="mt-1 text-sm text-slate-500">User: {{ $submission->user->email }}</p>

                    <div class="mt-4">
                        <x-input-label for="rejection_reason" value="Rejection Reason" hint="Ditampilkan ke user" />
                        <textarea
                            id="rejection_reason"
                            name="rejection_reason"
                            rows="3"
                            class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        ></textarea>
                        <x-input-error :messages="$errors->rejectKyc->get('rejection_reason')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close')" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                            Cancel
                        </button>
                        <button type="submit" :disabled="loading" class="inline-flex items-center justify-center rounded-lg border border-red-500/30 px-4 py-2.5 text-sm font-medium text-red-600 transition-colors hover:bg-red-50 disabled:opacity-50">
                            Reject
                        </button>
                    </div>
                </form>
            </x-modal>
        @endif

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
