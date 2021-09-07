<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        $teammate = auth()->user()->teammate;
        return view('users.me', compact('teammate'));
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $teammate = auth()->user()->teammate;
        $teammate->update($request->all());
        return redirect()->back()->with('status', 'Profile update!');

    }
}
