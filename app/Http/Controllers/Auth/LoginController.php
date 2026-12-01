<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Socialite;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        $title = 'ログイン';
        $meta_description = 'Portfolio Networkのクリエイターマイページへログインします。';
        return view('auth.login', compact('title', 'meta_description'));
    }

    protected function authenticated(Request $request, $user)
    {
        Cookie::queue('last_login_method', 'email', 60 * 24 * 365, null, null, false, false);
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $gUser = Socialite::driver('google')->stateless()->user();

            if (!$gUser || empty($gUser->getEmail())) {
                return redirect()->route('login')->with('error', 'Googleアカウントのメールアドレスを取得できませんでした。');
            }

            $user = User::where('email', $gUser->getEmail())->first();

            if ($user === null) {
                $user = $this->createUserByGoogle($gUser);
                session()->flash('ga4_event', [
                    'event' => 'cv_signup_complete',
                    'auth_method' => 'google',
                    'cv_signup_count' => 1,
                ]);
            } else {
                if ($user->email_verified_at === null) {
                    $user->email_verified_at = now();
                    $user->save();
                }
            }

            \Auth::login($user, true);

            return redirect('/')->withCookie(cookie('last_login_method', 'google', 60 * 24 * 365, null, null, false, false));
        } catch (\Exception $e) {
            \Log::error('Google OAuth Login Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->route('login')->with('error', 'Googleログインに失敗しました。もう一度お試しください。');
        }
    }

    public function createUserByGoogle($gUser)
    {
        $name = $gUser->getName() ?: explode('@', $gUser->getEmail())[0];

        return User::create([
            'name' => $name,
            'email' => $gUser->getEmail(),
            'password' => \Hash::make(uniqid('g_', true) . rand(10000, 99999)),
            'email_verified_at' => now(),
        ]);
    }
}
