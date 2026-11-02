<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepositRequest;
use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Notifications\AdminEventNotification;
use App\Services\Deposit\FiatConversionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function index(Request $request, FiatConversionService $fiatConversion): View
    {
        $deposits = $request->user()->deposits()->latest()->paginate(10);

        $cryptoMethods = PaymentMethod::where('type', 'crypto')->where('is_active', true)
            ->orderBy('sort_order')->orderBy('label')->get();

        return view('users.deposits.index', [
            'deposits' => $deposits,
            'cryptoMethods' => $cryptoMethods,
            'currencyRates' => $fiatConversion->rates(),
            'currencyLabels' => $fiatConversion->labels(),
        ]);
    }

    public function store(StoreDepositRequest $request, FiatConversionService $fiatConversion): RedirectResponse
    {
        $validated = $request->validated();

        if ($validated['method'] === 'crypto') {
            $paymentMethod = PaymentMethod::findOrFail($validated['network']);
            $network = $paymentMethod->chain;
            $asset = $paymentMethod->asset;
            $amount = $validated['amount'];
            $fiatCurrency = null;
            $fiatAmount = null;
        } else {
            $network = null;
            $fiatCurrency = $validated['currency'];
            $fiatAmount = $validated['amount'];
            $asset = 'USDT';
            $amount = $fiatConversion->toUsdt($fiatCurrency, $fiatAmount);
        }

        $deposit = Deposit::create([
            'user_id' => $request->user()->id,
            'method' => $validated['method'],
            'asset' => $asset,
            'network' => $network,
            'sender_provider' => $validated['sender_provider'] ?? null,
            'fiat_currency' => $fiatCurrency,
            'fiat_amount' => $fiatAmount,
            'amount' => $amount,
            'proof_image' => $request->hasFile('proof_image')
                ? $request->file('proof_image')->store('deposits/'.$request->user()->id, 'public')
                : null,
            'status' => 'pending',
        ]);

        User::where('role', 'admin')->each(
            fn (User $admin) => $admin->notify(new AdminEventNotification(
                'Permintaan Deposit Baru',
                "{$request->user()->name} mengajukan deposit {$asset} dan menunggu konfirmasi Anda.",
                route('admin.deposits.show', $deposit),
            )),
        );

        return redirect()->route('deposits.index')->with('status', 'deposit-submitted');
    }
}
