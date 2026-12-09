<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfilePasswordRequest;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Models\Profiles;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Profile of the signed-in user. Every signed-in user can reach it (no menu permission), and it only ever touches
 * their own account: the user comes from the session, never from the request.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['profile', 'adminGroup']);

        return view('admin.profile.edit', [
            'user' => $user,
            'profile' => $user->profile,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Profiles::updateOrCreate(
            ['user_id' => $request->user()->getKey()],
            [
                'firstname' => $validated['firstname'],
                'lastname' => $validated['lastname'],
                'phone' => $validated['phone'] ?? null,
            ]
        );

        return redirect()->route('admin.profile.edit')->with('success', __('admin/profile.saved'));
    }

    /**
     * The new password is hashed by the model cast. The session and its token are left alone, so the user stays signed in here.
     */
    public function updatePassword(UpdateProfilePasswordRequest $request): RedirectResponse
    {
        $request->user()->fill(['password' => $request->validated('password')])->save();

        return redirect()->route('admin.profile.edit')->with('success', __('admin/profile.password_changed'));
    }
}
