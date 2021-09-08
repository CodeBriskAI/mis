<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\Project;

class ProjectsPolicy
{
    /**
     * Create a new policy instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    public function timesheets($user,Project $project)
    {
        return Permission::where('user_id',$user->id)
            ->where('model_name',Project::class)
            ->where('model_id',$project->jobId)
            ->first();
    }

}
