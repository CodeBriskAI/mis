<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bonus extends Model
{
    protected $fillable = ['member_id', 'month', 'amount', 'reason', 'payslip_id'];

    protected function casts(): array
    {
        return [
            'month' => 'immutable_date',
            'amount' => 'float',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function payslip(): BelongsTo
    {
        return $this->belongsTo(Payslip::class);
    }

    public function toSummary(): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'month' => $this->month->format('Y-m'),
            'amount' => $this->amount,
            'reason' => $this->reason,
            'paid' => $this->payslip_id !== null,
        ];
    }
}
