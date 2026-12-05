<?php

namespace App\Policies;

use App\Models\NewsletterSubscriber;
use App\Models\User;

class NewsletterSubscriberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('newsletter.view');
    }

    public function export(User $user): bool
    {
        return $user->checkPermissionTo('newsletter.export');
    }

    public function delete(User $user, NewsletterSubscriber $subscriber): bool
    {
        return $user->checkPermissionTo('newsletter.delete');
    }
}
