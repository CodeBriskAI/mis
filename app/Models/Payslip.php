<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payslip extends Model
{
    protected $fillable = [
        'member_id', 'month', 'salary', 'bonus', 'loan_deduction', 'advance_deduction', 'unpaid_leave_deduction',
        'other_deduction', 'net_amount', 'paid_on', 'paid_in_advance', 'note',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'immutable_date',
            'paid_on' => 'immutable_date',
            'salary' => 'float',
            'bonus' => 'float',
            'loan_deduction' => 'float',
            'advance_deduction' => 'float',
            'unpaid_leave_deduction' => 'float',
            'other_deduction' => 'float',
            'net_amount' => 'float',
            'paid_in_advance' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function bonuses(): HasMany
    {
        return $this->hasMany(Bonus::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class);
    }
}
