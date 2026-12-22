<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\Member;
use App\Models\Payslip;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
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
     *
     * @param  array<int, float>  $alreadyPlanned  loan id => amount already set aside from earlier months being paid together
     * @param  list<int>  $skipLoans  loans not to deduct this time
     */
    public function preview(Member $member, CarbonInterface $month, array $alreadyPlanned = [], array $skipLoans = [], ?Collection $loans = null): array
    {
        $month = CarbonImmutable::parse($month)->startOfMonth();
        $salary = $member->salaryForMonth($month);
        $loans ??= $member->loans()->get();

        $loanRows = $loans
            ->map(function (Loan $loan) use ($month, $alreadyPlanned, $skipLoans) {
                $balance = max(0, round($loan->balance() - ($alreadyPlanned[$loan->id] ?? 0), 2));
                $due = $loan->deduct_from->startOfMonth()->lte($month) ? min($loan->installment, $balance) : 0;

                return [
                    'id' => $loan->id,
                    'type' => $loan->type,
                    'amount' => $loan->amount,
                    'balance' => $balance,
                    'installment' => $loan->installment,
                    'starts' => $loan->deduct_from->format('Y-m'),
                    'deduction' => in_array($loan->id, $skipLoans, true) ? 0 : round($due, 2),
                    'skipped' => in_array($loan->id, $skipLoans, true) && $due > 0,
                    'note' => $loan->note,
                ];
            })
            ->filter(fn ($loan) => $loan['balance'] > 0)
            ->values();

        $unpaidDays = (float) $member->timeOffs()
            ->where('type', 'unpaid')
            ->whereDate('start_date', '>=', $month->toDateString())
            ->whereDate('start_date', '<=', $month->endOfMonth()->toDateString())
            ->sum('days');

        // Extra paid-leave days that were chosen to come off this month's salary.
        $overDays = (float) $member->timeOffs()
            ->where('over_action', 'deducted')
            ->whereDate('deduct_month', $month->toDateString())
            ->sum('deduct_days');

        $deductDays = $unpaidDays + $overDays;
        $unpaidDeduction = $deductDays > 0 ? round($salary / $month->daysInMonth * $deductDays) : 0;

        $bonuses = $member->bonuses()->whereNull('payslip_id')->whereDate('month', $month->toDateString())->get();
        $bonus = round((float) $bonuses->sum('amount'), 2);
        $loanDeduction = round($loanRows->where('type', 'loan')->sum('deduction'), 2);
        $advanceDeduction = round($loanRows->where('type', 'advance')->sum('deduction'), 2);

        return [
            'month' => $month->format('Y-m'),
            'salary' => $salary,
            'bonus' => $bonus,
            'bonuses' => $bonuses->map(fn ($b) => $b->toSummary())->values(),
            'loans' => $loanRows,
            'loan_deduction' => $loanDeduction,
            'advance_deduction' => $advanceDeduction,
            'unpaid_days' => $unpaidDays,
            'over_allowance_days' => $overDays,
            'unpaid_leave_deduction' => $unpaidDeduction,
            'other_deduction' => 0,
            'net_amount' => round($salary + $bonus - $loanDeduction - $advanceDeduction - $unpaidDeduction, 2),
            'increment_overdue' => $member->incrementOverdue($month->endOfMonth()),
            'increment_due_on' => $member->nextIncrementDueOn()?->toDateString(),
            'suggested_increment' => $member->suggestedIncrement(),
        ];
    }

    /**
     * Previews for several unpaid months paid together, oldest first. Each month's loan and advance
     * deductions take what earlier months in the same payment already took into account.
     *
     * @param  iterable<CarbonInterface|string>  $months
     * @param  list<int>  $skipLoans
     * @return list<array>
     */
    public function plan(Member $member, iterable $months, array $skipLoans = []): array
    {
        $months = $this->normalizeMonths($months);
        $paid = $member->payslips()->pluck('month')->map(fn ($m) => CarbonImmutable::parse($m)->format('Y-m'))->flip();
        $loans = $member->loans()->get();
        $planned = [];
        $rows = [];

        foreach ($months as $month) {
            if ($paid->has($month->format('Y-m'))) {
                continue;
            }

            $preview = $this->preview($member, $month, $planned, $skipLoans, $loans);
            foreach ($preview['loans'] as $loan) {
                $planned[$loan['id']] = ($planned[$loan['id']] ?? 0) + $loan['deduction'];
            }
            $rows[] = $preview;
        }

        return $rows;
    }

    /**
     * What is still owed for months up to $upTo: the pending months and their total after deductions.
     */
    public function owed(Member $member, CarbonInterface $upTo): array
    {
        $plan = $this->plan($member, $member->pendingMonths($upTo));

        return [
            'months' => array_map(fn ($p) => $p['month'], $plan),
            'amount' => round(array_sum(array_column($plan, 'net_amount')), 2),
            'plan' => $plan,
        ];
    }

    /**
     * Pay several months in one go (past months left pending, this month, months ahead), one payslip each.
     *
     * @param  iterable<CarbonInterface|string>  $months
     * @param  list<int>  $skipLoans  loans and advances not to deduct from these salaries
     * @return list<Payslip>
     */
    public function payMonths(Member $member, iterable $months, CarbonInterface $paidOn, ?string $note = null, array $skipLoans = []): array
    {
        $months = $this->normalizeMonths($months);

        if ($months === []) {
            throw ValidationException::withMessages(['months' => 'Choose at least one month to pay.']);
        }

        $joined = $member->joined_on->startOfMonth();
        foreach ($months as $month) {
            if ($month->lt($joined)) {
                throw ValidationException::withMessages(['months' => "{$member->name} hadn't joined yet in {$month->format('F Y')}."]);
            }
            if ($member->left_on && $month->gt($member->left_on->startOfMonth())) {
                throw ValidationException::withMessages(['months' => "{$member->name} had left by {$month->format('F Y')}."]);
            }
            if ($member->payslips()->whereDate('month', $month)->exists()) {
                throw ValidationException::withMessages(['months' => "{$member->name} is already paid for {$month->format('F Y')}."]);
            }
        }

        return DB::transaction(function () use ($member, $months, $paidOn, $note, $skipLoans) {
            $created = [];

            foreach ($this->plan($member, $months, $skipLoans) as $preview) {
                $deductions = collect($preview['loans'])->mapWithKeys(fn ($l) => [$l['id'] => $l['deduction']])->all();
                $created[] = $this->issue($member, self::month($preview['month']), [
                    'salary' => $preview['salary'],
                    'bonus' => $preview['bonus'],
                    'unpaid_leave_deduction' => $preview['unpaid_leave_deduction'],
                    'paid_on' => $paidOn,
                    'note' => $note,
                ], $deductions);
            }

            return $created;
        });
    }

    /**
     * Issue a salary for one month, recording loan and advance deductions as repayments.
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
            $totals = ['loan' => 0, 'advance' => 0];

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
                    throw ValidationException::withMessages(['loans' => 'A deduction is more than what is left on the '.$loan->type.'.']);
                }
                $totals[$loan->type === 'advance' ? 'advance' : 'loan'] += $amount;
            }

            $paidOn = CarbonImmutable::parse($data['paid_on'] ?? today());
            $salary = round((float) $data['salary'], 2);
            $bonus = round((float) ($data['bonus'] ?? 0), 2);
            $unpaid = round((float) ($data['unpaid_leave_deduction'] ?? 0), 2);
            $other = round((float) ($data['other_deduction'] ?? 0), 2);
            $loanTotal = round($totals['loan'], 2);
            $advanceTotal = round($totals['advance'], 2);

            $payslip = $member->payslips()->create([
                'month' => $month,
                'salary' => $salary,
                'bonus' => $bonus,
                'loan_deduction' => $loanTotal,
                'advance_deduction' => $advanceTotal,
                'unpaid_leave_deduction' => $unpaid,
                'other_deduction' => $other,
                'net_amount' => round($salary + $bonus - $loanTotal - $advanceTotal - $unpaid - $other, 2),
                'paid_on' => $paidOn,
                'paid_in_advance' => $paidOn->startOfMonth()->lt($month),
                'note' => $data['note'] ?? null,
            ]);

            // Bonuses set aside for this month are paid with it.
            $member->bonuses()->whereNull('payslip_id')->whereDate('month', $month->toDateString())->update(['payslip_id' => $payslip->id]);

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
     * @param  iterable<CarbonInterface|string>  $months
     * @return list<CarbonImmutable>
     */
    private function normalizeMonths(iterable $months): array
    {
        return collect($months)
            ->map(fn ($m) => $m instanceof CarbonInterface ? CarbonImmutable::parse($m)->startOfMonth() : self::month((string) $m))
            ->unique(fn (CarbonImmutable $m) => $m->format('Y-m'))
            ->sortBy(fn (CarbonImmutable $m) => $m->format('Y-m'))
            ->values()
            ->all();
    }
}
