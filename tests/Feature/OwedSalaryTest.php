<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use App\Services\Payroll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwedSalaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->actingAs(User::factory()->create());
    }

    private function member(array $attributes = []): Member
    {
        return Member::factory()->create(['joined_on' => '2026-01-01', 'pay_from' => '2026-09-01', 'salary' => 100000, ...$attributes]);
    }

    private function pay(Member $member, array $months, array $extra = [])
    {
        return $this->post("/payroll/members/{$member->id}/pay", ['months' => $months, 'paid_on' => '2026-12-20', ...$extra]);
    }

    public function test_unpaid_months_stay_pending_and_carry_forward(): void
    {
        $member = $this->member();
        $this->pay($member, ['2026-09'])->assertRedirect();

        $this->get('/payroll?month=2026-12')->assertInertia(fn ($page) => $page
            ->has('rows', 1)
            ->where('rows.0.status', 'due')
            ->where('rows.0.this_month.net_amount', 100000)
            ->where('rows.0.earlier.months', ['2026-10', '2026-11'])
            ->where('rows.0.earlier.amount', 200000)
            ->where('rows.0.total_owed', 300000)
            ->where('totals.this_month', 100000)
            ->where('totals.earlier', 200000)
            ->where('totals.to_pay', 300000)
            ->where('totals.to_pay_count', 1)
        );
    }

    public function test_months_before_salary_is_tracked_are_not_owed(): void
    {
        // Joined long ago and added now: only this month on is owed.
        $member = Member::factory()->create(['joined_on' => '2024-03-10', 'salary' => 100000]);

        $this->assertSame('2026-12-01', $member->pay_from->toDateString());
        $this->get('/payroll?month=2026-11')->assertInertia(fn ($page) => $page->has('rows', 0));
        $this->get('/payroll?month=2026-12')->assertInertia(fn ($page) => $page->where('rows.0.earlier.months', []));
    }

    public function test_several_months_can_be_paid_together_including_months_ahead(): void
    {
        $member = $this->member();

        $this->pay($member, ['2026-09', '2026-10', '2026-11', '2026-12', '2027-01'])
            ->assertRedirect()
            ->assertSessionHas('success', "Paid {$member->name} Rs 500,000 for Sep 2026 to Jan 2027.");

        $this->assertSame(5, $member->payslips()->count());
        $this->assertFalse($member->payslips()->whereDate('month', '2026-12-01')->first()->paid_in_advance);
        $this->assertTrue($member->payslips()->whereDate('month', '2027-01-01')->first()->paid_in_advance);

        $this->get('/payroll?month=2027-01')->assertInertia(fn ($page) => $page
            ->where('rows.0.status', 'advance')
            ->where('totals.to_pay_count', 0)
            ->where('totals.settled_count', 1)
        );
        $this->get('/payroll?month=2027-02')->assertInertia(fn ($page) => $page
            ->where('rows.0.status', 'due')
            ->where('rows.0.earlier.months', [])
        );
    }

    public function test_a_month_is_never_paid_twice(): void
    {
        $member = $this->member();
        $this->pay($member, ['2026-12']);

        $this->pay($member, ['2026-11', '2026-12'])->assertSessionHasErrors('months');

        // Nothing from the refused payment was saved.
        $this->assertSame(1, $member->payslips()->count());
    }

    public function test_months_after_leaving_cannot_be_paid_but_earlier_ones_stay_owed(): void
    {
        $member = $this->member(['left_on' => '2026-10-20']);
        $this->pay($member, ['2026-09']);

        $this->pay($member, ['2026-11'])->assertSessionHasErrors('months');

        $this->get('/payroll?month=2026-12')->assertInertia(fn ($page) => $page
            ->where('rows.0.status', 'not_owed')
            ->where('rows.0.earlier.months', ['2026-10'])
            ->where('rows.0.total_owed', 100000)
        );
    }

    public function test_loan_installments_come_out_of_each_month_paid(): void
    {
        $member = $this->member();
        $loan = Loan::create([
            'member_id' => $member->id, 'type' => 'loan', 'amount' => 10000, 'given_on' => '2026-09-05',
            'installment' => 3000, 'deduct_from' => '2026-09-01',
        ]);

        $this->pay($member, ['2026-09', '2026-10', '2026-11', '2026-12'])->assertRedirect();

        $this->assertSame([3000.0, 3000.0, 3000.0, 1000.0], $member->payslips()->reorder('month')->pluck('loan_deduction')->all());
        $this->assertSame(0.0, $loan->balance());
        $this->assertSame(390000.0, (float) $member->payslips()->sum('net_amount'));
    }

    public function test_a_salary_advance_is_recovered_separately_from_a_loan(): void
    {
        $member = $this->member();
        Loan::create([
            'member_id' => $member->id, 'type' => 'loan', 'amount' => 30000, 'given_on' => '2026-11-01',
            'installment' => 3000, 'deduct_from' => '2026-12-01',
        ]);
        // Half a month's salary given early, taken back from January's salary.
        $advance = Loan::create([
            'member_id' => $member->id, 'type' => 'advance', 'amount' => 50000, 'given_on' => '2026-12-10',
            'installment' => 50000, 'deduct_from' => '2027-01-01',
        ]);

        $this->get("/payroll/members/{$member->id}?month=2027-01&months[]=2026-12&months[]=2027-01")->assertInertia(fn ($page) => $page
            ->where('plan.months.0.loan_deduction', 3000)
            ->where('plan.months.0.advance_deduction', 0)
            ->where('plan.months.1.loan_deduction', 3000)
            ->where('plan.months.1.advance_deduction', 50000)
            ->where('plan.total', 97000 + 47000)
        );

        $this->pay($member, ['2026-12', '2027-01'])->assertRedirect();

        $january = $member->payslips()->whereDate('month', '2027-01-01')->first();
        $this->assertSame(3000.0, $january->loan_deduction);
        $this->assertSame(50000.0, $january->advance_deduction);
        $this->assertSame(47000.0, $january->net_amount);
        $this->assertSame(0.0, $advance->balance());
    }

    public function test_a_deduction_can_be_left_out_of_a_payment(): void
    {
        $member = $this->member();
        $loan = Loan::create([
            'member_id' => $member->id, 'type' => 'loan', 'amount' => 30000, 'given_on' => '2026-11-01',
            'installment' => 3000, 'deduct_from' => '2026-09-01',
        ]);

        $this->pay($member, ['2026-09', '2026-10'], ['skip_loans' => [$loan->id]])->assertRedirect();

        $this->assertSame(0.0, (float) $member->payslips()->sum('loan_deduction'));
        $this->assertSame(30000.0, $loan->balance());
    }

    public function test_the_pay_page_offers_pending_months_and_months_ahead(): void
    {
        $member = $this->member();
        $this->pay($member, ['2026-10']);

        $this->get("/payroll/members/{$member->id}?month=2026-12")->assertInertia(fn ($page) => $page
            ->component('payroll/issue')
            ->where('selected', ['2026-09', '2026-11', '2026-12'])
            ->where('plan.total', 300000)
            ->where('choices.0', ['month' => '2026-09', 'kind' => 'past', 'owed' => true])
            ->where('choices.2', ['month' => '2026-12', 'kind' => 'current', 'owed' => true])
            ->where('choices.3', ['month' => '2027-01', 'kind' => 'ahead', 'owed' => true])
            ->has('choices', 9)
        );
    }

    public function test_salary_owed_from_can_be_moved_on_the_member(): void
    {
        $member = $this->member();

        $this->put("/members/{$member->id}", [
            ...$member->only(['name', 'salary', 'increment_type', 'annual_leave_days']),
            'joined_on' => '2026-01-01',
            'pay_from' => '2026-06',
        ])->assertRedirect();

        $this->assertSame(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'],
            array_map(fn ($m) => $m->format('Y-m'), $member->fresh()->pendingMonths(now())));
    }

    public function test_dashboard_counts_everything_still_owed(): void
    {
        $this->member();

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('stats.to_pay_amount', 400000)
            ->where('stats.to_pay_months', 4)
            ->where('stats.to_pay_count', 1)
        );
    }

    public function test_plan_does_not_double_count_an_already_paid_month(): void
    {
        $member = $this->member();
        $this->pay($member, ['2026-11']);

        $plan = app(Payroll::class)->plan($member, ['2026-10', '2026-11', '2026-12']);

        $this->assertSame(['2026-10', '2026-12'], array_column($plan, 'month'));
    }
}
