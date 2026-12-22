<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\TimeOff;
use App\Services\Payroll;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TimeOffController extends Controller
{
    public function index(Request $request): Response
    {
        $year = (int) ($request->integer('year') ?: CarbonImmutable::today()->year);

        $members = Member::orderBy('name')->get();
        $summaries = $members->mapWithKeys(fn (Member $m) => [$m->id => $m->leaveSummary($year)]);

        $timeOffs = TimeOff::with('member')
            ->whereYear('start_date', $year)
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (TimeOff $t) => MemberController::timeOff($t, $summaries[$t->member_id]['over_by_time_off'][$t->id] ?? 0));

        $balances = $members
            ->filter(fn (Member $m) => $m->isActive() || $summaries[$m->id]['paid_taken'] + $summaries[$m->id]['unpaid_taken'] > 0)
            ->map(fn (Member $m) => ['id' => $m->id, 'name' => $m->name, ...collect($summaries[$m->id])->except('over_by_time_off')->all()])
            ->values();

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

    /**
     * Decide what happens to paid leave taken past the yearly allowance: a warning, a salary deduction, or let it go.
     * Nothing is sent to anyone; a warning is only recorded here.
     */
    public function decide(Request $request, TimeOff $timeOff): RedirectResponse
    {
        $over = $timeOff->member->leaveSummary($timeOff->start_date->year)['over_by_time_off'][$timeOff->id] ?? 0;

        if ($over <= 0) {
            throw ValidationException::withMessages(['action' => 'This time off is within the leave allowance.']);
        }

        $data = $request->validate([
            'action' => ['required', Rule::in(['warned', 'deducted', 'allowed'])],
            'days' => ['required_if:action,deducted', 'nullable', 'numeric', 'min:0.5', 'max:'.$timeOff->days],
            'month' => ['required_if:action,deducted', 'nullable', 'date_format:Y-m'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $deductMonth = null;
        if ($data['action'] === 'deducted') {
            $deductMonth = Payroll::month($data['month']);
            if ($timeOff->member->payslips()->whereDate('month', $deductMonth)->exists()) {
                throw ValidationException::withMessages(['month' => "{$deductMonth->format('F Y')} is already paid. Choose a month that isn't paid yet."]);
            }
        }

        $timeOff->update([
            'over_action' => $data['action'],
            'deduct_days' => $data['action'] === 'deducted' ? round((float) $data['days'], 1) : 0,
            'deduct_month' => $deductMonth,
            'action_note' => $data['note'] ?? null,
            'action_on' => CarbonImmutable::today(),
        ]);

        return back()->with('success', match ($data['action']) {
            'warned' => 'Warning recorded.',
            'deducted' => "{$timeOff->deduct_days} days will come off the {$deductMonth->format('F Y')} salary.",
            'allowed' => 'Marked as allowed.',
        });
    }

    /**
     * Take back a decision, as long as a deduction hasn't already been paid out.
     */
    public function undecide(TimeOff $timeOff): RedirectResponse
    {
        if ($timeOff->over_action === 'deducted' && $timeOff->member->payslips()->whereDate('month', $timeOff->deduct_month)->exists()) {
            throw ValidationException::withMessages(['action' => 'That salary is already paid with the deduction. Remove the salary first.']);
        }

        $timeOff->update(['over_action' => null, 'deduct_days' => 0, 'deduct_month' => null, 'action_note' => null, 'action_on' => null]);

        return back()->with('success', 'Decision removed.');
    }

    public function destroy(TimeOff $timeOff): RedirectResponse
    {
        $timeOff->delete();

        return back()->with('success', 'Time off removed.');
    }
}
