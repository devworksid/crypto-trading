<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKycSubmissionRequest;
use App\Services\Kyc\KycService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KycController extends Controller
{
    public function show(Request $request, KycService $kycService): View
    {
        $user = $request->user();
        $latestSubmission = $user->kycSubmissions()->latest()->first();

        return view('users.kyc.show', [
            'user' => $user,
            'latestSubmission' => $latestSubmission,
            'canSubmit' => $kycService->canSubmit($user),
        ]);
    }

    public function store(StoreKycSubmissionRequest $request, KycService $kycService): RedirectResponse
    {
        $kycService->submit(
            $request->user(),
            $request->validated(),
            [
                'id_front' => $request->file('id_front'),
                'id_back' => $request->file('id_back'),
                'selfie' => $request->file('selfie'),
            ],
        );

        return redirect()->route('kyc.show')->with('status', 'kyc-submitted');
    }
}
