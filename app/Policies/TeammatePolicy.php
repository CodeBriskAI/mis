<?php

namespace App\Policies;

use App\Models\Teammate;
use App\Models\User;

class TeammatePolicy
{
    /**
     * Create a new policy instance.
     *
     * @return void
     */
    public function __construct()
    {
    }

    /**
     * Perform pre-authorization checks.
     *
     * @param  User $user
     * @param  string  $ability
     * @return void|bool
     */
    public function before(User $user, $ability)
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
    }

    public function index(User $user){
      return true;
    }

}
