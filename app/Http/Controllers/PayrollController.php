<?php

namespace App\Http\Controllers;

use App\Models\Loan;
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
     * The month view: who to pay, who is already paid (or paid ahead), and what is still owed from earlier months.
     */
    public function index(Request $request): Response
    {
        $month = Payroll::month($request->query('month'));

        $rows = Member::orderBy('name')->get()->map(function (Member $member) use ($month) {
            $payslip = $member->payslips()->whereDate('month', $month)->first();
            $plan = $this->payroll->owed($member, $month)['plan'];
            $thisMonth = collect($plan)->firstWhere('month', $month->format('Y-m'));
            $earlier = array_values(array_filter($plan, fn ($p) => $p['month'] !== $month->format('Y-m')));

            if (! $payslip && ! $thisMonth && $earlier === []) {
                return null; // nothing paid or owed for this month
            }

            $status = match (true) {
                $payslip !== null => $payslip->paid_in_advance ? 'advance' : 'paid',
                $thisMonth !== null => 'due',
                default => 'not_owed',
            };

            return [
                'member' => MemberController::summary($member),
                'status' => $status,
                'payslip' => $payslip ? MemberController::payslip($payslip) : null,
                'this_month' => $thisMonth ? [
                    'salary' => $thisMonth['salary'],
                    'bonus' => $thisMonth['bonus'],
                    'loan_deduction' => $thisMonth['loan_deduction'],
                    'advance_deduction' => $thisMonth['advance_deduction'],
                    'unpaid_leave_deduction' => $thisMonth['unpaid_leave_deduction'],
                    'net_amount' => $thisMonth['net_amount'],
                ] : null,
                'earlier' => [
                    'months' => array_column($earlier, 'month'),
                    'amount' => round(array_sum(array_column($earlier, 'net_amount')), 2),
                ],
                'total_owed' => round(array_sum(array_column($plan, 'net_amount')), 2),
                'increment_overdue' => $member->incrementOverdue($month->endOfMonth()),
                'leave_needs_decision' => $member->leaveSummary($month->year)['needs_decision'] > 0,
                'last_paid_month' => $member->payslips()->whereDate('month', '<=', $month)->first()?->month->format('Y-m'),
                'paid_ahead_until' => $member->payslips()->whereDate('month', '>', $month)->first()?->month->format('Y-m'),
            ];
        })->filter()->values();

        $owing = $rows->filter(fn ($r) => $r['status'] === 'due' || $r['earlier']['months'] !== []);

        return Inertia::render('payroll/index', [
            'month' => $month->format('Y-m'),
            'rows' => $rows,
            'totals' => [
                'this_month' => round($rows->where('status', 'due')->sum('this_month.net_amount'), 2),
                'this_month_count' => $rows->where('status', 'due')->count(),
                'earlier' => round($rows->sum('earlier.amount'), 2),
                'earlier_count' => $rows->filter(fn ($r) => $r['earlier']['months'] !== [])->count(),
                'to_pay' => round($rows->sum('total_owed'), 2),
                'to_pay_count' => $owing->count(),
                'paid' => round($rows->whereIn('status', ['paid', 'advance'])->sum('payslip.net_amount'), 2),
                'paid_count' => $rows->whereIn('status', ['paid', 'advance'])->count(),
                'settled_count' => $rows->count() - $owing->count(),
            ],
        ]);
    }

    /**
     * The salary page for one member: pay one or several months, or look at a month already paid.
     */
    public function create(Request $request, Member $member): Response
    {
        $month = Payroll::month($request->query('month'));
        $today = CarbonImmutable::today();
        $payslip = $member->payslips()->whereDate('month', $month)->first();

        $choices = $this->choices($member, $month, $today);
        $choiceKeys = array_column($choices, 'month');

        $selected = collect((array) $request->query('months', []))
            ->filter(fn ($m) => is_string($m) && in_array($m, $choiceKeys, true))
            ->values()->all();
        if (! $request->has('months')) {
            // By default: everything still owed up to the month being looked at.
            $selected = array_values(array_filter($choiceKeys, fn ($m) => $m <= $month->format('Y-m') && $member->owesSalaryFor(Payroll::month($m))));
        }
        $skipLoans = collect((array) $request->query('skip_loans', []))->map(fn ($id) => (int) $id)->filter()->values()->all();

        $plan = $this->payroll->plan($member, $selected, $skipLoans);

        return Inertia::render('payroll/issue', [
            'member' => [...MemberController::summary($member), 'pay_from' => $member->payFromMonth()->format('Y-m')],
            'month' => $month->format('Y-m'),
            'preview' => $payslip ? null : $this->payroll->preview($member, $month),
            'payslip' => $payslip ? MemberController::payslip($payslip) : null,
            'choices' => $choices,
            'selected' => array_column($plan, 'month'),
            'skipLoans' => $skipLoans,
            'plan' => [
                'months' => array_map(fn ($p) => collect($p)->only([
                    'month', 'salary', 'bonus', 'loan_deduction', 'advance_deduction', 'unpaid_days', 'over_allowance_days', 'unpaid_leave_deduction', 'net_amount',
                ])->all(), $plan),
                'total' => round(array_sum(array_column($plan, 'net_amount')), 2),
            ],
            'loans' => $member->loans()->get()->map(fn (Loan $l) => $l->toSummary())->filter(fn ($l) => $l['balance'] > 0)->values(),
            'bonuses' => $member->bonuses()->whereNull('payslip_id')->get()->map(fn ($b) => $b->toSummary()),
            'recent' => $member->payslips()->limit(6)->get()->map(fn (Payslip $p) => MemberController::payslip($p)),
            'increments' => $member->increments()->limit(5)->get()->map(fn ($i) => [
                'id' => $i->id,
                'effective_on' => $i->effective_on->toDateString(),
                'amount' => $i->amount,
                'new_salary' => $i->new_salary,
            ]),
            'today' => $today->toDateString(),
        ]);
    }

    /**
     * Unpaid months that can be paid from this page: everything still owed, plus up to six months ahead.
     *
     * @return list<array{month: string, kind: string, owed: bool}>
     */
    private function choices(Member $member, CarbonImmutable $month, CarbonImmutable $today): array
    {
        $thisMonth = $today->startOfMonth();
        $from = $member->payFromMonth()->min($month);
        $to = $month->max($thisMonth)->addMonthsNoOverflow(6);
        if ($member->left_on) {
            $to = $to->min($member->left_on->startOfMonth());
        }
        $from = $from->max($member->joined_on->startOfMonth());

        $paid = $member->payslips()->pluck('month')->map(fn ($m) => CarbonImmutable::parse($m)->format('Y-m'))->flip();
        $choices = [];

        for ($m = $from; $m->lte($to); $m = $m->addMonthNoOverflow()) {
            if ($paid->has($m->format('Y-m'))) {
                continue;
            }
            $choices[] = [
                'month' => $m->format('Y-m'),
                'kind' => $m->lt($thisMonth) ? 'past' : ($m->eq($thisMonth) ? 'current' : 'ahead'),
                'owed' => $member->owesSalaryFor($m),
            ];
        }

        return $choices;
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

    /**
     * Pay one or several months together: months left pending, this month, or months ahead.
     */
    public function pay(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'months' => ['required', 'array', 'min:1', 'max:36'],
            'months.*' => ['required', 'date_format:Y-m'],
            'skip_loans' => ['array'],
            'skip_loans.*' => ['integer'],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'return_month' => ['nullable', 'date_format:Y-m'],
        ]);

        $payslips = $this->payroll->payMonths(
            $member,
            $data['months'],
            CarbonImmutable::parse($data['paid_on']),
            $data['note'] ?? null,
            array_map('intval', $data['skip_loans'] ?? []),
        );

        $count = count($payslips);
        $first = $payslips[0]->month;
        $last = $payslips[$count - 1]->month;
        $span = $count === 1 ? $first->format('F Y') : $first->format('M Y').' to '.$last->format('M Y');
        $total = number_format(array_sum(array_map(fn (Payslip $p) => $p->net_amount, $payslips)));

        return to_route('payroll.index', ['month' => $data['return_month'] ?? $last->format('Y-m')])
            ->with('success', "Paid {$member->name} Rs {$total} for {$span}.");
    }

    public function destroy(Payslip $payslip): RedirectResponse
    {
        $month = $payslip->month->format('Y-m');
        $payslip->delete(); // loan deductions from this salary are removed with it

        return to_route('payroll.index', ['month' => $month])->with('success', 'Salary removed. Any loan deduction in it was reversed.');
    }
}
