<?php

namespace App\Http\Controllers;

use App\Models\Callout;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        return view('home');
    }

    /**
     * @return View
     */
    public function home()
    {
        $callouts = Callout::all();
        return view('home', compact('callouts'));
    }
}
