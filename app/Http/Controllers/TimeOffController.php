<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\TimeOff;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TimeOffController extends Controller
{
    public function index(Request $request): Response
    {
        $year = (int) ($request->integer('year') ?: CarbonImmutable::today()->year);

        $timeOffs = TimeOff::with('member')
            ->whereYear('start_date', $year)
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (TimeOff $t) => MemberController::timeOff($t));

        $balances = Member::activeIn(CarbonImmutable::today())->orderBy('name')->get()->map(fn (Member $m) => [
            'id' => $m->id,
            'name' => $m->name,
            'allowed' => $m->annual_leave_days,
            'paid_taken' => $m->paidLeaveTakenInYear($year),
            'unpaid_taken' => (float) $m->timeOffs()->where('type', 'unpaid')->whereYear('start_date', $year)->sum('days'),
        ]);

        return Inertia::render('time-off/index', [
            'year' => $year,
            'timeOffs' => $timeOffs,
            'balances' => $balances,
            'members' => Member::activeIn(CarbonImmutable::today())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'days' => ['required', 'numeric', 'min:0.5', 'max:366'],
            'type' => ['required', Rule::in(['paid', 'unpaid'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        TimeOff::create($data);

        return back()->with('success', 'Time off recorded.');
    }

    public function destroy(TimeOff $timeOff): RedirectResponse
    {
        $timeOff->delete();

        return back()->with('success', 'Time off removed.');
    }
}
