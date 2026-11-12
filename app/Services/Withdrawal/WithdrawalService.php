<?php

namespace App\Services\Withdrawal;

use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Notifications\AdminEventNotification;
use App\Notifications\WithdrawalStatusUpdated;
use App\Support\WithdrawalPinGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Balance is debited at submission time (not at admin approval) so a user
 * can never request more than they actually have available, and refunded
 * automatically on rejection. Mirrors the "debit-on-submit" design agreed
 * for this platform, analogous to how Admin\DepositController debits/credits
 * within a single locked transaction.
 */
class WithdrawalService
{
    /**
     * Blockchain networks offered for crypto withdrawals, derived from the
     * active crypto payment methods (deposit wallets) so admins control the
     * list from one place. Falls back to common defaults while none exist.
     *
     * @return list<string>
     */
    public static function cryptoNetworks(): array
    {
        $chains = PaymentMethod::query()
            ->where('type', 'crypto')
            ->where('is_active', true)
            ->whereNotNull('chain')
            ->pluck('chain')
            ->map(fn ($chain) => strtoupper(trim((string) $chain)))
            ->filter()
            ->unique()
            ->values();

        return $chains->isNotEmpty() ? $chains->all() : ['TRC20', 'ERC20', 'BEP20'];
    }

    /**
     * @param  array{asset: string, method: string, amount: string, destination: string, network: ?string, account_name: ?string, withdrawal_password: string}  $data
     */
    public function request(User $user, array $data): Withdrawal
    {
        if (! $user->withdrawal_password) {
            throw ValidationException::withMessages([
                'withdrawal_password' => 'Anda harus mengatur password penarikan terlebih dahulu sebelum mengajukan penarikan.',
            ]);
        }

        if (! WithdrawalPinGuard::check($user, $data['withdrawal_password'])) {
            throw ValidationException::withMessages([
                'withdrawal_password' => 'Password penarikan salah.',
            ]);
        }

        $withdrawal = DB::transaction(function () use ($user, $data) {
            $wallet = Wallet::where('user_id', $user->id)->where('asset', $data['asset'])->lockForUpdate()->first();

            if (! $wallet || bccomp($wallet->balance, $data['amount'], 8) === -1) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo tidak mencukupi. Saldo tersedia: '.rtrim(rtrim($wallet->balance ?? '0', '0'), '.').' '.$data['asset'].'.',
                ]);
            }

            $wallet->update(['balance' => bcsub($wallet->balance, $data['amount'], 8)]);

            return Withdrawal::create([
                'user_id' => $user->id,
                'method' => $data['method'],
                'asset' => $data['asset'],
                'network' => $data['network'] ?? null,
                'account_name' => $data['account_name'] ?? null,
                'amount' => $data['amount'],
                'destination' => $data['destination'],
                'status' => 'pending',
            ]);
        });

        User::where('role', 'admin')->each(
            fn (User $admin) => $admin->notify(new AdminEventNotification(
                'Permintaan Penarikan Baru',
                "{$user->name} mengajukan penarikan dan menunggu persetujuan Anda.",
                route('admin.withdrawals.show', $withdrawal),
            )),
        );

        return $withdrawal;
    }

    public function approve(Withdrawal $withdrawal, User $admin): void
    {
        // Lock the row and re-check its status inside the transaction so a
        // double click (or two admins at once) cannot both pass the check.
        DB::transaction(function () use ($withdrawal, $admin) {
            $locked = $this->lockPending($withdrawal);

            $locked->update([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        });

        $withdrawal->refresh();
        $withdrawal->user->notify(new WithdrawalStatusUpdated($withdrawal, 'approved'));
    }

    public function reject(Withdrawal $withdrawal, User $admin, string $reason): void
    {
        DB::transaction(function () use ($withdrawal, $admin, $reason) {
            $locked = $this->lockPending($withdrawal);

            $wallet = Wallet::where('user_id', $locked->user_id)->where('asset', $locked->asset)->lockForUpdate()->first();

            if ($wallet) {
                $wallet->update(['balance' => bcadd($wallet->balance, $locked->amount, 8)]);
            } else {
                Wallet::create(['user_id' => $locked->user_id, 'asset' => $locked->asset, 'balance' => $locked->amount]);
            }

            $locked->update([
                'status' => 'rejected',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);
        });

        $withdrawal->refresh();
        $withdrawal->user->notify(new WithdrawalStatusUpdated($withdrawal, 'rejected'));
    }

    private function lockPending(Withdrawal $withdrawal): Withdrawal
    {
        $locked = Withdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);

        if ($locked->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Penarikan ini sudah diproses sebelumnya.']);
        }

        return $locked;
    }

    public function complete(
        Withdrawal $withdrawal,
        User $admin,
        ?string $txHash,
        ?string $notes,
        ?string $adminMessage = null,
        ?UploadedFile $proofImage = null,
    ): void {
        if ($withdrawal->status !== 'approved') {
            throw ValidationException::withMessages(['status' => 'Hanya penarikan berstatus approved yang bisa ditandai selesai.']);
        }

        if ($proofImage) {
            $proofPath = $proofImage->store("withdrawals/{$withdrawal->user_id}", 'public');
            $withdrawal->proof_image = $proofPath;
        }

        $withdrawal->update([
            'status' => 'completed',
            'tx_hash' => $txHash,
            'processing_notes' => $notes,
            'admin_message' => $adminMessage ?? $withdrawal->admin_message,
        ]);

        $withdrawal->user->notify(new WithdrawalStatusUpdated($withdrawal, 'completed'));
    }
}
