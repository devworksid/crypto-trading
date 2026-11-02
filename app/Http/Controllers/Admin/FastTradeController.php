<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FastTrade;
use App\Services\Trading\FastTradingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Win/lose/draw is always decided automatically by FastTradingService from
 * price movement — admin can never change the result. The only admin action
 * here is confirming (or denying) the release of an already-determined win
 * payout, per the confirmed business rule.
 */
class FastTradeController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $result = $request->input('result');
        $payoutStatus = $request->input('payout_status');
        $pair = $request->input('pair');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $fastTrades = FastTrade::query()
            ->when($search, function ($query, $search) {
                $query->whereHas('user', function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status, fn ($query, $status) => $query->where('status', $status))
            ->when($result, fn ($query, $result) => $query->where('result', $result))
            ->when($payoutStatus, fn ($query, $payoutStatus) => $query->where('payout_status', $payoutStatus))
            ->when($pair, fn ($query, $pair) => $query->where('pair', $pair))
            ->when($fromDate, fn ($query) => $query->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($query) => $query->whereDate('created_at', '<=', $toDate))
            ->with('user:id,name,email')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pairs = FastTrade::query()->select('pair')->distinct()->orderBy('pair')->pluck('pair');

        $stats = [
            'active' => FastTrade::where('status', 'active')->count(),
            'pending_payouts' => FastTrade::where('payout_status', 'pending')->count(),
            'total_stake' => (float) FastTrade::sum('amount'),
            'total_payout' => (float) FastTrade::where('payout_status', 'completed')->sum('payout_amount'),
        ];

        return view('admin.fast-trades.index', compact('fastTrades', 'pairs', 'stats'));
    }

    public function show(FastTrade $fastTrade): View
    {
        $fastTrade->load(['user', 'payoutConfirmedBy']);

        return view('admin.fast-trades.show', compact('fastTrade'));
    }

    public function confirmPayout(FastTrade $fastTrade, FastTradingService $fastTradingService): RedirectResponse
    {
        try {
            $fastTradingService->confirmPayout($fastTrade, auth()->user());
        } catch (ValidationException $e) {
            return redirect()->route('admin.fast-trades.show', $fastTrade)->with('error', 'payout-not-pending');
        } catch (Throwable $e) {
            Log::error('Admin fast trade payout confirmation failed.', ['admin_id' => auth()->id(), 'fast_trade_id' => $fastTrade->id, 'exception' => $e->getMessage()]);

            return redirect()->route('admin.fast-trades.show', $fastTrade)->with('error', 'payout-confirm-failed');
        }

        return redirect()->route('admin.fast-trades.show', $fastTrade)->with('status', 'payout-confirmed');
    }

    public function rejectPayout(Request $request, FastTrade $fastTrade, FastTradingService $fastTradingService): RedirectResponse
    {
        $validated = $request->validateWithBag('rejectPayout', [
            'payout_rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $fastTradingService->rejectPayout($fastTrade, auth()->user(), $validated['payout_rejection_reason']);
        } catch (ValidationException $e) {
            return redirect()->route('admin.fast-trades.show', $fastTrade)->with('error', 'payout-not-pending');
        } catch (Throwable $e) {
            Log::error('Admin fast trade payout rejection failed.', ['admin_id' => auth()->id(), 'fast_trade_id' => $fastTrade->id, 'exception' => $e->getMessage()]);

            return redirect()->route('admin.fast-trades.show', $fastTrade)->with('error', 'payout-reject-failed');
        }

        return redirect()->route('admin.fast-trades.show', $fastTrade)->with('status', 'payout-rejected');
    }
}
