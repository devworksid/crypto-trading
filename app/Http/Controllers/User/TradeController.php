<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTradeRequest;
use App\Services\Trading\TradingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TradeController extends Controller
{
    public function index(Request $request): View
    {
        $pair = $request->input('pair');
        $side = in_array($request->input('side'), ['buy', 'sell'], true) ? $request->input('side') : null;
        $status = $request->input('status');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $trades = $request->user()->trades()
            ->when($pair, fn ($q, $pair) => $q->where('pair', $pair))
            ->when($side, fn ($q, $side) => $q->where('side', $side))
            ->when($status, fn ($q, $status) => $q->where('status', $status))
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pairs = $request->user()->trades()->select('pair')->distinct()->orderBy('pair')->pluck('pair');

        return view('users.trades.index', compact('trades', 'pairs'));
    }

    public function store(StoreTradeRequest $request, TradingService $tradingService): RedirectResponse
    {
        $validated = $request->validated();
        $symbol = explode('/', strtoupper($validated['pair']))[0] ?? '';

        try {
            if ($validated['side'] === 'buy') {
                $tradingService->buy($request->user(), $validated['pair'], $validated['amount']);
            } else {
                $tradingService->sell($request->user(), $validated['pair'], $validated['amount']);
            }
        } catch (ValidationException $e) {
            return redirect()
                ->route('market.show', $symbol)
                ->withErrors($e->errors(), 'trade')
                ->withInput();
        }

        return redirect()->route('market.show', $symbol)->with('status', 'trade-executed');
    }
}
