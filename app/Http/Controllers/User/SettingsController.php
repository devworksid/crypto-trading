<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('users.settings.index', ['user' => request()->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ]);

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            // Delete old profile photo if exists
            if ($user->profile_photo && \Storage::disk('public')->exists($user->profile_photo)) {
                \Storage::disk('public')->delete($user->profile_photo);
            }

            // Store new profile photo
            $path = $request->file('profile_photo')->store('profile-photos', 'public');

            // Hostinger/LiteSpeed: newly uploaded files may be created with a
            // restrictive permission that the web server cannot read (403).
            // Ensure the file is world-readable (0644); the folder stays 0755.
            $uploaded = \Storage::disk('public')->path($path);
            if ($uploaded !== '' && is_file($uploaded)) {
                @chmod($uploaded, 0644);
            }

            $validated['profile_photo'] = $path;
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('settings.index')->with('status', 'profile-updated');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $request->user()->update(['password' => bcrypt($validated['password'])]);

        return redirect()->route('settings.index')->with('status', 'password-updated');
    }

    public function updateWithdrawalPassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'withdrawal_password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $request->user()->update(['withdrawal_password' => bcrypt($validated['withdrawal_password'])]);

        return redirect()->route('settings.index')->with('status', 'withdrawal-password-updated');
    }
}
