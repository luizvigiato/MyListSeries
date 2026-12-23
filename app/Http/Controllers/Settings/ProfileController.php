<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Support\ImageStore;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, ImageStore $images): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->except(['photo', 'remove_photo']));

        if ($request->hasFile('photo') || $request->boolean('remove_photo')) {
            $images->delete($user->photo);
            $user->photo = $request->hasFile('photo')
                ? $images->store($request->file('photo'), ImageStore::PHOTO)
                : null;
        }

        if ($user->isDirty('locale')) {
            $request->session()->put('locale', $user->locale);
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request, ImageStore $images): RedirectResponse
    {
        $user = $request->user();

        // Files are not covered by the database cascade.
        $images->delete($user->photo);
        $user->series()->whereNotNull('cover')->pluck('cover')->each(fn (string $cover) => $images->delete($cover));
        $user->mangas()->whereNotNull('cover')->pluck('cover')->each(fn (string $cover) => $images->delete($cover));

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
