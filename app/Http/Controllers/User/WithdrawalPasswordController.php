<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Support\WithdrawalPinGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class WithdrawalPasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'withdrawal_password' => ['required', 'digits:6', 'confirmed'],
        ];

        if ($user->withdrawal_password) {
            $rules['current_withdrawal_password'] = [
                'required',
                'digits:6',
                function ($attribute, $value, $fail) use ($user) {
                    if (! WithdrawalPinGuard::check($user, (string) $value, $attribute)) {
                        $fail('The current withdrawal password is incorrect.');
                    }
                },
            ];
        }

        $validated = $request->validateWithBag('updateWithdrawalPassword', $rules);

        $user->update(['withdrawal_password' => Hash::make($validated['withdrawal_password'])]);

        return back()->with('status', 'withdrawal-password-updated');
    }
}
