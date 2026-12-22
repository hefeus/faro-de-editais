<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AuthenticateWithGoogle;
use App\Data\GoogleIdentity;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

final class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, AuthenticateWithGoogle $authenticate): RedirectResponse
    {
        try {
            $identity = GoogleIdentity::fromSocialite(Socialite::driver('google')->user());
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed(__('Unable to sign in with Google. Please try again.'));
        }

        $user = $authenticate($identity);

        if ($user === null) {
            return $this->failed(__('Your Google email address is not verified. Log in with email and password.'));
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => false]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(config('fortify.home'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
