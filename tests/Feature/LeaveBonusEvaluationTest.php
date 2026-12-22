<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\TimeOff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveBonusEvaluationTest extends TestCase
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
        return Member::factory()->create([
            'joined_on' => '2026-01-01', 'pay_from' => '2026-11-01', 'salary' => 93000, 'annual_leave_days' => 10, ...$attributes,
        ]);
    }

    private function leave(Member $member, string $start, float $days, string $type = 'paid'): TimeOff
    {
        return TimeOff::create(['member_id' => $member->id, 'start_date' => $start, 'end_date' => $start, 'days' => $days, 'type' => $type]);
    }

    public function test_leave_past_the_allowance_is_flagged(): void
    {
        $member = $this->member();
        $first = $this->leave($member, '2026-03-02', 8);
        $second = $this->leave($member, '2026-07-06', 4);
        $this->leave($member, '2026-08-03', 2, 'unpaid');

        $summary = $member->leaveSummary(2026);
        $this->assertSame(12.0, $summary['paid_taken']);
        $this->assertSame(2.0, $summary['over']);
        $this->assertSame([$second->id => 2.0], $summary['over_by_time_off']);
        $this->assertSame(1, $summary['needs_decision']);
        $this->assertArrayNotHasKey($first->id, $summary['over_by_time_off']);

        $this->get('/time-off?year=2026')->assertInertia(fn ($page) => $page
            ->where('balances.0.over', 2)
            ->where('balances.0.needs_decision', 1)
        );
        $this->get('/payroll?month=2026-12')->assertInertia(fn ($page) => $page->where('rows.0.leave_needs_decision', true));
    }

    public function test_a_warning_is_only_recorded(): void
    {
        $member = $this->member();
        $timeOff = $this->leave($member, '2026-12-01', 12);

        $this->post("/time-off/{$timeOff->id}/decision", ['action' => 'warned', 'note' => 'Talked on call'])->assertRedirect();

        $timeOff->refresh();
        $this->assertSame('warned', $timeOff->over_action);
        $this->assertSame('2026-12-15', $timeOff->action_on->toDateString());
        $this->assertSame(0, $member->leaveSummary(2026)['needs_decision']);
        // A warning changes nothing on the salary.
        $this->get("/payroll/members/{$member->id}?month=2026-12")->assertInertia(fn ($page) => $page->where('preview.unpaid_leave_deduction', 0));
    }

    public function test_extra_days_can_come_off_a_months_salary(): void
    {
        $member = $this->member();
        $timeOff = $this->leave($member, '2026-12-01', 12);

        $this->post("/time-off/{$timeOff->id}/decision", ['action' => 'deducted', 'days' => 2, 'month' => '2026-12'])->assertRedirect();

        // 93,000 over 31 days is 3,000 a day.
        $this->get("/payroll/members/{$member->id}?month=2026-12")->assertInertia(fn ($page) => $page
            ->where('preview.over_allowance_days', 2)
            ->where('preview.unpaid_leave_deduction', 6000)
            ->where('preview.net_amount', 87000)
        );

        $this->post("/payroll/members/{$member->id}/pay", ['months' => ['2026-12'], 'paid_on' => '2026-12-28']);
        $this->assertSame(6000.0, $member->payslips()->first()->unpaid_leave_deduction);

        // Once that salary is paid, the decision stays.
        $this->delete("/time-off/{$timeOff->id}/decision")->assertSessionHasErrors('action');
    }

    public function test_a_deduction_cannot_go_on_a_month_already_paid(): void
    {
        $member = $this->member();
        $timeOff = $this->leave($member, '2026-11-02', 12);
        $this->post("/payroll/members/{$member->id}/pay", ['months' => ['2026-11'], 'paid_on' => '2026-11-30']);

        $this->post("/time-off/{$timeOff->id}/decision", ['action' => 'deducted', 'days' => 2, 'month' => '2026-11'])
            ->assertSessionHasErrors('month');
        $this->post("/time-off/{$timeOff->id}/decision", ['action' => 'deducted', 'days' => 2, 'month' => '2026-12'])
            ->assertSessionHasNoErrors();
    }

    public function test_leave_within_the_allowance_needs_no_decision(): void
    {
        $member = $this->member();
        $timeOff = $this->leave($member, '2026-05-04', 3);

        $this->post("/time-off/{$timeOff->id}/decision", ['action' => 'warned'])->assertSessionHasErrors('action');
    }

    public function test_a_bonus_is_paid_with_its_month(): void
    {
        $member = $this->member(['salary' => 100000]);

        $this->post("/members/{$member->id}/bonuses", ['month' => '2026-12', 'amount' => 15000, 'reason' => 'Year end'])->assertRedirect();

        $this->get('/payroll?month=2026-12')->assertInertia(fn ($page) => $page->where('rows.0.this_month.bonus', 15000));

        $this->post("/payroll/members/{$member->id}/pay", ['months' => ['2026-11', '2026-12'], 'paid_on' => '2026-12-28'])->assertRedirect();

        $december = $member->payslips()->whereDate('month', '2026-12-01')->first();
        $this->assertSame(15000.0, $december->bonus);
        $this->assertSame(115000.0, $december->net_amount);
        $this->assertSame(0.0, $member->payslips()->whereDate('month', '2026-11-01')->first()->bonus);
        $this->assertNotNull($member->bonuses()->first()->payslip_id);

        // A paid bonus can't be removed, and a new one can't go on a paid month.
        $this->delete('/bonuses/'.$member->bonuses()->first()->id)->assertSessionHasErrors('bonus');
        $this->post("/members/{$member->id}/bonuses", ['month' => '2026-12', 'amount' => 5000])->assertSessionHasErrors('month');

        // Removing the salary puts the bonus back as pending.
        $this->delete("/payslips/{$december->id}");
        $this->assertNull($member->bonuses()->first()->payslip_id);
    }

    public function test_the_single_month_form_also_pays_the_bonus(): void
    {
        $member = $this->member(['salary' => 100000]);
        $this->post("/members/{$member->id}/bonuses", ['month' => '2026-12', 'amount' => 5000]);

        $this->get("/payroll/members/{$member->id}?month=2026-12")->assertInertia(fn ($page) => $page->where('preview.bonus', 5000));

        $this->post("/payroll/members/{$member->id}", ['month' => '2026-12', 'salary' => 100000, 'bonus' => 8000, 'paid_on' => '2026-12-28']);

        $this->assertSame(8000.0, $member->payslips()->first()->bonus);
        $this->assertNotNull($member->bonuses()->first()->payslip_id);
    }

    public function test_the_evaluations_page_lists_who_is_due(): void
    {
        $due = $this->member(['name' => 'Due', 'joined_on' => '2026-05-01', 'increment_every_months' => 6, 'increment_type' => 'fixed', 'increment_value' => 5000]);
        $this->member(['name' => 'Later', 'joined_on' => '2026-10-01', 'increment_every_months' => 6, 'increment_type' => 'fixed', 'increment_value' => 5000]);
        $this->member(['name' => 'No term', 'increment_every_months' => null, 'increment_value' => null]);

        $this->get('/evaluations')->assertInertia(fn ($page) => $page
            ->component('evaluations/index')
            ->has('due', 1)
            ->where('due.0.id', $due->id)
            ->where('due.0.suggested_increment', 5000)
            ->where('due.0.increment_overdue', true)
            ->has('later', 1)
            ->where('later.0.increment_due_on', '2027-04-01')
            ->where('withoutTerm.0.name', 'No term')
        );
    }

    public function test_an_increment_can_be_changed_from_the_term_amount(): void
    {
        $member = $this->member(['salary' => 100000, 'joined_on' => '2026-05-01', 'increment_every_months' => 6, 'increment_type' => 'fixed', 'increment_value' => 5000]);

        $this->post("/members/{$member->id}/increments", ['amount' => 8000, 'effective_on' => '2026-12-01'])->assertRedirect();

        $member->refresh();
        $this->assertSame(108000.0, $member->salary);
        $this->assertSame('2027-06-01', $member->nextIncrementDueOn()->toDateString());
    }

    public function test_an_evaluation_can_end_with_no_increment(): void
    {
        $member = $this->member(['salary' => 100000, 'joined_on' => '2026-05-01', 'increment_every_months' => 6, 'increment_type' => 'fixed', 'increment_value' => 5000]);

        $this->post("/members/{$member->id}/evaluations/skip", ['effective_on' => '2026-12-10'])->assertRedirect();

        $member->refresh();
        $this->assertSame(100000.0, $member->salary);
        $this->assertFalse($member->incrementOverdue());
        $this->assertSame('2027-06-10', $member->nextIncrementDueOn()->toDateString());
        $this->assertSame('Evaluated, no increment this time', $member->increments()->first()->note);
        $this->assertSame(100000.0, $member->salaryForMonth(now()));
    }

    public function test_new_members_default_to_a_six_month_term(): void
    {
        $this->get('/members/create')->assertOk();

        $this->post('/members', [
            'name' => 'New', 'joined_on' => '2026-12-01', 'salary' => 80000,
            'increment_every_months' => 6, 'increment_type' => 'fixed', 'increment_value' => 5000,
        ])->assertRedirect();

        $this->assertSame('5,000 fixed every 6 months', Member::where('name', 'New')->first()->incrementPolicyLabel());
    }
}
