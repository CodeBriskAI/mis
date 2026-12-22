<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\Member;
use App\Models\TimeOff;
use App\Services\Payroll;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Sample team data for trying the app out: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(Payroll $payroll): void
    {
        $thisMonth = CarbonImmutable::today()->startOfMonth();

        $sara = Member::create([
            'name' => 'Sara Ahmed', 'designation' => 'Senior Developer', 'joined_on' => $thisMonth->subMonths(14),
            'salary' => 180000, 'increment_every_months' => 12, 'increment_type' => 'percent', 'increment_value' => 10, 'annual_leave_days' => 14,
        ]);
        $bilal = Member::create([
            'name' => 'Bilal Hussain', 'designation' => 'Designer', 'joined_on' => $thisMonth->subMonths(8),
            'salary' => 120000, 'increment_every_months' => 6, 'increment_type' => 'fixed', 'increment_value' => 10000, 'annual_leave_days' => 14,
        ]);
        $hina = Member::create([
            'name' => 'Hina Malik', 'designation' => 'QA Engineer', 'joined_on' => $thisMonth->subMonths(3),
            'salary' => 90000, 'increment_every_months' => 12, 'increment_type' => 'percent', 'increment_value' => 8, 'annual_leave_days' => 12,
        ]);

        $omar = Member::create([
            'name' => 'Omar Farooq', 'designation' => 'Developer', 'joined_on' => $thisMonth->subMonths(10), 'pay_from' => $thisMonth->subMonths(4),
            'salary' => 100000, 'increment_every_months' => 12, 'increment_type' => 'percent', 'increment_value' => 10, 'annual_leave_days' => 14,
        ]);

        foreach ([$sara, $bilal, $hina] as $member) {
            $member->update(['pay_from' => $thisMonth->subMonth()]);
            $payroll->issue($member, $thisMonth->subMonth(), ['salary' => $member->salary, 'paid_on' => $thisMonth->subDay()]);
        }

        // Omar is paid every few months: the oldest month is paid, the rest are still pending.
        $payroll->payMonths($omar, [$thisMonth->subMonths(4)], $thisMonth->subMonths(3)->addDays(5));

        Loan::create([
            'member_id' => $bilal->id, 'type' => 'loan', 'amount' => 30000, 'given_on' => $thisMonth->subMonth(),
            'installment' => 3000, 'deduct_from' => $thisMonth,
        ]);

        Loan::create([
            'member_id' => $sara->id, 'type' => 'advance', 'amount' => 90000, 'given_on' => $thisMonth->subDays(10),
            'installment' => 45000, 'deduct_from' => $thisMonth, 'note' => 'Half a month ahead, recovered over two salaries',
        ]);

        $payroll->payMonths($hina, [$thisMonth, $thisMonth->addMonth()], $thisMonth->subDays(3), 'Paid ahead for two months');

        // Bilal has gone two days past his paid leave for the year.
        TimeOff::create(['member_id' => $bilal->id, 'start_date' => $thisMonth->subMonths(5), 'end_date' => $thisMonth->subMonths(5)->addDays(11), 'days' => 12, 'type' => 'paid', 'reason' => 'Family wedding']);
        TimeOff::create(['member_id' => $bilal->id, 'start_date' => $thisMonth->addDays(4), 'end_date' => $thisMonth->addDays(7), 'days' => 4, 'type' => 'paid', 'reason' => 'Sick']);

        $omar->bonuses()->create(['month' => $thisMonth, 'amount' => 20000, 'reason' => 'Project delivered']);

        TimeOff::create(['member_id' => $sara->id, 'start_date' => $thisMonth->addDays(2), 'end_date' => $thisMonth->addDays(2), 'days' => 1, 'type' => 'unpaid', 'reason' => 'Personal']);
    }
}
