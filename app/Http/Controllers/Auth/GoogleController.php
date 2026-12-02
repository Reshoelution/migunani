<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\NewUserRegistered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    /**
     * Arahkan pengguna ke halaman login Google.
     */
    public function redirect(): RedirectResponse
    {
        if (
            ! config('services.google.client_id')
            || ! config('services.google.client_secret')
            || ! config('services.google.redirect')
        ) {
            return $this->failed(__('auth.google_not_configured'));
        }

        try {
            return Socialite::driver('google')->redirect();
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed(__('auth.google_failed'));
        }
    }

    /**
     * Tangani balasan Google: login, tautkan email lama, atau buat akun baru.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed(__('auth.google_failed'));
        }

        $email = $googleUser->getEmail();

        if (! $email) {
            return $this->failed(__('auth.google_email_missing'));
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower($email);

        if (($googleUser->getRaw()['email_verified'] ?? false) !== true) {
            return $this->failed(__('auth.google_email_unverified'));
        }

        $user = User::where('google_id', $googleId)->first();

        if (! $user) {
            $user = User::where('email', $email)->first();

            if ($user && $user->google_id && $user->google_id !== $googleId) {
                return $this->failed(__('auth.google_email_in_use'));
            }
        }

        if (! $user) {
            $user = User::create([
                'name' => Str::limit($googleUser->getName() ?: Str::before($email, '@'), 255, ''),
                'email' => $email,
                'google_id' => $googleId,
                'password' => Hash::make(Str::random(64)),
                'locale' => app()->getLocale(),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            $this->notifyAdmin($user);
        } elseif ($user->google_id === null) {
            if ($user->email_verified_at === null) {
                return $this->failed(__('auth.google_email_unverified'));
            }

            $user->forceFill([
                'google_id' => $googleId,
                'password' => Hash::make(Str::random(64)),
            ])->save();
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Kembali ke halaman masuk dengan pesan gagal.
     */
    private function failed(string $message): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->withErrors(['google' => $message]);
    }

    /**
     * Beri tahu admin tanpa menggagalkan login jika email error.
     */
    private function notifyAdmin(User $user): void
    {
        try {
            Notification::route('mail', config('app.admin.email'))
                ->notify(new NewUserRegistered($user));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
