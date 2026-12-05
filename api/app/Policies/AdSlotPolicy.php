<?php

namespace App\Policies;

use App\Models\AdSlot;
use App\Models\User;

class AdSlotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ads.view');
    }

    public function view(User $user, AdSlot $adSlot): bool
    {
        return $user->checkPermissionTo('ads.view');
    }

    public function update(User $user, AdSlot $adSlot): bool
    {
        return $user->checkPermissionTo('ads.update');
    }
}
