<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeOff extends Model
{
    protected $fillable = [
        'member_id', 'start_date', 'end_date', 'days', 'type', 'reason',
        'over_action', 'deduct_days', 'deduct_month', 'action_note', 'action_on',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'days' => 'float',
            'deduct_days' => 'float',
            'deduct_month' => 'immutable_date',
            'action_on' => 'immutable_date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
