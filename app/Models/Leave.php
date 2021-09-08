<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Leave extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var string[]|bool
     */
    protected $guarded = ['id'];

    /**
     * @param $query
     * @return mixed
     */
    public function scopeApproved($query)
    {
        return $query->where('approved', 1);
    }

    /**
     * @param $query
     * @return mixed
     */
    public function scopeRequests($query)
    {
        return $query->where('approved', 0);
    }

    /**
     * @return BelongsTo
     */
    public function teammate():BelongsTo
    {
        return $this->belongsTo(Teammate::class);
    }

    public function scopeCurrentYear($query)
    {
        return $query->whereYear('start_date', '=', \Carbon\Carbon::now());
    }
}
