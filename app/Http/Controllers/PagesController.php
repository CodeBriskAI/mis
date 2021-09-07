<?php

namespace App\Http\Controllers;


use Illuminate\View\View;

class PagesController extends Controller
{
    /**
     * @return View
     */
    public function employment_policy()
    {
        return view('pages.employment-policy');
    }
}
