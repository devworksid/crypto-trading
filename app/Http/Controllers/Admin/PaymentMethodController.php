<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        $paymentMethods = PaymentMethod::orderBy('type')->orderBy('sort_order')->orderBy('label')->get();

        return view('admin.payment-methods.index', compact('paymentMethods'));
    }

    public function create(): View
    {
        return view('admin.payment-methods.create');
    }

    public function store(PaymentMethodRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        PaymentMethod::create([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
            'qr_image' => $request->hasFile('qr_image')
                ? $request->file('qr_image')->store('payment-methods', 'public')
                : null,
        ]);

        return redirect()->route('admin.payment-methods.index')->with('status', 'payment-method-created');
    }

    public function edit(PaymentMethod $paymentMethod): View
    {
        return view('admin.payment-methods.edit', compact('paymentMethod'));
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('qr_image')) {
            if ($paymentMethod->qr_image) {
                Storage::disk('public')->delete($paymentMethod->qr_image);
            }

            $validated['qr_image'] = $request->file('qr_image')->store('payment-methods', 'public');
        }

        $paymentMethod->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.payment-methods.index')->with('status', 'payment-method-updated');
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->qr_image) {
            Storage::disk('public')->delete($paymentMethod->qr_image);
        }

        $paymentMethod->delete();

        return redirect()->route('admin.payment-methods.index')->with('status', 'payment-method-deleted');
    }
}
