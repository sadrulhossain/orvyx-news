<?php

namespace Database\Seeders;

class NewsModuleSeeder extends ModuleSeeder
{
    protected function permissions(): array
    {
        return [
            'dashboard.view',
            'articles.view', 'articles.create', 'articles.update', 'articles.delete', 'articles.publish',
            'categories.view', 'categories.create', 'categories.update', 'categories.delete',
            'tags.view', 'tags.create', 'tags.update', 'tags.delete',
            'authors.view', 'authors.create', 'authors.update', 'authors.delete',
            'homepage.view', 'homepage.update',
        ];
    }

    protected function menus(): array
    {
        return [
            ['title' => 'Content', 'sort' => 20, 'children' => [
                ['title' => 'Articles', 'permission' => 'articles.view', 'path' => '/articles', 'icon' => 'file-text', 'sort' => 70],
                ['title' => 'Categories', 'permission' => 'categories.view', 'path' => '/categories', 'icon' => 'tag', 'sort' => 80],
                ['title' => 'Tags', 'permission' => 'tags.view', 'path' => '/tags', 'icon' => 'tag', 'sort' => 85],
                ['title' => 'Authors', 'permission' => 'authors.view', 'path' => '/authors', 'icon' => 'users', 'sort' => 90],
                ['title' => 'Homepage', 'permission' => 'homepage.view', 'path' => '/homepage', 'icon' => 'layers', 'sort' => 95],
            ]],
        ];
    }

    /**
     * admin: everything. editor: runs the newsroom (publishes, organises taxonomy and the homepage).
     * writer: drafts and submits articles for review but cannot publish or change live articles.
     */
    protected function grants(): array
    {
        return [
            'admin' => $this->permissions(),
            'editor' => [
                'dashboard.view',
                'articles.view', 'articles.create', 'articles.update', 'articles.delete', 'articles.publish',
                'categories.view', 'categories.create', 'categories.update', 'categories.delete',
                'tags.view', 'tags.create', 'tags.update', 'tags.delete',
                'authors.view', 'authors.create', 'authors.update',
                'homepage.view', 'homepage.update',
            ],
            'writer' => [
                'dashboard.view',
                'articles.view', 'articles.create', 'articles.update',
                'categories.view', 'tags.view', 'tags.create', 'authors.view',
            ],
        ];
    }
}
