<?php

namespace App\Console\Commands;

use App\Models\Member;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Brings teammates, increments, approved leaves, issued salaries and admin logins over from the old MIS database.
 *
 * The old database is only ever read. Members that were already imported are skipped, so the command is safe to run
 * again; --fresh removes earlier imports (and anything recorded on them in v2) before importing again.
 */
class ImportLegacyData extends Command
{
    protected $signature = 'mis:import-legacy
        {--dry-run : Show what would be imported without saving anything}
        {--fresh : Delete members imported earlier, with everything recorded on them, then import again}
        {--force : Skip the confirmation that --fresh asks for}';

    protected $description = 'Import teammates, increments, leaves, salaries and admin logins from the old MIS database';

    /** @var array<string, int> */
    private array $counts = [];

    /** @var list<string> */
    private array $warnings = [];

    public function handle(): int
    {
        if (blank(config('database.connections.legacy.database'))) {
            $this->error('Set LEGACY_DB_DATABASE in .env to the old database name first.');

            return self::FAILURE;
        }

        try {
            $legacy = $this->legacyConnection();
            $legacy->getPdo();
        } catch (Throwable $e) {
            $this->error('Could not connect to the old database: '.$e->getMessage());

            return self::FAILURE;
        }

        foreach (['teammates', 'increments', 'leaves', 'salaries'] as $table) {
            if (! $legacy->getSchemaBuilder()->hasTable($table)) {
                $this->error("The old database has no `{$table}` table. Is LEGACY_DB_DATABASE pointing at the old MIS database?");

                return self::FAILURE;
            }
        }

        $dryRun = (bool) $this->option('dry-run');

        if ($this->option('fresh') && ! $dryRun && ! $this->option('force')) {
            $imported = Member::whereNotNull('legacy_teammate_id')->count();
            if ($imported > 0 && ! $this->confirm("--fresh deletes {$imported} imported members and everything recorded on them in this app (payslips, loans, time off). Continue?")) {
                return self::FAILURE;
            }
        }

        DB::beginTransaction();

        try {
            if ($this->option('fresh')) {
                $this->counts['members removed for --fresh'] = Member::whereNotNull('legacy_teammate_id')->delete();
            }

            $this->importTeammates($legacy);
            $this->importUsers($legacy);

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('Import failed, nothing was saved: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['What', 'Count'], collect($this->counts)->map(fn ($n, $what) => [$what, $n])->values()->all());

        foreach ($this->warnings as $warning) {
            $this->warn($warning);
        }

        $this->info($dryRun ? 'Dry run: nothing was saved.' : 'Import finished.');

        return self::SUCCESS;
    }

    private function legacyConnection(): Connection
    {
        $connection = DB::connection('legacy');

        // A second guard on top of the command only ever reading: MySQL refuses writes in this session.
        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $connection->statement('SET SESSION TRANSACTION READ ONLY');
        }

        return $connection;
    }

    private function importTeammates(Connection $legacy): void
    {
        $teammates = $legacy->table('teammates')->orderBy('id')->get();
        $increments = $legacy->table('increments')->orderBy('increment_date')->orderBy('id')->get()->groupBy('teammate_id');
        $leaves = $legacy->table('leaves')->orderBy('start_date')->orderBy('id')->get()->groupBy('teammate_id');
        $salaries = $legacy->table('salaries')->orderBy('id')->get()->groupBy('teammate_id');

        $alreadyImported = Member::whereNotNull('legacy_teammate_id')->pluck('legacy_teammate_id')->map(fn ($id) => (int) $id)->all();

        $this->counts += ['members' => 0, 'members already imported (skipped)' => 0, 'increments' => 0,
            'time off (approved leaves)' => 0, 'leave requests never approved (skipped)' => 0,
            'payslips' => 0, 'salary rows never issued (skipped)' => 0, 'duplicate salary months (merged)' => 0];

        foreach ($teammates as $teammate) {
            if (in_array((int) $teammate->id, $alreadyImported, true)) {
                $this->counts['members already imported (skipped)']++;

                continue;
            }

            $joinedOn = $this->date($teammate->date_of_joining ?? null)
                ?? $this->date($teammate->created_at ?? null)
                ?? CarbonImmutable::today();

            $teammateIncrements = $increments->get($teammate->id, collect());
            $teammateSalaries = $salaries->get($teammate->id, collect());
            $basicPay = (float) $teammate->basic_pay;
            $lastIncrement = $teammateIncrements->last();

            $member = new Member([
                'name' => $teammate->full_name,
                'email' => $teammate->email ?: null,
                'phone' => $teammate->phone_mobile ?: null,
                'designation' => $teammate->designation ?: null,
                'joined_on' => $joinedOn,
                'left_on' => $this->isActive($teammate) ? null : $this->leftOn($teammate, $teammateSalaries, $joinedOn),
                // The old app kept the starting pay and added every increment on top of it.
                'salary' => $basicPay + (float) $teammateIncrements->sum('amount'),
                'increment_every_months' => ((int) ($teammate->months_of_increment ?? 0)) > 0 ? (int) $teammate->months_of_increment : null,
                'increment_type' => 'fixed',
                'increment_value' => $lastIncrement && (float) $lastIncrement->amount > 0 ? (float) $lastIncrement->amount : null,
                'annual_leave_days' => max(0, (int) ($teammate->no_of_leaves ?? 0)),
                'notes' => $this->notes($teammate),
            ]);
            $member->forceFill(['legacy_teammate_id' => $teammate->id])->save();
            $this->counts['members']++;

            $this->importIncrements($member, $teammateIncrements, $basicPay, $joinedOn);
            $this->importLeaves($member, $leaves->get($teammate->id, collect()));
            $this->importSalaries($member, $teammateSalaries);

            // Track owed salary from the month after the last one the old app recorded (or from this month),
            // so years of old months don't show as unpaid. It can be moved earlier on the member's page.
            $lastPaid = $member->payslips()->value('month');
            $thisMonth = CarbonImmutable::today()->startOfMonth();
            $member->update(['pay_from' => ($lastPaid ? CarbonImmutable::parse($lastPaid)->startOfMonth()->addMonthNoOverflow()->min($thisMonth) : $thisMonth)
                ->max($joinedOn->startOfMonth())]);
        }
    }

    private function importIncrements(Member $member, Collection $increments, float $basicPay, CarbonImmutable $joinedOn): void
    {
        $salary = $basicPay;

        foreach ($increments as $increment) {
            $amount = (float) $increment->amount;
            $member->increments()->create([
                'effective_on' => $this->date($increment->increment_date) ?? $joinedOn,
                'previous_salary' => $salary,
                'amount' => $amount,
                'new_salary' => $salary + $amount,
                'note' => ((int) ($increment->approved ?? 0)) === 1 ? 'Imported from the old app' : 'Imported from the old app (not marked approved there)',
            ]);
            $salary += $amount;
            $this->counts['increments']++;
        }
    }

    private function importLeaves(Member $member, Collection $leaves): void
    {
        foreach ($leaves as $leave) {
            $start = $this->date($leave->start_date);

            if (((int) ($leave->approved ?? 0)) !== 1 || ! $start) {
                $this->counts['leave requests never approved (skipped)']++;

                continue;
            }

            $end = $this->date($leave->end_date);
            $member->timeOffs()->create([
                'start_date' => $start,
                'end_date' => $end && $end->gte($start) ? $end : $start,
                // The old app counted leave in hours, with 8 hours to a day.
                'days' => round(((int) $leave->leave_hours) / 8, 1),
                'type' => 'paid',
                'reason' => 'Imported from the old app',
            ]);
            $this->counts['time off (approved leaves)']++;
        }
    }

    private function importSalaries(Member $member, Collection $salaries): void
    {
        $byMonth = [];

        foreach ($salaries as $row) {
            $month = $this->date($row->issued_date)?->startOfMonth();

            if (((int) ($row->issued ?? 0)) !== 1 || ! $month) {
                $this->counts['salary rows never issued (skipped)']++;

                continue;
            }

            if (isset($byMonth[$month->toDateString()])) {
                $this->counts['duplicate salary months (merged)']++;
            }

            // Rows are in id order, so the latest entry for a month wins.
            $byMonth[$month->toDateString()] = [$month, $row];
        }

        foreach ($byMonth as [$month, $row]) {
            $salary = (float) $row->basic_pay + (float) ($row->increment_amount ?? 0);
            $hourly = (float) ($row->hourly_amount ?? 0);
            $bonus = (float) ($row->bonus_amount ?? 0) + $hourly;

            $member->payslips()->create([
                'month' => $month,
                'salary' => $salary,
                'bonus' => $bonus,
                'net_amount' => $salary + $bonus,
                'paid_on' => $this->date($row->created_at ?? null) ?? $month,
                'note' => $hourly > 0
                    ? 'Imported from the old app. Bonus includes hourly pay of '.number_format($hourly, 2)
                    : 'Imported from the old app',
            ]);
            $this->counts['payslips']++;
        }
    }

    /**
     * Admin logins only: the new app has no roles, so anyone who can sign in can see every salary.
     */
    private function importUsers(Connection $legacy): void
    {
        $this->counts += ['admin logins' => 0, 'admin logins already here (skipped)' => 0, 'non-admin logins (skipped)' => 0];

        if (! $legacy->getSchemaBuilder()->hasTable('users')) {
            return;
        }

        $hasRole = $legacy->getSchemaBuilder()->hasColumn('users', 'role');

        foreach ($legacy->table('users')->orderBy('id')->get() as $user) {
            if (! $hasRole || $user->role !== 'admin') {
                $this->counts['non-admin logins (skipped)']++;

                continue;
            }

            if (DB::table('users')->where('email', $user->email)->exists()) {
                $this->counts['admin logins already here (skipped)']++;

                continue;
            }

            if (! str_starts_with((string) $user->password, '$2')) {
                $this->warnings[] = "The old password for {$user->email} isn't a bcrypt hash, so that login was skipped.";

                continue;
            }

            DB::table('users')->insert([
                'name' => $user->name,
                'email' => $user->email,
                // The old app used bcrypt too, so the old password keeps working.
                'password' => $user->password,
                'email_verified_at' => now(),
                'created_at' => $user->created_at ?? now(),
                'updated_at' => now(),
            ]);
            $this->counts['admin logins']++;
        }
    }

    private function isActive(object $teammate): bool
    {
        return ! property_exists($teammate, 'active') || $teammate->active === null || (int) $teammate->active === 1;
    }

    /**
     * The old app has no leaving date, so use the end of the last paid month, or failing that the last edit.
     */
    private function leftOn(object $teammate, Collection $salaries, CarbonImmutable $joinedOn): CarbonImmutable
    {
        $lastPaid = $salaries
            ->filter(fn ($row) => ((int) ($row->issued ?? 0)) === 1)
            ->map(fn ($row) => $this->date($row->issued_date))
            ->filter()
            ->sort()
            ->last();

        $date = $lastPaid?->endOfMonth() ?? $this->date($teammate->updated_at ?? null) ?? $joinedOn;

        return $date->lt($joinedOn) ? $joinedOn : $date->startOfDay();
    }

    private function notes(object $teammate): ?string
    {
        $details = array_filter([
            'Father\'s name' => $teammate->father_name ?? null,
            'Date of birth' => $this->date($teammate->date_of_birth ?? null)?->toDateString(),
            'Home phone' => $teammate->phone_home ?? null,
            'Address' => trim(implode(', ', array_filter([$teammate->address1 ?? null, $teammate->address2 ?? null, $teammate->city ?? null]))),
            'Months to confirmation' => ((int) ($teammate->months_of_confirmation ?? 0)) ?: null,
            'Hourly rate' => isset($teammate->hourly_rate) && (float) $teammate->hourly_rate > 0 ? number_format((float) $teammate->hourly_rate, 2) : null,
        ], fn ($value) => filled($value));

        $lines = ['Imported from the old app.'];
        foreach ($details as $label => $value) {
            $lines[] = "{$label}: {$value}";
        }

        return implode("\n", $lines);
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (blank($value) || str_starts_with((string) $value, '0000-00-00')) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
