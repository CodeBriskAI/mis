<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeUserPasswordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;


class ChangeUserPasswordController extends Controller
{
    /**
     * @param Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        return view('auth.user.change-password');
    }

    /**
     * @param ChangeUserPasswordRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(ChangeUserPasswordRequest $request)
    {
        $user = auth()->user();

        if (Hash::check($request->old_password, $user->password)) {
            $user->password = bcrypt($request->new_password);
            $user->save();

            return redirect()->to('/')->with('status', 'Password changed!');
        }

        return redirect()->back()->withErrors(['error' => 'Invalid current password']);
    }
}
