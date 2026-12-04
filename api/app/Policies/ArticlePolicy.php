<?php

namespace App\Policies;

use App\Enums\ArticleStatus;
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

    /** A live article (published or scheduled) is changed only by someone who may publish. */
    public function update(User $user, Article $article): bool
    {
        if (! $user->checkPermissionTo('articles.update')) {
            return false;
        }

        $live = in_array($article->status, [ArticleStatus::Published, ArticleStatus::Scheduled], true);

        return ! $live || $user->checkPermissionTo('articles.publish');
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->checkPermissionTo('articles.delete');
    }

    /** Make an article live: publish it or schedule it. */
    public function publish(User $user): bool
    {
        return $user->checkPermissionTo('articles.publish');
    }
}
