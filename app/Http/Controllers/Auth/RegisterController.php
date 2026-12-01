<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    use RegistersUsers;

    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct()
    {
        $this->middleware('guest');
    }

    public function showRegistrationForm()
    {
        $title = '無料クリエイター会員登録';
        $meta_description = 'Portfolio Networkに無料会員登録して、あなたのポートフォリオサイトを世界に発信しましょう。Googleアカウントまたはメールアドレスで1分で登録できます。';
        return view('auth.register', compact('title', 'meta_description'));
    }

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    protected function create(array $data)
    {
        return User::create([
            'name' => Str::of($data['email'])->before('@'),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
    }

    protected function registered(Request $request, $user)
    {
        session()->flash('ga4_event', [
            'event' => 'cv_signup_complete',
            'auth_method' => 'email',
            'cv_signup_count' => 1,
        ]);
    }
}
