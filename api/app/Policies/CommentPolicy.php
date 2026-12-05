<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('comments.view');
    }

    public function view(User $user, Comment $comment): bool
    {
        return $user->checkPermissionTo('comments.view');
    }

    public function update(User $user, Comment $comment): bool
    {
        return $user->checkPermissionTo('comments.update');
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $user->checkPermissionTo('comments.delete');
    }
}
