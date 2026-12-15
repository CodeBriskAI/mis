<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Member;
use App\Services\Payroll;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Payroll $payroll): Response
    {
        $month = CarbonImmutable::today()->startOfMonth();
        $members = Member::activeIn($month)->orderBy('name')->get();

        $due = $members->filter(fn (Member $m) => ! $m->payslips()->whereDate('month', $month)->exists());

        $overdue = $members->filter(fn (Member $m) => $m->incrementOverdue())
            ->map(fn (Member $m) => MemberController::summary($m))->values();

        $loans = Loan::with('member')->get()->map(fn (Loan $l) => $l->toSummary())->filter(fn ($l) => $l['balance'] > 0)->values();

        return Inertia::render('dashboard', [
            'month' => $month->format('Y-m'),
            'stats' => [
                'members' => $members->count(),
                'monthly_payroll' => round($members->sum('salary'), 2),
                'to_pay_count' => $due->count(),
                'to_pay_amount' => round($due->sum(fn (Member $m) => $payroll->preview($m, $month)['net_amount']), 2),
                'loans_outstanding' => round($loans->sum('balance'), 2),
            ],
            'overdueIncrements' => $overdue,
            'loans' => $loans->take(8),
        ]);
    }
}
