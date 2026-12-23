<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public const SUPPORT_EMAIL = 'support@freenetly.com';

    public function faq(): View
    {
        return view('pages.faq');
    }

    public function terms(): View
    {
        return view('pages.terms');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function refund(): View
    {
        return view('pages.refund');
    }

    public function contact(): View
    {
        return view('pages.contact', ['supportEmail' => self::SUPPORT_EMAIL]);
    }
}
