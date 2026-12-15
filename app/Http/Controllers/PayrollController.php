<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payslip;
use App\Services\Payroll;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PayrollController extends Controller
{
    public function __construct(private Payroll $payroll) {}

    /**
     * The month view: who to pay, who is already paid (or paid in advance).
     */
    public function index(Request $request): Response
    {
        $month = Payroll::month($request->query('month'));

        $rows = Member::activeIn($month)->orderBy('name')->get()->map(function (Member $member) use ($month) {
            $payslip = $member->payslips()->whereDate('month', $month)->first();
            $preview = $payslip ? null : $this->payroll->preview($member, $month);

            return [
                'member' => MemberController::summary($member),
                'status' => $payslip ? ($payslip->paid_in_advance ? 'advance' : 'paid') : 'due',
                'payslip' => $payslip ? MemberController::payslip($payslip) : null,
                'preview' => $preview ? [
                    'salary' => $preview['salary'],
                    'loan_deduction' => $preview['loan_deduction'],
                    'unpaid_leave_deduction' => $preview['unpaid_leave_deduction'],
                    'net_amount' => $preview['net_amount'],
                ] : null,
                'increment_overdue' => $member->incrementOverdue($month->endOfMonth()),
                'last_paid_month' => $member->payslips()->first()?->month->format('Y-m'),
                'paid_ahead_until' => $member->payslips()->whereDate('month', '>', $month)->first()?->month->format('Y-m'),
            ];
        });

        return Inertia::render('payroll/index', [
            'month' => $month->format('Y-m'),
            'rows' => $rows,
            'totals' => [
                'to_pay' => round($rows->where('status', 'due')->sum('preview.net_amount'), 2),
                'to_pay_count' => $rows->where('status', 'due')->count(),
                'paid' => round($rows->where('status', '!=', 'due')->sum('payslip.net_amount'), 2),
                'paid_count' => $rows->where('status', '!=', 'due')->count(),
            ],
        ]);
    }

    /**
     * The salary issue page for one member and month.
     */
    public function create(Request $request, Member $member): Response
    {
        $month = Payroll::month($request->query('month'));
        $payslip = $member->payslips()->whereDate('month', $month)->first();

        return Inertia::render('payroll/issue', [
            'member' => MemberController::summary($member),
            'month' => $month->format('Y-m'),
            'preview' => $this->payroll->preview($member, $month),
            'payslip' => $payslip ? MemberController::payslip($payslip) : null,
            'recent' => $member->payslips()->limit(6)->get()->map(fn (Payslip $p) => MemberController::payslip($p)),
            'increments' => $member->increments()->limit(5)->get()->map(fn ($i) => [
                'id' => $i->id,
                'effective_on' => $i->effective_on->toDateString(),
                'amount' => $i->amount,
                'new_salary' => $i->new_salary,
            ]),
            'today' => CarbonImmutable::today()->toDateString(),
        ]);
    }

    public function store(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'salary' => ['required', 'numeric', 'min:0'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'unpaid_leave_deduction' => ['nullable', 'numeric', 'min:0'],
            'other_deduction' => ['nullable', 'numeric', 'min:0'],
            'loans' => ['array'],
            'loans.*' => ['nullable', 'numeric', 'min:0'],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $month = Payroll::month($data['month']);
        $this->payroll->issue($member, $month, $data, $data['loans'] ?? []);

        return to_route('payroll.index', ['month' => $month->format('Y-m')])
            ->with('success', "Salary for {$month->format('F Y')} issued to {$member->name}.");
    }

    public function advance(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m'],
            'months' => ['required', 'integer', 'min:1', 'max:24'],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $created = $this->payroll->payInAdvance(
            $member,
            Payroll::month($data['from']),
            (int) $data['months'],
            CarbonImmutable::parse($data['paid_on']),
            $data['note'] ?? null,
        );

        $count = count($created);

        return to_route('payroll.index', ['month' => $data['from']])
            ->with('success', $count ? "Paid {$member->name} for {$count} ".str('month')->plural($count).'.' : 'Those months were already paid.');
    }

    public function destroy(Payslip $payslip): RedirectResponse
    {
        $month = $payslip->month->format('Y-m');
        $payslip->delete(); // loan deductions from this salary are removed with it

        return to_route('payroll.index', ['month' => $month])->with('success', 'Salary removed. Any loan deduction in it was reversed.');
    }
}
