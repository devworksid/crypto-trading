<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Wallet\PortfolioService;
use App\Services\Wallet\TransactionHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request, PortfolioService $portfolioService, TransactionHistoryService $historyService): View
    {
        $user = $request->user();
        $asset = $request->input('asset');

        return view('users.wallet.index', [
            'portfolio' => $portfolioService->forUser($user),
            'history' => $historyService->forUser($user, $asset, (int) $request->input('page', 1)),
            'selectedAsset' => $asset,
        ]);
    }

    /**
     * Live portfolio valuation, polled client-side so the Dashboard and
     * Wallet pages tick in real time as the mock market price moves.
     */
    public function value(Request $request, PortfolioService $portfolioService): JsonResponse
    {
        $portfolio = $portfolioService->forUser($request->user());

        return response()->json([
            'total_value' => $portfolio['total_value'],
            'available_balance' => $portfolio['available_balance'],
            'holdings' => $portfolio['holdings']->map(fn ($h) => [
                'asset' => $h['asset'],
                'balance' => $h['balance'],
                'price' => $h['price'],
                'value' => $h['value'],
                'allocation' => $h['allocation'],
            ])->values(),
        ]);
    }
}
