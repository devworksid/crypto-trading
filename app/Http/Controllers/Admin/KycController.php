<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KycSubmission;
use App\Services\Kyc\KycService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KycController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $submissions = KycSubmission::query()
            ->when($search, function ($query, $search) {
                $query->whereHas('user', function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status, fn ($query, $status) => $query->where('status', $status))
            ->with('user:id,name,email')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.kyc.index', compact('submissions'));
    }

    public function show(KycSubmission $kyc): View
    {
        $kyc->load(['user', 'reviewer']);

        return view('admin.kyc.show', ['submission' => $kyc]);
    }

    public function approve(KycSubmission $kyc, KycService $kycService): RedirectResponse
    {
        abort_if($kyc->status !== 'pending', 403);

        $kycService->approve($kyc, auth()->user());

        return redirect()->route('admin.kyc.show', $kyc)->with('status', 'kyc-approved');
    }

    public function reject(Request $request, KycSubmission $kyc, KycService $kycService): RedirectResponse
    {
        abort_if($kyc->status !== 'pending', 403);

        $validated = $request->validateWithBag('rejectKyc', [
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $kycService->reject($kyc, auth()->user(), $validated['rejection_reason']);

        return redirect()->route('admin.kyc.show', $kyc)->with('status', 'kyc-rejected');
    }
}
