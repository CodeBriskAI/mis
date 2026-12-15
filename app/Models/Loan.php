<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    protected $fillable = ['member_id', 'type', 'amount', 'given_on', 'installment', 'deduct_from', 'note'];

    protected function casts(): array
    {
        return [
            'given_on' => 'immutable_date',
            'deduct_from' => 'immutable_date',
            'amount' => 'float',
            'installment' => 'float',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class)->orderByDesc('paid_on');
    }

    public function repaid(): float
    {
        return (float) $this->repayments()->sum('amount');
    }

    public function balance(): float
    {
        return max(0, round($this->amount - $this->repaid(), 2));
    }

    /**
     * What the salary of the given month should deduct for this loan.
     */
    public function deductionFor(CarbonInterface $month): float
    {
        $month = CarbonImmutable::parse($month)->startOfMonth();
        if ($this->deduct_from->startOfMonth()->gt($month)) {
            return 0;
        }

        return min($this->installment, $this->balance());
    }

    public function toSummary(): array
    {
        $balance = $this->balance();

        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'member_name' => $this->member?->name,
            'type' => $this->type,
            'amount' => $this->amount,
            'given_on' => $this->given_on->toDateString(),
            'installment' => $this->installment,
            'deduct_from' => $this->deduct_from->format('Y-m'),
            'note' => $this->note,
            'repaid' => round($this->amount - $balance, 2),
            'balance' => $balance,
            'installments_left' => $this->installment > 0 ? (int) ceil($balance / $this->installment) : null,
        ];
    }
}
