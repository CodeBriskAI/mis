<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $primaryKey = 'jobId';
    /**
     * The attributes that aren't mass assignable.
     *
     * @var string[]|bool
     */
    protected $guarded = [];

    /**
     * @param $query
     * @return mixed
     */
    public function scopeMy($query)
    {
        $permissions = Permission::where('user_id', auth()->user()->id)
            ->where('model_name', Project::class)
            ->lists('model_id');
        return $query->whereIn('jobid', $permissions);
    }

    /**
     * @return array
     */
    public function getTeamAttribute()
    {
        $permissions = Permission::where('model_name', Project::class)->where('model_id', $this->jobId)->get();
        $team = [];
        foreach ($permissions as $permission) {
            array_push($team, $permission->user->teammate->full_name);
        }
        return $team;
    }
}
