<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('articles.view');
    }

    public function view(User $user, Article $article): bool
    {
        return $user->checkPermissionTo('articles.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('articles.create');
    }

    public function update(User $user, Article $article): bool
    {
        return $user->checkPermissionTo('articles.update');
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->checkPermissionTo('articles.delete');
    }
}
