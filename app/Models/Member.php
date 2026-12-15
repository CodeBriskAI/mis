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
        'name', 'email', 'phone', 'designation', 'joined_on', 'left_on', 'salary',
        'increment_every_months', 'increment_type', 'increment_value', 'annual_leave_days', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'joined_on' => 'immutable_date',
            'left_on' => 'immutable_date',
            'salary' => 'float',
            'increment_value' => 'float',
            'increment_every_months' => 'integer',
            'annual_leave_days' => 'integer',
        ];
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

    public function paidLeaveTakenInYear(int $year): float
    {
        return (float) $this->timeOffs()->where('type', 'paid')->whereYear('start_date', $year)->sum('days');
    }

    public function outstandingLoanBalance(): float
    {
        return round($this->loans()->get()->sum(fn (Loan $loan) => $loan->balance()), 2);
    }
}
