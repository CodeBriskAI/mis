<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\Member;
use App\Models\Payslip;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Payroll
{
    public static function month(?string $value): CarbonImmutable
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            return CarbonImmutable::createFromFormat('Y-m-d', $value.'-01')->startOfDay();
        }

        return CarbonImmutable::today()->startOfMonth();
    }

    /**
     * What a member should be paid for a month, before anything is issued.
     */
    public function preview(Member $member, CarbonInterface $month): array
    {
        $month = CarbonImmutable::parse($month)->startOfMonth();
        $salary = $member->salaryForMonth($month);

        $loans = $member->loans()->get()
            ->map(fn (Loan $loan) => [
                'id' => $loan->id,
                'type' => $loan->type,
                'amount' => $loan->amount,
                'balance' => $loan->balance(),
                'installment' => $loan->installment,
                'deduction' => $loan->deductionFor($month),
                'note' => $loan->note,
            ])
            ->filter(fn ($loan) => $loan['balance'] > 0)
            ->values();

        $unpaidDays = (float) $member->timeOffs()
            ->where('type', 'unpaid')
            ->whereDate('start_date', '>=', $month->toDateString())
            ->whereDate('start_date', '<=', $month->endOfMonth()->toDateString())
            ->sum('days');

        $unpaidDeduction = $unpaidDays > 0 ? round($salary / $month->daysInMonth * $unpaidDays) : 0;
        $loanDeduction = round($loans->sum('deduction'), 2);

        return [
            'month' => $month->format('Y-m'),
            'salary' => $salary,
            'bonus' => 0,
            'loans' => $loans,
            'loan_deduction' => $loanDeduction,
            'unpaid_days' => $unpaidDays,
            'unpaid_leave_deduction' => $unpaidDeduction,
            'other_deduction' => 0,
            'net_amount' => round($salary - $loanDeduction - $unpaidDeduction, 2),
            'increment_overdue' => $member->incrementOverdue($month->endOfMonth()),
            'increment_due_on' => $member->nextIncrementDueOn()?->toDateString(),
            'suggested_increment' => $member->suggestedIncrement(),
        ];
    }

    /**
     * Issue a salary for one month, recording loan deductions as repayments.
     *
     * @param  array<int, float>  $loanDeductions  loan id => amount
     */
    public function issue(Member $member, CarbonInterface $month, array $data, array $loanDeductions = []): Payslip
    {
        $month = CarbonImmutable::parse($month)->startOfMonth();

        if ($member->payslips()->whereDate('month', $month)->exists()) {
            throw ValidationException::withMessages(['month' => "{$member->name} is already paid for {$month->format('F Y')}."]);
        }

        return DB::transaction(function () use ($member, $month, $data, $loanDeductions) {
            $loans = $member->loans()->get()->keyBy('id');
            $loanTotal = 0;

            foreach ($loanDeductions as $loanId => $amount) {
                $amount = round((float) $amount, 2);
                if ($amount <= 0) {
                    continue;
                }
                $loan = $loans->get($loanId);
                if (! $loan) {
                    throw ValidationException::withMessages(['loans' => 'That loan does not belong to this member.']);
                }
                if ($amount > $loan->balance()) {
                    throw ValidationException::withMessages(['loans' => 'A deduction is more than what is left on the loan.']);
                }
                $loanTotal += $amount;
            }

            $paidOn = CarbonImmutable::parse($data['paid_on'] ?? today());
            $salary = round((float) $data['salary'], 2);
            $bonus = round((float) ($data['bonus'] ?? 0), 2);
            $unpaid = round((float) ($data['unpaid_leave_deduction'] ?? 0), 2);
            $other = round((float) ($data['other_deduction'] ?? 0), 2);

            $payslip = $member->payslips()->create([
                'month' => $month,
                'salary' => $salary,
                'bonus' => $bonus,
                'loan_deduction' => round($loanTotal, 2),
                'unpaid_leave_deduction' => $unpaid,
                'other_deduction' => $other,
                'net_amount' => round($salary + $bonus - $loanTotal - $unpaid - $other, 2),
                'paid_on' => $paidOn,
                'paid_in_advance' => $paidOn->lt($month),
                'note' => $data['note'] ?? null,
            ]);

            foreach ($loanDeductions as $loanId => $amount) {
                if ((float) $amount > 0) {
                    $payslip->repayments()->create([
                        'loan_id' => $loanId,
                        'amount' => round((float) $amount, 2),
                        'paid_on' => $paidOn,
                        'note' => 'Deducted from '.$month->format('F Y').' salary',
                    ]);
                }
            }

            return $payslip;
        });
    }

    /**
     * Pay salary ahead for several months. Months already paid are skipped.
     *
     * @return array<int, Payslip>
     */
    public function payInAdvance(Member $member, CarbonInterface $from, int $months, CarbonInterface $paidOn, ?string $note = null): array
    {
        $from = CarbonImmutable::parse($from)->startOfMonth();
        $created = [];

        DB::transaction(function () use ($member, $from, $months, $paidOn, $note, &$created) {
            for ($i = 0; $i < $months; $i++) {
                $month = $from->addMonthsNoOverflow($i);
                if ($member->payslips()->whereDate('month', $month)->exists()) {
                    continue;
                }
                $salary = $member->salaryForMonth($month);
                $created[] = $member->payslips()->create([
                    'month' => $month,
                    'salary' => $salary,
                    'net_amount' => $salary,
                    'paid_on' => $paidOn,
                    'paid_in_advance' => CarbonImmutable::parse($paidOn)->lt($month),
                    'note' => $note ?: 'Paid in advance',
                ]);
            }
        });

        return $created;
    }
}
