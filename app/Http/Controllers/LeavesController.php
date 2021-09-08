<?php

namespace App\Http\Controllers;

use App\Mail\LeaveApprovedNotification;
use App\Models\Leave;
use App\Models\Teammate;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class LeavesController extends Controller
{
    /**
     * @param $teammate
     * @return View
     */
    public function index($teammate)
    {
        $teammate = Teammate::find($teammate);
        $teammate->employment_months = employment_months($teammate->date_of_joining);
        $types = leave_types();
        return view('leaves.index', compact('teammate', 'types'));
    }

    /**
     * @param $teammate
     * @return View
     */
    public function create($teammate)
    {
        $teammate = Teammate::find($teammate);
        $leave = new Leave();
        $leave->start_date = Carbon::now();
        $leave->end_date = Carbon::now();
        $leave->leave_hours = 8;
        $leave->types = leave_types();
        return view('leaves.create', compact('teammate', 'leave'));
    }

    /**
     * @param Request $request
     * @param $teammate
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, $teammate)
    {
        $request->merge(['end_date' => $request->start_date]);
        $teammate = Teammate::find($teammate);
        $teammate->leaves()->save(new Leave($request->all()));
        return redirect()->route('leaves.index', ['teammate' => $teammate->id])->with('status', 'Leave created!');
    }

    /**
     * Only admin can access it
     * @param $leave
     * @return \Illuminate\Http\RedirectResponse
     */
    public function approve($leave)
    {
        $leave = Leave::find($leave);

        $balance = ($leave->teammate->earned - $leave->teammate->availed) - 1;
        if ($balance < 0) {
            return redirect()->back()->with('error', 'Sorry, ' . $leave->teammate->full_name . ' has already availed his earned leaves!');
        }

        $leave->update(['approved' => 1]);
        Mail::to($leave->teammate->email, $leave->teammate->name)->send(new LeaveApprovedNotification($leave));
        return redirect()->route('home')->with('status', 'Leave has been approved!');
    }
}
