<?php

namespace Database\Seeders;

use App\Models\AdSlot;

class AudienceModuleSeeder extends ModuleSeeder
{
    protected function permissions(): array
    {
        return [
            'comments.view', 'comments.update', 'comments.delete',
            'newsletter.view', 'newsletter.export', 'newsletter.delete',
            'ads.view', 'ads.update',
        ];
    }

    protected function menus(): array
    {
        return [
            ['title' => 'Audience', 'sort' => 25, 'children' => [
                ['title' => 'Comments', 'permission' => 'comments.view', 'path' => '/comments', 'icon' => 'mail', 'sort' => 10],
                ['title' => 'Newsletter', 'permission' => 'newsletter.view', 'path' => '/newsletter', 'icon' => 'users', 'sort' => 20],
                ['title' => 'Advertisements', 'permission' => 'ads.view', 'path' => '/ads', 'icon' => 'layers', 'sort' => 30],
            ]],
        ];
    }

    protected function grants(): array
    {
        return [
            'admin' => $this->permissions(),
            'editor' => ['comments.view', 'comments.update', 'comments.delete', 'newsletter.view'],
        ];
    }

    public function run(): void
    {
        parent::run();

        foreach (AdSlot::KEYS as $key => $name) {
            AdSlot::query()->firstOrCreate(['key' => $key], ['name' => $name, 'is_active' => false]);
        }
    }
}
