<?php

namespace App\Http\Controllers;

use App\Models\Increment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Payslip;
use App\Models\TimeOff;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $showFormer = $request->boolean('former');
        $today = CarbonImmutable::today();

        $members = Member::query()
            ->when(! $showFormer, fn ($q) => $q->activeIn($today))
            ->orderBy('name')
            ->get()
            ->map(fn (Member $m) => [
                ...self::summary($m),
                'outstanding_loans' => $m->outstandingLoanBalance(),
            ]);

        return Inertia::render('members/index', [
            'members' => $members,
            'showFormer' => $showFormer,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('members/form', ['member' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $member = Member::create($this->validated($request));

        return to_route('members.show', $member)->with('success', 'Member added.');
    }

    public function show(Member $member): Response
    {
        $year = CarbonImmutable::today()->year;
        $leave = $member->leaveSummary($year);

        return Inertia::render('members/show', [
            'member' => [
                ...self::summary($member),
                'notes' => $member->notes,
                'paid_leave_taken' => $member->paidLeaveTakenInYear($year),
                'outstanding_loans' => $member->outstandingLoanBalance(),
            ],
            'year' => $year,
            'payslips' => $member->payslips()->get()->map(fn (Payslip $p) => self::payslip($p)),
            'increments' => $member->increments()->get()->map(fn (Increment $i) => [
                'id' => $i->id,
                'effective_on' => $i->effective_on->toDateString(),
                'previous_salary' => $i->previous_salary,
                'amount' => $i->amount,
                'new_salary' => $i->new_salary,
                'note' => $i->note,
            ]),
            'loans' => $member->loans()->with('repayments')->get()->map(fn (Loan $l) => [
                ...$l->toSummary(),
                'repayments' => $l->repayments->map(fn ($r) => [
                    'id' => $r->id,
                    'amount' => $r->amount,
                    'paid_on' => $r->paid_on->toDateString(),
                    'note' => $r->note,
                    'from_salary' => $r->payslip_id !== null,
                ]),
            ]),
            'timeOffs' => $member->timeOffs()->get()->map(fn (TimeOff $t) => self::timeOff($t, $leave['over_by_time_off'][$t->id] ?? 0)),
            'leave' => collect($leave)->except('over_by_time_off'),
            'bonuses' => $member->bonuses()->get()->map(fn ($b) => $b->toSummary()),
        ]);
    }

    public function edit(Member $member): Response
    {
        return Inertia::render('members/form', [
            'member' => [
                ...$member->only(['id', 'name', 'email', 'phone', 'designation', 'salary', 'increment_every_months', 'increment_type', 'increment_value', 'annual_leave_days', 'notes']),
                'joined_on' => $member->joined_on->toDateString(),
                'left_on' => $member->left_on?->toDateString(),
                'pay_from' => $member->payFromMonth()->format('Y-m'),
                'has_increments' => $member->increments()->exists(),
            ],
        ]);
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $data = $this->validated($request);

        // Once increments exist, the salary only changes through increments,
        // so the salary history stays correct.
        if ($member->increments()->exists()) {
            unset($data['salary']);
        }

        $member->update($data);

        return to_route('members.show', $member)->with('success', 'Member updated.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        $member->delete();

        return to_route('members.index')->with('success', 'Member deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'designation' => ['nullable', 'string', 'max:255'],
            'joined_on' => ['required', 'date'],
            'left_on' => ['nullable', 'date', 'after_or_equal:joined_on'],
            'pay_from' => ['nullable', 'date_format:Y-m'],
            'salary' => ['required', 'numeric', 'min:0'],
            'increment_every_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'increment_type' => ['required', Rule::in(['percent', 'fixed'])],
            'increment_value' => ['nullable', 'numeric', 'min:0', 'required_with:increment_every_months'],
            'annual_leave_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // The form always sends every field; anything left out means "cleared".
        $data += array_fill_keys(['email', 'phone', 'designation', 'left_on', 'increment_every_months', 'increment_value', 'notes'], null);
        $data['annual_leave_days'] ??= 0;
        // Left empty, the model picks the month they joined (or this month, for someone who joined earlier).
        $data['pay_from'] = filled($data['pay_from'] ?? null) ? CarbonImmutable::createFromFormat('Y-m-d', $data['pay_from'].'-01') : null;

        return $data;
    }

    public static function summary(Member $m): array
    {
        return [
            'id' => $m->id,
            'name' => $m->name,
            'email' => $m->email,
            'phone' => $m->phone,
            'designation' => $m->designation,
            'joined_on' => $m->joined_on->toDateString(),
            'left_on' => $m->left_on?->toDateString(),
            'active' => $m->isActive(),
            'salary' => $m->salary,
            'annual_leave_days' => $m->annual_leave_days,
            'increment_policy' => $m->incrementPolicyLabel(),
            'increment_due_on' => $m->nextIncrementDueOn()?->toDateString(),
            'increment_overdue' => $m->incrementOverdue(),
            'suggested_increment' => $m->suggestedIncrement(),
            'leave_needs_decision' => $m->leaveSummary(CarbonImmutable::today()->year)['needs_decision'] > 0,
        ];
    }

    public static function payslip(Payslip $p): array
    {
        return [
            'id' => $p->id,
            'member_id' => $p->member_id,
            'month' => $p->month->format('Y-m'),
            'salary' => $p->salary,
            'bonus' => $p->bonus,
            'loan_deduction' => $p->loan_deduction,
            'advance_deduction' => $p->advance_deduction,
            'unpaid_leave_deduction' => $p->unpaid_leave_deduction,
            'other_deduction' => $p->other_deduction,
            'net_amount' => $p->net_amount,
            'paid_on' => $p->paid_on->toDateString(),
            'paid_in_advance' => $p->paid_in_advance,
            'note' => $p->note,
        ];
    }

    public static function timeOff(TimeOff $t, float $overDays = 0): array
    {
        return [
            'id' => $t->id,
            'member_id' => $t->member_id,
            'member_name' => $t->member?->name,
            'start_date' => $t->start_date->toDateString(),
            'end_date' => $t->end_date->toDateString(),
            'days' => $t->days,
            'type' => $t->type,
            'reason' => $t->reason,
            'over_days' => $overDays,
            'over_action' => $t->over_action,
            'deduct_days' => $t->deduct_days,
            'deduct_month' => $t->deduct_month?->format('Y-m'),
            'action_note' => $t->action_note,
            'action_on' => $t->action_on?->toDateString(),
        ];
    }
}
