<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\Withdrawal\WithdrawalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class WithdrawalController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $asset = $request->input('asset');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $withdrawals = Withdrawal::query()
            ->when($search, function ($query, $search) {
                $query->whereHas('user', function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status, fn ($query, $status) => $query->where('status', $status))
            ->when($asset, fn ($query, $asset) => $query->where('asset', $asset))
            ->when($fromDate, fn ($query) => $query->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($query) => $query->whereDate('created_at', '<=', $toDate))
            ->with('user:id,name,email')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $assets = Withdrawal::query()->select('asset')->distinct()->orderBy('asset')->pluck('asset');

        // Lightweight counts for the summary cards on the index page — same
        // pattern as $userStats in UserController@index. Deliberately
        // unfiltered (mirrors that convention) so the cards read as an
        // overall snapshot regardless of the search/status/asset/date
        // filters currently applied to the table below.
        $withdrawalStats = [
            'total' => Withdrawal::count(),
            'pending' => Withdrawal::where('status', 'pending')->count(),
            'approved' => Withdrawal::where('status', 'approved')->count(),
            'rejected' => Withdrawal::where('status', 'rejected')->count(),
        ];

        return view('admin.withdrawals.index', compact('withdrawals', 'assets', 'withdrawalStats'));
    }

    public function show(Withdrawal $withdrawal): View
    {
        $withdrawal->load(['user', 'reviewer']);

        $currentBalance = $withdrawal->user->wallets()
            ->where('asset', $withdrawal->asset)
            ->value('balance');

        $stats = [
            'current_balance' => $currentBalance,
            'total_withdrawals' => $withdrawal->user->withdrawals()->whereKeyNot($withdrawal->id)->count(),
            'pending_withdrawals' => $withdrawal->user->withdrawals()->where('status', 'pending')->whereKeyNot($withdrawal->id)->count(),
            'completed_withdrawals' => $withdrawal->user->withdrawals()->where('status', 'completed')->whereKeyNot($withdrawal->id)->count(),
        ];

        $autoTxHash = sprintf('WD-%s-%06d-%s', now()->format('ymd'), $withdrawal->id, strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)));

        return view('admin.withdrawals.show', compact('withdrawal', 'stats', 'autoTxHash'));
    }

    public function approve(Withdrawal $withdrawal, WithdrawalService $withdrawalService): RedirectResponse
    {
        try {
            $withdrawalService->approve($withdrawal, auth()->user());
        } catch (ValidationException $e) {
            return redirect()->route('admin.withdrawals.show', $withdrawal)->with('error', 'withdrawal-already-processed');
        } catch (Throwable $e) {
            Log::error('Admin withdrawal approval failed.', ['admin_id' => auth()->id(), 'withdrawal_id' => $withdrawal->id, 'exception' => $e->getMessage()]);

            return redirect()->route('admin.withdrawals.show', $withdrawal)->with('error', 'withdrawal-approve-failed');
        }

        return redirect()->route('admin.withdrawals.show', $withdrawal)->with('status', 'withdrawal-approved');
    }

    public function reject(Request $request, Withdrawal $withdrawal, WithdrawalService $withdrawalService): RedirectResponse
    {
        $validated = $request->validateWithBag('rejectWithdrawal', [
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $withdrawalService->reject($withdrawal, auth()->user(), $validated['rejection_reason']);
        } catch (ValidationException $e) {
            return redirect()->route('admin.withdrawals.show', $withdrawal)->with('error', 'withdrawal-already-processed');
        } catch (Throwable $e) {
            Log::error('Admin withdrawal rejection failed.', ['admin_id' => auth()->id(), 'withdrawal_id' => $withdrawal->id, 'exception' => $e->getMessage()]);

            return redirect()->route('admin.withdrawals.show', $withdrawal)->with('error', 'withdrawal-reject-failed');
        }

        return redirect()->route('admin.withdrawals.show', $withdrawal)->with('status', 'withdrawal-rejected');
    }

    public function complete(Request $request, Withdrawal $withdrawal, WithdrawalService $withdrawalService): RedirectResponse
    {
        $validated = $request->validateWithBag('completeWithdrawal', [
            'tx_hash' => ['nullable', 'string', 'max:255'],
            'processing_notes' => ['nullable', 'string', 'max:1000'],
            'admin_message' => ['nullable', 'string', 'max:1000'],
            'proof_image' => ['nullable', 'image', 'max:4096'],
        ]);

        try {
            $withdrawalService->complete(
                $withdrawal,
                auth()->user(),
                $validated['tx_hash'] ?? null,
                $validated['processing_notes'] ?? null,
                $validated['admin_message'] ?? null,
                $request->file('proof_image'),
            );
        } catch (ValidationException $e) {
            return redirect()->route('admin.withdrawals.show', $withdrawal)->with('error', 'withdrawal-not-approved');
        } catch (Throwable $e) {
            Log::error('Admin withdrawal completion failed.', ['admin_id' => auth()->id(), 'withdrawal_id' => $withdrawal->id, 'exception' => $e->getMessage()]);

            return redirect()->route('admin.withdrawals.show', $withdrawal)->with('error', 'withdrawal-complete-failed');
        }

        return redirect()->route('admin.withdrawals.show', $withdrawal)->with('status', 'withdrawal-completed');
    }
}
