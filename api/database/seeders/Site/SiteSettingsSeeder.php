<?php

namespace Database\Seeders\Site;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Sample newsroom details (an invented outlet). Run by hand: php artisan db:seed --class="Database\Seeders\Site\SiteSettingsSeeder" */
class SiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $day = ['open' => '09:00', 'close' => '18:00', 'closed' => false];
        $half = ['open' => '10:00', 'close' => '14:00', 'closed' => false];
        $off = ['open' => null, 'close' => null, 'closed' => true];

        Setting::current()->update([
            'site_name' => 'The Meridian Post',
            'site_name_2nd' => 'দ্য মেরিডিয়ান পোস্ট',
            'tagline' => 'Independent news from the delta, in two languages',
            'tagline_2nd' => 'ব-দ্বীপ থেকে স্বাধীন সংবাদ, দুই ভাষায়',
            'address' => "Newsroom, 12 Press Lane\nDhaka 1000",
            'address_2nd' => "নিউজরুম, ১২ প্রেস লেন\nঢাকা ১০০০",
            'phone' => '+1 555 010 2030',
            'email' => 'newsroom@meridianpost.example',
            'hours' => ['mon' => $day, 'tue' => $day, 'wed' => $day, 'thu' => $day, 'fri' => $day, 'sat' => $half, 'sun' => $off],
            'social_links' => [
                'facebook' => 'https://facebook.com/meridianpost.example',
                'instagram' => 'https://instagram.com/meridianpost.example',
                'youtube' => 'https://youtube.com/@meridianpost.example',
            ],
        ]);
    }
}
