<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // Handle profile photo upload
        if ($request->hasFile('avatar')) {
            $this->deleteStoredAvatar($user->avatar);

            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = Storage::disk('public')->url($path);
        }

        // Handle avatar removal
        if ($request->input('remove_avatar') === '1') {
            $this->deleteStoredAvatar($user->avatar);
            $user->avatar = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete an uploaded avatar from disk. Google avatars live elsewhere and are left alone.
     */
    private function deleteStoredAvatar(?string $avatar): void
    {
        $path = parse_url((string) $avatar, PHP_URL_PATH) ?: '';

        if (str_starts_with($path, '/storage/avatars/')) {
            Storage::disk('public')->delete('avatars/' . basename($path));
        }
    }

    /**
     * Update the user's monthly budget limit.
     */
    public function updateBudget(Request $request)
    {
        $validated = $request->validate([
            'limit' => 'required|integer|min:0|max:4294967295',
        ]);

        $request->user()->update([
            'monthly_budget_limit' => $validated['limit'],
        ]);

        $user = $request->user();
        if ($user->telegram_chat_id) {
            defer(fn () => app(TelegramNotifier::class)->checkBudget($user));
        }

        return response()->json([
            'success' => true,
            'limit' => $validated['limit'],
            'message' => __('Limit anggaran bulanan berhasil diperbarui!'),
        ]);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        // User Google tidak punya password, jadi konfirmasinya dengan mengetik email
        $request->validateWithBag('userDeletion', $user->has_password
            ? ['password' => ['required', 'current_password']]
            : ['confirm_email' => ['bail', 'required', 'string', function ($attribute, $value, $fail) use ($user) {
                if (strcasecmp(trim($value), $user->email) !== 0) {
                    $fail(__('Email tidak sama dengan email akunmu.'));
                }
            }]]);

        Auth::logout();

        $this->deleteStoredAvatar($user->avatar);
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
