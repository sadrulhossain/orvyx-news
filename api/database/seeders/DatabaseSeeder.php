<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            // Each module seeds its own permissions + menu rows. Add new module seeders here.
            DashboardModuleSeeder::class,
            SectionsModuleSeeder::class,
            HeroModuleSeeder::class,
            AboutModuleSeeder::class,
            TeamModuleSeeder::class,
            GalleryModuleSeeder::class,
            NewsModuleSeeder::class,
            AudienceModuleSeeder::class,
            ContactModuleSeeder::class,
            SettingsModuleSeeder::class,
            AccessModuleSeeder::class,
            SuperadminSeeder::class,
            OauthClientSeeder::class,
        ]);
    }
}
