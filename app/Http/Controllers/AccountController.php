<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8', 'different:current_password'],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();

        // Keeps this session signed in; AuthenticateSession signs out every other one.
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', $user->getAuthPassword());

        return redirect()->to(route('profile.edit').'#password')->with('status', __('ui.password_changed'));
    }

    public function updateEmailPreferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'categories' => ['nullable', 'array'],
            'categories.*' => ['string', 'distinct', 'in:'.implode(',', User::EMAIL_CATEGORIES)],
        ]);
        $request->user()->forceFill(['email_preferences' => array_values($data['categories'] ?? [])])->save();

        return redirect()->to(route('profile.edit').'#email')->with('status', __('ui.email_preferences_saved'));
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ]);

        $this->replaceAvatar($request->user(), $request->file('avatar')->store('avatars', 'local'));

        return redirect()->to(route('profile.edit').'#avatar')->with('status', __('ui.avatar_saved'));
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $this->replaceAvatar($request->user(), null);

        return redirect()->to(route('profile.edit').'#avatar')->with('status', __('ui.avatar_removed'));
    }

    // Avatars live on the private disk so that a private profile also hides its picture.
    public function showAvatar(string $username): StreamedResponse
    {
        $user = User::with('profile')->where('username', $username)->firstOrFail();
        $path = $user->profile?->avatar_path;

        abort_if($path === null || (! $user->profile->is_public && Auth::id() !== $user->id), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function replaceAvatar(User $user, ?string $path): void
    {
        $profile = $user->profile()->firstOrCreate();
        $old = $profile->avatar_path;
        $profile->forceFill(['avatar_path' => $path])->save();

        if ($old !== null) {
            Storage::disk('local')->delete($old);
        }
    }
}
