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

        // Everyone with salary still owed up to this month, including months left pending earlier.
        $owed = Member::all()->map(fn (Member $m) => $payroll->owed($m, $month))->filter(fn ($o) => $o['months'] !== []);

        $overdue = $members->filter(fn (Member $m) => $m->incrementOverdue())
            ->map(fn (Member $m) => MemberController::summary($m))->values();

        $loans = Loan::with('member')->get()->map(fn (Loan $l) => $l->toSummary())->filter(fn ($l) => $l['balance'] > 0)->values();

        return Inertia::render('dashboard', [
            'month' => $month->format('Y-m'),
            'stats' => [
                'members' => $members->count(),
                'monthly_payroll' => round($members->sum('salary'), 2),
                'to_pay_count' => $owed->count(),
                'to_pay_amount' => round($owed->sum('amount'), 2),
                'to_pay_months' => $owed->sum(fn ($o) => count($o['months'])),
                'loans_outstanding' => round($loans->sum('balance'), 2),
            ],
            'overdueIncrements' => $overdue,
            'loans' => $loans->take(8),
        ]);
    }
}
