<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // The first month whose salary is owed. Months from here on with no payslip count as pending.
            $table->date('pay_from')->nullable()->after('left_on');
        });

        Schema::table('payslips', function (Blueprint $table) {
            // Salary advances recovered from this salary; loan_deduction now holds loan installments only.
            $table->decimal('advance_deduction', 12, 2)->default(0)->after('loan_deduction');
        });

        $this->splitAdvanceDeductions();
        $this->fillPayFrom();
    }

    public function down(): void
    {
        DB::table('payslips')->update(['loan_deduction' => DB::raw('loan_deduction + advance_deduction')]);

        Schema::table('payslips', fn (Blueprint $table) => $table->dropColumn('advance_deduction'));
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn('pay_from'));
    }

    private function splitAdvanceDeductions(): void
    {
        $advances = DB::table('loan_repayments')
            ->join('loans', 'loans.id', '=', 'loan_repayments.loan_id')
            ->where('loans.type', 'advance')
            ->whereNotNull('loan_repayments.payslip_id')
            ->groupBy('loan_repayments.payslip_id')
            ->select('loan_repayments.payslip_id', DB::raw('SUM(loan_repayments.amount) as total'))
            ->get();

        foreach ($advances as $row) {
            $payslip = DB::table('payslips')->find($row->payslip_id);
            DB::table('payslips')->where('id', $row->payslip_id)->update([
                'advance_deduction' => round((float) $row->total, 2),
                'loan_deduction' => max(0, round((float) $payslip->loan_deduction - (float) $row->total, 2)),
            ]);
        }
    }

    /**
     * Pick a sensible starting month for members that already exist, so years of old months don't show as unpaid.
     */
    private function fillPayFrom(): void
    {
        $thisMonth = CarbonImmutable::today()->startOfMonth();
        $hasLegacyId = Schema::hasColumn('members', 'legacy_teammate_id');

        foreach (DB::table('members')->get() as $member) {
            $joined = CarbonImmutable::parse($member->joined_on)->startOfMonth();
            $months = DB::table('payslips')->where('member_id', $member->id)->pluck('month')
                ->map(fn ($m) => CarbonImmutable::parse($m)->startOfMonth())->sort()->values();

            if ($months->isEmpty()) {
                $from = $joined->max($thisMonth);
            } elseif ($hasLegacyId && $member->legacy_teammate_id !== null) {
                // Imported from the old app: start after the last salary it recorded.
                $from = $months->last()->addMonthNoOverflow()->min($thisMonth)->max($joined);
            } else {
                // Added in this app: everything from the first salary paid here on is tracked.
                $from = $months->first()->max($joined);
            }

            DB::table('members')->where('id', $member->id)->update(['pay_from' => $from->toDateString()]);
        }
    }
};
