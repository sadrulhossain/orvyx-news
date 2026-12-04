<?php

namespace Database\Seeders;

class NewsModuleSeeder extends ModuleSeeder
{
    protected function permissions(): array
    {
        return [
            'articles.view', 'articles.create', 'articles.update', 'articles.delete',
            'categories.view', 'categories.create', 'categories.update', 'categories.delete',
            'tags.view', 'tags.create', 'tags.update', 'tags.delete',
            'authors.view', 'authors.create', 'authors.update', 'authors.delete',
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
            ]],
        ];
    }

    protected function grants(): array
    {
        return ['admin' => $this->permissions()];
    }
}
