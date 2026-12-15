<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncrementsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_increment_becomes_overdue_after_the_policy_period(): void
    {
        $member = Member::factory()->create(['joined_on' => '2025-06-01', 'salary' => 100000, 'increment_every_months' => 12, 'increment_value' => 10]);

        $this->assertSame('2026-06-01', $member->nextIncrementDueOn()->toDateString());
        $this->assertFalse($member->incrementOverdue(CarbonImmutable::parse('2026-05-31')));
        $this->assertTrue($member->incrementOverdue(CarbonImmutable::parse('2026-06-01')));
        $this->assertSame(10000.0, $member->suggestedIncrement());
    }

    public function test_fixed_increment_policy_suggests_the_fixed_amount(): void
    {
        $member = Member::factory()->create(['increment_type' => 'fixed', 'increment_value' => 5000]);

        $this->assertSame(5000.0, $member->suggestedIncrement());
    }

    public function test_an_adjusted_increment_can_be_applied_and_resets_the_due_date(): void
    {
        $this->actingAs(User::factory()->create());
        $member = Member::factory()->create(['joined_on' => '2025-06-01', 'salary' => 100000]);

        $this->post("/members/{$member->id}/increments", ['amount' => 7500, 'effective_on' => '2026-06-01'])->assertRedirect();

        $member->refresh();
        $this->assertSame(107500.0, $member->salary);
        $this->assertSame('2027-06-01', $member->nextIncrementDueOn()->toDateString());
        $this->assertFalse($member->incrementOverdue(CarbonImmutable::parse('2026-12-31')));

        $increment = $member->increments()->first();
        $this->assertSame(100000.0, $increment->previous_salary);
        $this->assertSame(107500.0, $increment->new_salary);
    }

    public function test_salary_for_a_month_follows_increment_history(): void
    {
        $this->actingAs(User::factory()->create());
        $member = Member::factory()->create(['joined_on' => '2025-01-01', 'salary' => 100000]);

        $this->post("/members/{$member->id}/increments", ['amount' => 10000, 'effective_on' => '2026-01-01']);
        $this->post("/members/{$member->id}/increments", ['amount' => 5000, 'effective_on' => '2026-07-01']);
        $member->refresh();

        $this->assertSame(100000.0, $member->salaryForMonth(CarbonImmutable::parse('2025-12-01')));
        $this->assertSame(110000.0, $member->salaryForMonth(CarbonImmutable::parse('2026-03-01')));
        $this->assertSame(115000.0, $member->salaryForMonth(CarbonImmutable::parse('2026-07-01')));
    }

    public function test_the_latest_increment_can_be_undone(): void
    {
        $this->actingAs(User::factory()->create());
        $member = Member::factory()->create(['salary' => 100000]);
        $this->post("/members/{$member->id}/increments", ['amount' => 10000, 'effective_on' => now()->toDateString()]);

        $this->delete('/increments/'.$member->increments()->first()->id)->assertRedirect();

        $this->assertSame(100000.0, $member->fresh()->salary);
        $this->assertSame(0, $member->increments()->count());
    }

    public function test_salary_cannot_be_edited_directly_once_increments_exist(): void
    {
        $this->actingAs(User::factory()->create());
        $member = Member::factory()->create(['salary' => 100000]);
        $this->post("/members/{$member->id}/increments", ['amount' => 10000, 'effective_on' => now()->toDateString()]);

        $this->put("/members/{$member->id}", [
            'name' => $member->name,
            'joined_on' => $member->joined_on->toDateString(),
            'salary' => 1,
            'increment_type' => 'percent',
        ]);

        $this->assertSame(110000.0, $member->fresh()->salary);
    }
}
