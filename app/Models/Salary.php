<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Salary extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var string[]|bool
     */
    protected $guarded = [];

    /**
     * @param $value
     */
    public function setIssuedDateAttribute($value)
    {
        $this->attributes['issued_date'] = Carbon::parse($value);
    }

    /**
     * @param $key
     * @return string
     */
    public function getIssuedDateAttribute($key)
    {
        return Carbon::parse($key)->format('M y');
    }

    /**
     * @return int|mixed
     */
    public function totalSalary()
    {
        $b = !is_null($this->basic_pay) ? $this->basic_pay : 0;
        $i = !is_null($this->increment_amount) ? $this->increment_amount : 0;
        $hr = !is_null($this->hourly_rate) ? $this->hourly_rate : 0;
        $hm = !is_null($this->hourly_amount) ? $this->hourly_amount : 0;
        $bm = !is_null($this->bonus_amount) ? $this->bonus_amount : 0;

        return $b + $i + $hr + $hm + $bm;
    }
}
