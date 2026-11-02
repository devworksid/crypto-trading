@extends('layouts.admin')

@section('title', 'Edit Payment Method')

@section('content')
    <!--
        -mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so the navy header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar — same technique used on
        admin/payment-methods/create.blade.php and
        admin/adjustment-history/index.blade.php. Everything below the
        header reintroduces that horizontal padding on itself (px-4 sm:px-6
        lg:px-10) so the card lands where it did before.
    -->
    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8">
        <!-- Navy hero header + overlapping form card, same composition as admin/payment-methods/create.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-12 pt-6 sm:px-6 sm:pb-16 sm:pt-8 lg:px-10 lg:pb-20">
                <h2 class="text-xl font-semibold tracking-tight text-white">Edit Payment Method</h2>
                <p class="mt-1 text-sm text-slate-300">{{ $paymentMethod->label }}</p>
                <nav aria-label="Breadcrumb" class="mt-2 flex items-center gap-1.5 text-xs">
                    <a href="{{ route('admin.payment-methods.index') }}" class="text-slate-400 transition-colors hover:text-slate-200">Payment Methods</a>
                    <span class="text-slate-500">&gt;</span>
                    <span class="font-medium text-slate-300">Edit Payment Method</span>
                </nav>
            </div>

            <!-- Floating form card: pulled up into the header's reserved bottom padding via negative margin, so it overlaps the navy header. -->
            <div class="relative z-10 -mt-6 px-4 sm:-mt-8 sm:px-6 lg:-mt-10 lg:px-10">
                <form method="POST" action="{{ route('admin.payment-methods.update', $paymentMethod) }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
                    @csrf
                    @method('PUT')
                    @include('admin.payment-methods._form')

                    <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-6">
                        <a href="{{ route('admin.payment-methods.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">Batal</a>
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
