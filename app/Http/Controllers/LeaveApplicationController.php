<?php

namespace App\Http\Controllers;

use App\Http\Requests\LeaveApplicationRequest;
use App\Mail\LeaveApplicationNotificationMailer;
use App\Models\Leave;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class LeaveApplicationController extends Controller
{

    /**
     * @param Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        $teammate = auth()->user()->teammate;
        $leave = new Leave();
        $leave->start_date = Carbon::now();
        $leave->end_date = Carbon::now();
        $leave->leave_hours = 8;
        return view('leaves.application', compact('teammate', 'leave'));
    }

    /**
     * @param LeaveApplicationRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(LeaveApplicationRequest $request)
    {
        $teammate = auth()->user()->teammate;
        $balance = ($teammate->earned - $teammate->availed) - 1;
        if ($balance < 0) {
            return redirect()->back()->with('error', 'Sorry, You have already availed your earned leaves!');
        }

        $leave = $teammate->leaves()->save(new Leave($request->all()));
        Mail::to('rizwan@codebrisk.com', "HR")->send(new LeaveApplicationNotificationMailer($leave));
        return redirect()->route('home')->with('status', 'Leave Application has been submitted!');
    }


}
