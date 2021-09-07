<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    /**
     * @param $query
     * @return mixed
     */
    public function scopeElance($query)
    {
        return $query->where('server','Elance');
    }

}
