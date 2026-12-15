<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Member;
use App\Models\TimeOff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function loan(Member $member, array $attributes = []): Loan
    {
        return Loan::create([
            'member_id' => $member->id,
            'type' => 'loan',
            'amount' => 10000,
            'given_on' => '2026-10-15',
            'installment' => 3000,
            'deduct_from' => '2026-11-01',
            ...$attributes,
        ]);
    }

    public function test_the_month_page_lists_who_to_pay(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01', 'salary' => 100000]);
        Member::factory()->create(['joined_on' => '2027-02-01']); // not joined yet
        Member::factory()->create(['joined_on' => '2025-01-01', 'left_on' => '2026-10-31']); // left

        $this->get('/payroll?month=2026-12')->assertInertia(fn ($page) => $page
            ->component('payroll/index')
            ->has('rows', 1)
            ->where('rows.0.member.id', $member->id)
            ->where('rows.0.status', 'due')
            ->where('totals.to_pay', 100000)
        );
    }

    public function test_salary_issue_deducts_the_loan_installment(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01', 'salary' => 100000]);
        $loan = $this->loan($member);

        $this->get("/payroll/members/{$member->id}?month=2026-11")->assertInertia(fn ($page) => $page
            ->where('preview.loans.0.deduction', 3000)
            ->where('preview.net_amount', 97000)
        );

        $this->post("/payroll/members/{$member->id}", [
            'month' => '2026-11',
            'salary' => 100000,
            'loans' => [$loan->id => 3000],
            'paid_on' => '2026-11-30',
        ])->assertRedirect('/payroll?month=2026-11');

        $payslip = $member->payslips()->first();
        $this->assertSame(97000.0, $payslip->net_amount);
        $this->assertSame(3000.0, $payslip->loan_deduction);
        $this->assertSame(7000.0, $loan->balance());

        $this->get('/payroll?month=2026-11')->assertInertia(fn ($page) => $page->where('rows.0.status', 'paid'));
    }

    public function test_the_last_installment_only_takes_what_is_left(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01']);
        $loan = $this->loan($member);
        $loan->repayments()->create(['amount' => 9000, 'paid_on' => '2026-11-01']);

        $this->assertSame(1000.0, $loan->deductionFor(now()->setDate(2026, 12, 1)));
    }

    public function test_installments_do_not_start_before_the_chosen_month(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01']);
        $loan = $this->loan($member, ['deduct_from' => '2027-01-01']);

        $this->assertSame(0.0, $loan->deductionFor(now()->setDate(2026, 12, 1)));
    }

    public function test_a_month_cannot_be_paid_twice(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01']);
        $payload = ['month' => '2026-12', 'salary' => 100000, 'paid_on' => '2026-12-30'];

        $this->post("/payroll/members/{$member->id}", $payload)->assertRedirect();
        $this->post("/payroll/members/{$member->id}", $payload)->assertSessionHasErrors('month');

        $this->assertSame(1, $member->payslips()->count());
    }

    public function test_deductions_cannot_exceed_the_loan_balance(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01']);
        $loan = $this->loan($member);

        $this->post("/payroll/members/{$member->id}", [
            'month' => '2026-12', 'salary' => 100000, 'paid_on' => '2026-12-30', 'loans' => [$loan->id => 20000],
        ])->assertSessionHasErrors('loans');

        $this->assertSame(0, $member->payslips()->count());
    }

    public function test_salary_paid_in_advance_shows_as_paid_in_later_months(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01', 'salary' => 100000]);

        $this->post("/payroll/members/{$member->id}/advance", ['from' => '2027-01', 'months' => 3, 'paid_on' => '2026-12-20'])
            ->assertRedirect();

        $this->assertSame(3, $member->payslips()->count());

        $this->get('/payroll?month=2027-02')->assertInertia(fn ($page) => $page
            ->where('rows.0.status', 'advance')
            ->where('rows.0.paid_ahead_until', '2027-03')
            ->where('totals.to_pay_count', 0)
        );
        $this->get('/payroll?month=2027-04')->assertInertia(fn ($page) => $page->where('rows.0.status', 'due'));

        // Paying ahead again skips months already paid.
        $this->post("/payroll/members/{$member->id}/advance", ['from' => '2027-03', 'months' => 2, 'paid_on' => '2026-12-20']);
        $this->assertSame(4, $member->payslips()->count());
    }

    public function test_removing_a_salary_puts_the_loan_deduction_back(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01']);
        $loan = $this->loan($member);
        $this->post("/payroll/members/{$member->id}", [
            'month' => '2026-11', 'salary' => 100000, 'paid_on' => '2026-11-30', 'loans' => [$loan->id => 3000],
        ]);

        $this->delete('/payslips/'.$member->payslips()->first()->id)->assertRedirect();

        $this->assertSame(10000.0, $loan->balance());
        $this->assertSame(0, $member->payslips()->count());
    }

    public function test_unpaid_leave_is_suggested_as_a_deduction(): void
    {
        $member = Member::factory()->create(['joined_on' => '2026-01-01', 'salary' => 93000]);
        TimeOff::create(['member_id' => $member->id, 'start_date' => '2026-12-31', 'end_date' => '2026-12-31', 'days' => 1, 'type' => 'unpaid']);
        TimeOff::create(['member_id' => $member->id, 'start_date' => '2026-12-10', 'end_date' => '2026-12-11', 'days' => 2, 'type' => 'paid']);

        $this->get("/payroll/members/{$member->id}?month=2026-12")->assertInertia(fn ($page) => $page
            ->where('preview.unpaid_days', 1)
            ->where('preview.unpaid_leave_deduction', 3000)
        );
    }

    public function test_issue_page_tags_an_overdue_increment(): void
    {
        $member = Member::factory()->create(['joined_on' => '2025-06-01', 'increment_every_months' => 12]);

        $this->get("/payroll/members/{$member->id}?month=2026-12")->assertInertia(fn ($page) => $page->where('preview.increment_overdue', true));
        $this->get("/payroll/members/{$member->id}?month=2026-03")->assertInertia(fn ($page) => $page->where('preview.increment_overdue', false));
    }

    public function test_a_cash_repayment_reduces_the_balance(): void
    {
        $member = Member::factory()->create();
        $loan = $this->loan($member);

        $this->post("/loans/{$loan->id}/repayments", ['amount' => 4000, 'paid_on' => '2026-12-01'])->assertRedirect();
        $this->post("/loans/{$loan->id}/repayments", ['amount' => 7000, 'paid_on' => '2026-12-02'])->assertSessionHasErrors('amount');

        $this->assertSame(6000.0, $loan->balance());
    }

    public function test_a_loan_can_be_recorded(): void
    {
        $member = Member::factory()->create();

        $this->post('/loans', [
            'member_id' => $member->id, 'type' => 'advance', 'amount' => 30000, 'given_on' => '2026-12-01',
            'installment' => 3000, 'deduct_from' => '2027-01',
        ])->assertRedirect();

        $loan = $member->loans()->first();
        $this->assertSame('advance', $loan->type);
        $this->assertSame('2027-01-01', $loan->deduct_from->toDateString());
        $this->assertSame(10, $loan->toSummary()['installments_left']);
    }
}
