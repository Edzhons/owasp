<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Publiskās informatīvās lapas (pieejamas visiem).
 */
class PageController extends Controller
{
    public function home(): View
    {
        return view('pages.home');
    }

    public function security(): View
    {
        return view('pages.security');
    }
}
