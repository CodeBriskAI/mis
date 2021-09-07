<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdmissionRequest;
use App\Mail\AdmissionNotificationMailer;
use App\Models\Admission;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;


class AdmissionsController extends Controller
{
    /**
     * @return View
     */
    public function create()
    {
        return view('admissions.apply');
    }

    /**
     * @param AdmissionRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(AdmissionRequest $request)
    {
        Admission::create($request->all());
        Mail::to(config($request->email, $request->fullName))->send(new AdmissionNotificationMailer($request));
        return redirect()->back()->with('status', 'Your admission form has been submitted!');
    }

}
