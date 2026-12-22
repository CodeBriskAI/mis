<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ImportLegacyDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.legacy' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);
        DB::purge('legacy');

        $this->createOldSchema();
        $this->seedOldData();
    }

    private function createOldSchema(): void
    {
        $schema = Schema::connection('legacy');

        // The old app's tables, as its migrations left them.
        $schema->create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password', 60);
            $table->string('role');
            $table->integer('teammate_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        $schema->create('teammates', function (Blueprint $table) {
            $table->increments('id');
            $table->string('full_name');
            $table->string('father_name');
            $table->date('date_of_birth');
            $table->date('date_of_joining');
            $table->string('designation');
            $table->integer('months_of_confirmation');
            $table->integer('months_of_increment');
            $table->integer('no_of_leaves');
            $table->decimal('basic_pay', 11, 2);
            $table->string('email')->unique();
            $table->string('phone_mobile')->unique();
            $table->string('phone_home');
            $table->string('address1');
            $table->string('address2');
            $table->string('city');
            $table->integer('elance_user_id')->nullable();
            $table->boolean('active')->default(1);
            $table->integer('status')->nullable();
            $table->timestamps();
            $table->float('hourly_rate')->nullable();
        });
        $schema->create('increments', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('teammate_id')->unsigned();
            $table->date('increment_date');
            $table->decimal('amount', 11, 2);
            $table->integer('approved')->default(0);
            $table->timestamps();
        });
        $schema->create('leaves', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('teammate_id')->unsigned();
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('leave_hours');
            $table->integer('approved')->default(0);
            $table->timestamps();
        });
        $schema->create('salaries', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('teammate_id')->unsigned();
            $table->date('issued_date');
            $table->float('basic_pay');
            $table->float('increment_amount')->nullable();
            $table->float('hourly_rate')->nullable();
            $table->float('hourly_amount')->nullable();
            $table->float('bonus_amount')->nullable();
            $table->boolean('issued')->default(0);
            $table->timestamps();
        });
    }

    private function seedOldData(): void
    {
        $old = DB::connection('legacy');

        $teammate = [
            'father_name' => 'Aslam', 'date_of_birth' => '1995-04-02', 'designation' => 'Developer',
            'months_of_confirmation' => 3, 'phone_home' => '', 'address1' => 'House 1', 'address2' => '', 'city' => 'Lahore',
            'created_at' => '2023-01-01 10:00:00', 'updated_at' => '2025-06-10 10:00:00',
        ];

        $old->table('teammates')->insert([
            ['id' => 1, 'full_name' => 'Ali Khan', 'email' => 'ali@example.com', 'phone_mobile' => '0300', 'date_of_joining' => '2023-01-01',
                'months_of_increment' => 12, 'no_of_leaves' => 14, 'basic_pay' => 50000, 'active' => 1, 'hourly_rate' => 500] + $teammate,
            ['id' => 2, 'full_name' => 'Sana Malik', 'email' => 'sana@example.com', 'phone_mobile' => '0301', 'date_of_joining' => '2022-03-15',
                'months_of_increment' => 6, 'no_of_leaves' => 10, 'basic_pay' => 40000, 'active' => 0, 'hourly_rate' => null] + $teammate,
        ]);

        $old->table('increments')->insert([
            ['teammate_id' => 1, 'increment_date' => '2024-01-01', 'amount' => 5000, 'approved' => 1],
            ['teammate_id' => 1, 'increment_date' => '2025-01-01', 'amount' => 7000, 'approved' => 0],
        ]);

        $old->table('leaves')->insert([
            ['teammate_id' => 1, 'start_date' => '2025-02-03', 'end_date' => '2025-02-04', 'leave_hours' => 16, 'approved' => 1],
            ['teammate_id' => 1, 'start_date' => '2025-03-10', 'end_date' => '2025-03-10', 'leave_hours' => 4, 'approved' => 1],
            ['teammate_id' => 1, 'start_date' => '2025-04-10', 'end_date' => '2025-04-10', 'leave_hours' => 8, 'approved' => 0],
        ]);

        $old->table('salaries')->insert([
            ['teammate_id' => 1, 'issued_date' => '2025-01-01', 'basic_pay' => 50000, 'increment_amount' => 12000, 'hourly_amount' => 2000,
                'bonus_amount' => 1000, 'issued' => 1, 'created_at' => '2025-02-02 09:00:00'],
            // Issued twice for February: the later row wins.
            ['teammate_id' => 1, 'issued_date' => '2025-02-01', 'basic_pay' => 50000, 'increment_amount' => 12000, 'hourly_amount' => null,
                'bonus_amount' => null, 'issued' => 1, 'created_at' => '2025-03-01 09:00:00'],
            ['teammate_id' => 1, 'issued_date' => '2025-02-01', 'basic_pay' => 50000, 'increment_amount' => 12000, 'hourly_amount' => null,
                'bonus_amount' => 3000, 'issued' => 1, 'created_at' => '2025-03-02 09:00:00'],
            ['teammate_id' => 1, 'issued_date' => '2025-03-01', 'basic_pay' => 50000, 'increment_amount' => 12000, 'hourly_amount' => null,
                'bonus_amount' => null, 'issued' => 0, 'created_at' => '2025-04-01 09:00:00'],
            ['teammate_id' => 2, 'issued_date' => '2025-05-01', 'basic_pay' => 40000, 'increment_amount' => 0, 'hourly_amount' => null,
                'bonus_amount' => null, 'issued' => 1, 'created_at' => '2025-06-01 09:00:00'],
        ]);

        $old->table('users')->insert([
            ['name' => 'Rizwan', 'email' => 'owner@example.com', 'password' => Hash::make('old-secret'), 'role' => 'admin'],
            ['name' => 'Ali Khan', 'email' => 'ali@example.com', 'password' => Hash::make('dev-secret'), 'role' => 'developer'],
        ]);
    }

    private function oldDatabaseSnapshot(): array
    {
        $old = DB::connection('legacy');

        return collect(['users', 'teammates', 'increments', 'leaves', 'salaries'])
            ->mapWithKeys(fn ($table) => [$table => $old->table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all()])
            ->all();
    }

    public function test_it_imports_members_with_pay_history(): void
    {
        $before = $this->oldDatabaseSnapshot();

        $this->artisan('mis:import-legacy')->assertSuccessful();

        $this->assertSame($before, $this->oldDatabaseSnapshot(), 'The old database must not change.');

        $ali = Member::where('legacy_teammate_id', 1)->firstOrFail();
        $this->assertSame('Ali Khan', $ali->name);
        $this->assertSame('0300', $ali->phone);
        $this->assertSame('2023-01-01', $ali->joined_on->toDateString());
        $this->assertNull($ali->left_on);
        $this->assertEquals(62000, $ali->salary);
        $this->assertSame(12, $ali->increment_every_months);
        $this->assertSame('fixed', $ali->increment_type);
        $this->assertEquals(7000, $ali->increment_value);
        $this->assertSame(14, $ali->annual_leave_days);
        $this->assertStringContainsString('Father\'s name: Aslam', $ali->notes);
        $this->assertStringContainsString('Hourly rate: 500.00', $ali->notes);

        $increments = $ali->increments()->reorder('effective_on')->get();
        $this->assertCount(2, $increments);
        $this->assertEquals([50000, 5000, 55000], [$increments[0]->previous_salary, $increments[0]->amount, $increments[0]->new_salary]);
        $this->assertEquals([55000, 7000, 62000], [$increments[1]->previous_salary, $increments[1]->amount, $increments[1]->new_salary]);
        $this->assertEquals(50000, $ali->salaryForMonth(CarbonImmutable::parse('2023-06-01')));

        $this->assertEquals([2.0, 0.5], $ali->timeOffs()->reorder('start_date')->pluck('days')->map(fn ($d) => (float) $d)->all());

        $payslips = $ali->payslips()->reorder('month')->get();
        $this->assertSame(['2025-01-01', '2025-02-01'], $payslips->map(fn ($p) => $p->month->toDateString())->all());
        $this->assertEquals([62000, 3000, 65000], [$payslips[0]->salary, $payslips[0]->bonus, $payslips[0]->net_amount]);
        $this->assertStringContainsString('hourly pay of 2,000.00', $payslips[0]->note);
        $this->assertEquals(3000, $payslips[1]->bonus);
        $this->assertSame('2025-03-02', $payslips[1]->paid_on->toDateString());

        // Salary counts as owed from the month after the last one the old app recorded.
        $this->assertSame('2025-03-01', $ali->fresh()->pay_from->toDateString());

        $sana = Member::where('legacy_teammate_id', 2)->firstOrFail();
        $this->assertSame([], $sana->pendingMonths(now()));
        $this->assertSame('2025-05-31', $sana->left_on->toDateString());
        $this->assertFalse($sana->isActive());

        $owner = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('old-secret', $owner->password));
        $this->assertDatabaseMissing('users', ['email' => 'ali@example.com']);
    }

    public function test_running_it_again_skips_what_was_already_imported(): void
    {
        $this->artisan('mis:import-legacy')->assertSuccessful();
        $this->artisan('mis:import-legacy')->assertSuccessful();

        $this->assertSame(2, Member::count());
        $this->assertSame(2, DB::table('increments')->count());
        $this->assertSame(3, DB::table('payslips')->count());
        $this->assertSame(1, User::count());
    }

    public function test_a_teammate_added_later_in_the_old_app_is_picked_up(): void
    {
        $this->artisan('mis:import-legacy')->assertSuccessful();

        $teammate = (array) DB::connection('legacy')->table('teammates')->find(2);
        DB::connection('legacy')->table('teammates')->insert(['id' => 3, 'full_name' => 'Omar', 'email' => 'omar@example.com', 'phone_mobile' => '0302', 'active' => 1] + $teammate);

        $this->artisan('mis:import-legacy')->assertSuccessful();

        $this->assertSame(3, Member::count());
        $this->assertTrue(Member::where('legacy_teammate_id', 3)->firstOrFail()->isActive());
    }

    public function test_dry_run_saves_nothing(): void
    {
        $this->artisan('mis:import-legacy', ['--dry-run' => true])
            ->expectsOutputToContain('Dry run')
            ->assertSuccessful();

        $this->assertSame(0, Member::count());
        $this->assertSame(0, User::count());
    }

    public function test_fresh_replaces_imported_members_but_keeps_ones_added_here(): void
    {
        $this->artisan('mis:import-legacy')->assertSuccessful();
        Member::factory()->create(['name' => 'Added in v2']);
        DB::connection('legacy')->table('teammates')->where('id', 1)->update(['full_name' => 'Ali Raza Khan']);

        $this->artisan('mis:import-legacy', ['--fresh' => true, '--force' => true])->assertSuccessful();

        $this->assertSame(3, Member::count());
        $this->assertSame('Ali Raza Khan', Member::where('legacy_teammate_id', 1)->value('name'));
        $this->assertTrue(Member::where('name', 'Added in v2')->exists());
        $this->assertSame(3, DB::table('payslips')->count());
    }

    public function test_it_stops_when_the_old_database_is_not_set(): void
    {
        config(['database.connections.legacy.database' => null]);

        $this->artisan('mis:import-legacy')
            ->expectsOutputToContain('LEGACY_DB_DATABASE')
            ->assertFailed();
    }
}
