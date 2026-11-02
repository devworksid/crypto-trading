<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWithdrawalRequest;
use App\Services\Wallet\PortfolioService;
use App\Services\Withdrawal\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WithdrawalController extends Controller
{
    public function index(Request $request, PortfolioService $portfolioService): View
    {
        $withdrawals = $request->user()->withdrawals()->latest()->paginate(10);
        $portfolio = $portfolioService->forUser($request->user());

        $balances = $portfolio['holdings']
            ->mapWithKeys(fn ($holding) => [$holding['asset'] => (string) $holding['wallet']->balance])
            ->all();

        return view('users.withdrawals.index', [
            'withdrawals' => $withdrawals,
            'portfolio' => $portfolio,
            'balances' => $balances,
            'cryptoNetworks' => WithdrawalService::cryptoNetworks(),
        ]);
    }

    public function store(StoreWithdrawalRequest $request, WithdrawalService $withdrawalService): RedirectResponse|JsonResponse
    {
        try {
            $withdrawalService->request($request->user(), $request->validated());
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Permintaan penarikan gagal diproses.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return redirect()->route('withdrawals.index')->withErrors($e->errors())->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'withdrawal-submitted',
                'message' => 'Permintaan penarikan berhasil dikirim dan sedang menunggu persetujuan admin.',
            ]);
        }

        return redirect()->route('withdrawals.index')->with('status', 'withdrawal-submitted');
    }
}
