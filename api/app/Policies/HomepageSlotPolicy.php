<?php

namespace App\Policies;

use App\Models\User;

class HomepageSlotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('homepage.view');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('homepage.update');
    }
}
