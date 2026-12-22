<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'email', 'phone', 'designation', 'joined_on', 'left_on', 'pay_from', 'salary',
        'increment_every_months', 'increment_type', 'increment_value', 'annual_leave_days', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'joined_on' => 'immutable_date',
            'left_on' => 'immutable_date',
            'pay_from' => 'immutable_date',
            'salary' => 'float',
            'increment_value' => 'float',
            'increment_every_months' => 'integer',
            'annual_leave_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Unless told otherwise, a new member's salary is owed from the month they joined,
        // or from this month if they joined earlier (older months are assumed settled).
        static::saving(function (Member $member) {
            if ($member->pay_from === null && $member->joined_on !== null) {
                $member->pay_from = $member->joined_on->startOfMonth()->max(CarbonImmutable::today()->startOfMonth());
            } elseif ($member->pay_from !== null) {
                $member->pay_from = $member->pay_from->startOfMonth();
            }
        });
    }

    public function increments(): HasMany
    {
        return $this->hasMany(Increment::class)->orderByDesc('effective_on')->orderByDesc('id');
    }

    public function timeOffs(): HasMany
    {
        return $this->hasMany(TimeOff::class)->orderByDesc('start_date');
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class)->orderByDesc('month');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class)->orderByDesc('given_on');
    }

    public function bonuses(): HasMany
    {
        return $this->hasMany(Bonus::class)->orderByDesc('month')->orderByDesc('id');
    }

    public function repayments(): HasManyThrough
    {
        return $this->hasManyThrough(LoanRepayment::class, Loan::class);
    }

    public function scopeActiveIn($query, CarbonInterface $month)
    {
        $start = CarbonImmutable::parse($month)->startOfMonth();

        return $query->whereDate('joined_on', '<=', $start->endOfMonth())
            ->where(fn ($q) => $q->whereNull('left_on')->orWhereDate('left_on', '>=', $start));
    }

    /**
     * The first month whose salary is owed.
     */
    public function payFromMonth(): CarbonImmutable
    {
        $joined = $this->joined_on->startOfMonth();

        return ($this->pay_from?->startOfMonth() ?? $joined)->max($joined);
    }

    /**
     * The last month whose salary is owed, no later than $upTo.
     */
    public function lastOwedMonth(CarbonInterface $upTo): CarbonImmutable
    {
        $upTo = CarbonImmutable::parse($upTo)->startOfMonth();

        return $this->left_on ? $this->left_on->startOfMonth()->min($upTo) : $upTo;
    }

    /**
     * Whether a salary is owed at all for the given month (they were on the team and it is not before pay_from).
     */
    public function owesSalaryFor(CarbonInterface $month): bool
    {
        $month = CarbonImmutable::parse($month)->startOfMonth();

        return $month->gte($this->payFromMonth()) && $month->lte($this->lastOwedMonth($month));
    }

    /**
     * Months up to and including $upTo whose salary is owed and has not been paid, oldest first.
     *
     * @return list<CarbonImmutable>
     */
    public function pendingMonths(CarbonInterface $upTo): array
    {
        $from = $this->payFromMonth();
        $to = $this->lastOwedMonth($upTo);

        if ($to->lt($from)) {
            return [];
        }

        $paid = $this->payslips()->whereDate('month', '>=', $from)->whereDate('month', '<=', $to)->pluck('month')
            ->map(fn ($m) => CarbonImmutable::parse($m)->format('Y-m'))->flip();

        $months = [];
        for ($month = $from; $month->lte($to); $month = $month->addMonthNoOverflow()) {
            if (! $paid->has($month->format('Y-m'))) {
                $months[] = $month;
            }
        }

        return $months;
    }

    public function isActive(): bool
    {
        return $this->left_on === null || $this->left_on->isFuture() || $this->left_on->isToday();
    }

    /**
     * The salary that applied in the given month, taking increments into account.
     */
    public function salaryForMonth(CarbonInterface $month): float
    {
        $end = CarbonImmutable::parse($month)->endOfMonth();
        $increments = $this->increments()->get();

        $latestBefore = $increments->first(fn (Increment $i) => $i->effective_on->lte($end));
        if ($latestBefore) {
            return $latestBefore->new_salary;
        }

        $earliestAfter = $increments->last();

        return $earliestAfter ? $earliestAfter->previous_salary : $this->salary;
    }

    public function lastIncrementOn(): CarbonImmutable
    {
        $last = $this->increments()->first();

        return $last ? $last->effective_on : $this->joined_on;
    }

    public function nextIncrementDueOn(): ?CarbonImmutable
    {
        if (! $this->increment_every_months) {
            return null;
        }

        return $this->lastIncrementOn()->addMonthsNoOverflow($this->increment_every_months);
    }

    public function incrementOverdue(?CarbonInterface $asOf = null): bool
    {
        $due = $this->nextIncrementDueOn();
        $asOf = $asOf ? CarbonImmutable::parse($asOf) : CarbonImmutable::today();

        return $due !== null && $due->lte($asOf);
    }

    /**
     * The increment amount the policy suggests, based on the current salary.
     */
    public function suggestedIncrement(): float
    {
        if (! $this->increment_value) {
            return 0;
        }

        if ($this->increment_type === 'fixed') {
            return round($this->increment_value, 2);
        }

        return round($this->salary * $this->increment_value / 100);
    }

    public function incrementPolicyLabel(): ?string
    {
        if (! $this->increment_every_months) {
            return null;
        }

        $value = $this->increment_type === 'fixed'
            ? number_format($this->increment_value ?? 0).' fixed'
            : rtrim(rtrim(number_format($this->increment_value ?? 0, 2), '0'), '.').'%';

        return "{$value} every {$this->increment_every_months} months";
    }

    /**
     * Paid leave against the yearly allowance, and how much of each time off went past it.
     * Leave is counted in date order, so only the days after the allowance ran out are "over".
     *
     * @return array{year: int, allowed: int, paid_taken: float, unpaid_taken: float, over: float, over_by_time_off: array<int, float>, needs_decision: int}
     */
    public function leaveSummary(int $year): array
    {
        $timeOffs = $this->timeOffs()->whereYear('start_date', $year)->reorder('start_date')->orderBy('id')->get();
        $allowed = (float) $this->annual_leave_days;
        $used = 0.0;
        $overBy = [];

        foreach ($timeOffs->where('type', 'paid') as $timeOff) {
            $before = $used;
            $used += $timeOff->days;
            $over = max(0, $used - max($allowed, $before));
            if ($over > 0) {
                $overBy[$timeOff->id] = round($over, 1);
            }
        }

        return [
            'year' => $year,
            'allowed' => (int) $this->annual_leave_days,
            'paid_taken' => round($used, 1),
            'unpaid_taken' => round((float) $timeOffs->where('type', 'unpaid')->sum('days'), 1),
            'over' => round(max(0, $used - $allowed), 1),
            'over_by_time_off' => $overBy,
            'needs_decision' => $timeOffs->filter(fn (TimeOff $t) => isset($overBy[$t->id]) && $t->over_action === null)->count(),
        ];
    }

    public function paidLeaveTakenInYear(int $year): float
    {
        return (float) $this->timeOffs()->where('type', 'paid')->whereYear('start_date', $year)->sum('days');
    }

    public function outstandingLoanBalance(): float
    {
        return round($this->loans()->get()->sum(fn (Loan $loan) => $loan->balance()), 2);
    }
}
