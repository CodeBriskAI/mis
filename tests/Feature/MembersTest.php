<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_see_members(): void
    {
        $this->get('/members')->assertRedirect('/login');
    }

    public function test_pages_render(): void
    {
        $this->actingAs(User::factory()->create());
        $member = Member::factory()->create();

        $this->get('/members')->assertOk();
        $this->get('/members/create')->assertOk();
        $this->get("/members/{$member->id}")->assertOk();
        $this->get("/members/{$member->id}/edit")->assertOk();
        $this->get('/dashboard')->assertOk();
        $this->get('/loans')->assertOk();
        $this->get('/time-off')->assertOk();
        $this->get('/payroll')->assertOk();
        $this->get("/payroll/members/{$member->id}")->assertOk();
    }

    public function test_a_member_can_be_added_and_updated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/members', [
            'name' => 'Ali Khan',
            'joined_on' => '2026-01-01',
            'salary' => 80000,
            'increment_every_months' => 12,
            'increment_type' => 'percent',
            'increment_value' => 10,
            'annual_leave_days' => 14,
        ])->assertRedirect();

        $member = Member::where('name', 'Ali Khan')->firstOrFail();
        $this->assertSame(80000.0, $member->salary);
        $this->assertSame('2027-01-01', $member->nextIncrementDueOn()->toDateString());

        $this->put("/members/{$member->id}", [
            'name' => 'Ali Khan',
            'joined_on' => '2026-01-01',
            'salary' => 85000,
            'increment_type' => 'fixed',
            'increment_value' => null,
        ])->assertRedirect();

        $member->refresh();
        $this->assertSame(85000.0, $member->salary);
        $this->assertNull($member->nextIncrementDueOn());
    }

    public function test_former_members_are_hidden_by_default(): void
    {
        $this->actingAs(User::factory()->create());
        Member::factory()->create(['name' => 'Current Person']);
        Member::factory()->create(['name' => 'Gone Person', 'left_on' => now()->subMonths(2)]);

        $this->get('/members')->assertInertia(fn ($page) => $page->has('members', 1));
        $this->get('/members?former=1')->assertInertia(fn ($page) => $page->has('members', 2));
    }
}
