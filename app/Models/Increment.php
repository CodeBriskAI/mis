<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Increment extends Model
{
    protected $fillable = ['member_id', 'effective_on', 'previous_salary', 'amount', 'new_salary', 'note'];

    protected function casts(): array
    {
        return [
            'effective_on' => 'immutable_date',
            'previous_salary' => 'float',
            'amount' => 'float',
            'new_salary' => 'float',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
