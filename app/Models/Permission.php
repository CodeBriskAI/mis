<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\App;

class Permission extends Model
{
    /**
     * @return BelongsTo
     */
    public function user():BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne
     */
    public function resource():HasOne
    {
        $model = App::make($this->first()->model_name);
        return $this->hasOne($this->first()->model_name, $model->getKeyName(), 'model_id');
    }

    /**
     * @return HasMany
     */
    public function resources():HasMany
    {
        $model = App::make($this->first()->model_name);
        return $this->hasMany($this->first()->model_name, $model->getKeyName(), 'model_id');
    }
}
