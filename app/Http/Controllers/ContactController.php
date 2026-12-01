<?php

namespace App\Http\Controllers;

use App\Mail\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function result()
    {
        $title = 'お問い合わせ送信完了';
        $meta_description = 'Portfolio Networkへのお問い合わせを受け付けました。';
        return view('contact.result', compact('title', 'meta_description'));
    }

    public function send(Request $request)
    {
        $rules = [
            'name' => 'required|string',
            'email' => 'required|email',
            'message' => 'required',
        ];
        $this->validate($request, $rules);

        $to = [
            ['email' => config('app.sender_address'), 'name' => config('app.sender_name')],
        ];

        $data = $request->only('name', 'email', 'message');
        Mail::to($to)->send(new Contact($data));

        session()->flash('ga4_event', [
            'event' => 'cv_contact_complete',
            'cta_location' => '/contact/result',
            'cv_contact_count' => 1,
        ]);

        return redirect()->route('contact.result');
    }

    public function contact()
    {
        $user = Auth::user();
        $title = 'お問い合わせ';
        $meta_description = 'Portfolio Networkに関するご質問・ご要望・掲載のご相談はこちらからお問い合わせください。';
        return view('contact.index', compact('user', 'title', 'meta_description'));
    }
}
