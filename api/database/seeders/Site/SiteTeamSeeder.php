<?php

namespace Database\Seeders\Site;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;

/** Sample newsroom staff, all invented (no photos; add them in the admin). Run by hand (see SiteSettingsSeeder). */
class SiteTeamSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Nadia Karim', 'Editor in chief', 'প্রধান সম্পাদক', 'Nadia leads the newsroom and signs off every investigation. She spent fifteen years covering courts and parliament.', 'নাদিয়া নিউজরুমের নেতৃত্ব দেন এবং প্রতিটি অনুসন্ধানী প্রতিবেদন অনুমোদন করেন। আদালত ও সংসদ নিয়ে তিনি পনেরো বছর কাজ করেছেন।'],
            ['Imran Chowdhury', 'Managing editor', 'ব্যবস্থাপনা সম্পাদক', 'Imran runs the daily schedule, corrections and the publishing workflow.', 'ইমরান দৈনিক সময়সূচি, সংশোধনী ও প্রকাশনার কাজ দেখেন।'],
            ['Farhana Islam', 'Senior reporter', 'জ্যেষ্ঠ প্রতিবেদক', 'Farhana covers transport, rivers and the cities that grow around them.', 'ফারহানা পরিবহন, নদী এবং তাদের ঘিরে গড়ে ওঠা শহর নিয়ে লেখেন।'],
            ['Arif Hossain', 'Photo editor', 'ফটো সম্পাদক', 'Arif commissions and edits the pictures that run with our stories.', 'আরিফ আমাদের খবরের সঙ্গের ছবি কমিশন ও সম্পাদনা করেন।'],
        ];

        foreach ($rows as $i => [$name, $role, $role2, $bio, $bio2]) {
            TeamMember::query()->updateOrCreate(['name' => $name], [
                'role' => $role,
                'role_2nd' => $role2,
                'bio' => $bio,
                'bio_2nd' => $bio2,
                'sort_order' => ($i + 1) * 10,
                'is_visible' => true,
            ]);
        }
    }
}
