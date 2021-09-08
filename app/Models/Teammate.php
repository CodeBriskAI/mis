<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teammate extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var string[]|bool
     */
    protected $guarded = ['id', 'elance_user_id'];

    /**
     * @param $query
     * @return mixed
     */
    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }

    /**
     * @return HasMany
     */
    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    /**
     * @return HasMany
     */
    public function increments(): HasMany
    {
        return $this->hasMany(Increment::class);
    }

    /**
     * @return HasMany
     */
    public function salaries(): HasMany
    {
        return $this->hasMany(Salary::class);
    }

    /**
     * @return float|int
     */
    public function getAvailedAttribute()
    {
        return $this->leaves()->currentYear()->sum('leave_hours')/8;
    }

    /**
     * @return float|int
     */
    public function getEarnedAttribute()
    {
        return employment_months($this->date_of_joining) * (round($this->no_of_leaves / 12, 2));
    }
}
