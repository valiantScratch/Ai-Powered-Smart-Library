<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    /** Public landing page shown to guests (and linked back to from the navbar). */
    public function home(): View
    {
        return view('home');
    }
}
