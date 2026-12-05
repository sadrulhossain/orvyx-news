<?php

namespace Database\Seeders\Site;

use App\Models\Section;
use Illuminate\Database\Seeder;

/** Sample section copy for the newsroom; turns every section on. Run by hand (see SiteSettingsSeeder). */
class SiteSectionsSeeder extends Seeder
{
    public function run(): void
    {
        $copy = [
            'hero' => ['Reporting that holds up', 'যে সংবাদ ভরসা জোগায়', 'Verified stories on politics, business, sport and culture, published in English and Bangla.', 'রাজনীতি, অর্থনীতি, খেলা ও সংস্কৃতির যাচাই করা খবর, ইংরেজি ও বাংলায়।'],
            'about' => ['About The Meridian Post', 'দ্য মেরিডিয়ান পোস্ট সম্পর্কে', "The Meridian Post is an independent newsroom. We publish what we can verify, correct what we get wrong and keep reporting separate from advertising.

Our reporters work in Dhaka and across the delta, and every story appears in English and Bangla.", "দ্য মেরিডিয়ান পোস্ট একটি স্বাধীন নিউজরুম। আমরা যা যাচাই করতে পারি তাই প্রকাশ করি, ভুল হলে সংশোধন করি এবং সংবাদকে বিজ্ঞাপন থেকে আলাদা রাখি।

আমাদের প্রতিবেদকেরা ঢাকা ও দেশের নানা প্রান্তে কাজ করেন, এবং প্রতিটি খবর ইংরেজি ও বাংলায় প্রকাশিত হয়।"],
            'gallery' => ['Photo desk', 'ফটো ডেস্ক', 'Pictures from our reporting.', 'আমাদের প্রতিবেদনের ছবি।'],
            'team' => ['The newsroom', 'নিউজরুম', 'The editors and reporters behind the stories.', 'খবরের পেছনের সম্পাদক ও প্রতিবেদকেরা।'],
            'contact' => ['Contact the newsroom', 'নিউজরুমে যোগাযোগ', 'Send a tip, a correction or a question. We read everything.', 'তথ্য, সংশোধনী বা প্রশ্ন পাঠান। আমরা সবকিছু পড়ি।'],
        ];

        $order = 0;

        foreach ($copy as $key => [$title, $title2, $content, $content2]) {
            Section::query()->updateOrCreate(['key' => $key], [
                'title' => $title,
                'title_2nd' => $title2,
                'content' => $content,
                'content_2nd' => $content2,
                'sort_order' => $order += 10,
                'is_visible' => true,
            ]);
        }
    }
}
