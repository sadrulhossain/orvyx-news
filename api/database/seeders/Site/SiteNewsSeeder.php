<?php

namespace Database\Seeders\Site;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\HomepageSlot;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample news: nested categories, tags, authors and articles in both languages (no cover images).
 * Every person, place and organisation is invented. Dates are relative to today so nothing looks stale.
 * Run by hand (see SiteSettingsSeeder); re-running updates the same rows.
 */
class SiteNewsSeeder extends Seeder
{
    public function run(): void
    {
        $categories = $this->categories();
        $tags = $this->tags();
        $authors = $this->authors();

        foreach ($this->articles() as $i => $a) {
            $article = Article::query()->updateOrCreate(['slug' => $a['slug']], [
                'category_id' => $categories[$a['category']]->id,
                'author_id' => $authors[$a['author']]->id,
                'title' => $a['title'],
                'title_2nd' => $a['title_2nd'] ?? null,
                'summary' => $a['summary'],
                'summary_2nd' => $a['summary_2nd'] ?? null,
                'body' => $this->html($a['body']),
                'body_2nd' => isset($a['body_2nd']) ? $this->html($a['body_2nd']) : null,
                'image_caption' => $a['caption'] ?? null,
                'status' => $a['status'] ?? ArticleStatus::Published,
                'published_at' => ($a['status'] ?? null) === ArticleStatus::Draft || ($a['status'] ?? null) === ArticleStatus::InReview
                    ? null
                    : $this->publishedAt($a['days'] ?? ($i + 1), $i),
                'is_featured' => $a['featured'] ?? false,
                'is_breaking' => $a['breaking'] ?? false,
                'seo_description' => $a['summary'],
            ]);

            // Views are not fillable on purpose; set them directly so most-read lists look natural.
            Article::query()->whereKey($article->id)->update(['view_count' => $a['views'] ?? 0]);
            $article->tags()->sync(collect($a['tags'])->map(fn (string $slug) => $tags[$slug]->id)->all());
        }

        $this->pinHomepage();
    }

    /** Fills the homepage slots from the demo articles: the breaking story leads, featured and most read follow. */
    private function pinHomepage(): void
    {
        $live = Article::query()->published()->orderByDesc('view_count')->get();
        $lead = $live->firstWhere('is_breaking', true) ?? $live->first();
        $rest = $live->reject(fn (Article $a) => $a->id === $lead?->id);

        $slots = [
            'lead' => collect([$lead])->filter(),
            'top_stories' => $rest->where('is_featured', true)->concat($rest->where('is_featured', false))->take(5),
            'editors_picks' => $rest->sortByDesc('published_at')->take(4),
        ];

        foreach ($slots as $slot => $articles) {
            HomepageSlot::query()->where('slot', $slot)->delete();

            foreach ($articles->values() as $i => $article) {
                HomepageSlot::query()->create(['slot' => $slot, 'position' => $i + 1, 'article_id' => $article->id]);
            }
        }
    }

    /** Days ago (negative = days ahead). Today's story is 30 minutes old so it is never accidentally in the future. */
    private function publishedAt(int $days, int $i): Carbon
    {
        return match (true) {
            $days === 0 => now()->subMinutes(30),
            $days > 0 => now()->subDays($days)->setTime(7 + $i % 12, ($i * 17) % 60),
            default => now()->addDays(-$days)->setTime(9, 0),
        };
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        $rows = [
            ['bangladesh', null, 'Bangladesh', 'বাংলাদেশ'],
            ['dhaka', 'bangladesh', 'Dhaka', 'ঢাকা'],
            ['chattogram', 'bangladesh', 'Chattogram', 'চট্টগ্রাম'],
            ['world', null, 'World', 'বিশ্ব'],
            ['business', null, 'Business', 'অর্থনীতি'],
            ['sports', null, 'Sports', 'খেলা'],
            ['technology', null, 'Technology', 'প্রযুক্তি'],
            ['entertainment', null, 'Entertainment', 'বিনোদন'],
            ['opinion', null, 'Opinion', 'মতামত'],
            ['lifestyle', null, 'Lifestyle', 'জীবনযাপন'],
        ];

        $made = [];

        foreach ($rows as $i => [$slug, $parent, $name, $name2]) {
            $made[$slug] = Category::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'name_2nd' => $name2,
                'parent_id' => $parent ? $made[$parent]->id : null,
                'sort_order' => ($i + 1) * 10,
            ]);
        }

        return $made;
    }

    /** @return array<string, Tag> */
    private function tags(): array
    {
        $rows = [
            'economy' => ['Economy', 'অর্থনীতি'], 'budget' => ['Budget', 'বাজেট'], 'education' => ['Education', 'শিক্ষা'],
            'health' => ['Health', 'স্বাস্থ্য'], 'climate' => ['Climate', 'জলবায়ু'], 'transport' => ['Transport', 'পরিবহন'],
            'cricket' => ['Cricket', 'ক্রিকেট'], 'football' => ['Football', 'ফুটবল'], 'startups' => ['Startups', 'স্টার্টআপ'],
            'ai' => ['AI', 'কৃত্রিম বুদ্ধিমত্তা'], 'film' => ['Film', 'চলচ্চিত্র'], 'music' => ['Music', 'সংগীত'],
            'food' => ['Food', 'খাবার'], 'travel' => ['Travel', 'ভ্রমণ'], 'agriculture' => ['Agriculture', 'কৃষি'],
        ];

        $made = [];

        foreach ($rows as $slug => [$name, $name2]) {
            $made[$slug] = Tag::query()->updateOrCreate(['slug' => $slug], ['name' => $name, 'name_2nd' => $name2]);
        }

        return $made;
    }

    /** @return array<string, Author> */
    private function authors(): array
    {
        $rows = [
            'nusrat-jahan' => ['Nusrat Jahan', 'নুসরাত জাহান', 'Senior reporter', 'জ্যেষ্ঠ প্রতিবেদক', 'Nusrat covers city governance and transport from the Dhaka desk.', 'নুসরাত ঢাকা ডেস্ক থেকে নগর প্রশাসন ও পরিবহন নিয়ে প্রতিবেদন করেন।'],
            'tanvir-rahman' => ['Tanvir Rahman', 'তানভীর রহমান', 'Business editor', 'অর্থনীতি সম্পাদক', 'Tanvir follows markets, trade and small business.', 'তানভীর বাজার, বাণিজ্য ও ক্ষুদ্র ব্যবসা অনুসরণ করেন।'],
            'farzana-akter' => ['Farzana Akter', 'ফারজানা আক্তার', 'Sports correspondent', 'ক্রীড়া প্রতিবেদক', 'Farzana reports on cricket and football at home and abroad.', 'ফারজানা দেশে-বিদেশে ক্রিকেট ও ফুটবল নিয়ে লেখেন।'],
            'imran-hossain' => ['Imran Hossain', 'ইমরান হোসেন', 'Technology writer', 'প্রযুক্তি লেখক', 'Imran writes about startups, software and the people who build them.', 'ইমরান স্টার্টআপ, সফটওয়্যার ও তার নির্মাতাদের নিয়ে লেখেন।'],
        ];

        $made = [];

        foreach ($rows as $slug => [$name, $name2, $title, $title2, $bio, $bio2]) {
            $made[$slug] = Author::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name, 'name_2nd' => $name2, 'title' => $title, 'title_2nd' => $title2, 'bio' => $bio, 'bio_2nd' => $bio2,
            ]);
        }

        return $made;
    }

    /** @param  list<string>  $paragraphs */
    private function html(array $paragraphs): string
    {
        return implode('', array_map(fn (string $p) => '<p>'.$p.'</p>', $paragraphs));
    }

    /** @return list<array<string, mixed>> */
    private function articles(): array
    {
        return [
            [
                'slug' => 'dhaka-river-ferry-service-extended', 'category' => 'dhaka', 'author' => 'nusrat-jahan', 'tags' => ['transport'],
                'title' => 'Riverside ferry service extended to three more Dhaka stops',
                'title_2nd' => 'ঢাকায় আরও তিনটি ঘাটে নদীপথের ফেরি সেবা সম্প্রসারণ',
                'summary' => 'Commuters on the western riverfront get a faster route into the city from Sunday.',
                'summary_2nd' => 'রোববার থেকে নদীর পশ্চিম তীরের যাত্রীরা শহরে দ্রুত পৌঁছানোর নতুন পথ পাবেন।',
                'body' => ['The city river transport authority said the ferry service will call at three additional landings from Sunday, cutting the trip from the western settlements to the old city to about 35 minutes.', 'Officials said four refurbished vessels will run every 20 minutes at peak hours. Fares stay at the current rate for the first three months.', 'Passenger groups welcomed the move but asked for safer boarding ramps and lighting at the new landings.'],
                'body_2nd' => ['নগর নদী পরিবহন কর্তৃপক্ষ জানিয়েছে, রোববার থেকে আরও তিনটি ঘাটে ফেরি থামবে। এতে পশ্চিম তীরের জনপদ থেকে পুরান ঢাকায় যেতে সময় লাগবে প্রায় ৩৫ মিনিট।', 'কর্মকর্তারা জানান, সংস্কার করা চারটি নৌযান ব্যস্ত সময়ে প্রতি ২০ মিনিটে চলবে। প্রথম তিন মাস ভাড়া অপরিবর্তিত থাকবে।', 'যাত্রী সংগঠনগুলো সিদ্ধান্তকে স্বাগত জানিয়ে নতুন ঘাটে নিরাপদ ওঠানামার ব্যবস্থা ও আলোর দাবি জানিয়েছে।'],
                'featured' => true, 'breaking' => true, 'views' => 4820, 'days' => 0,
            ],
            [
                'slug' => 'budget-proposal-small-business-loans', 'category' => 'business', 'author' => 'tanvir-rahman', 'tags' => ['economy', 'budget'],
                'title' => 'Budget proposal sets aside a larger pool for small business loans',
                'title_2nd' => 'ক্ষুদ্র ব্যবসার ঋণে বড় বরাদ্দ রাখার প্রস্তাব বাজেটে',
                'summary' => 'The finance ministry proposes a 22 percent rise in low-interest credit lines for firms with fewer than 50 staff.',
                'summary_2nd' => 'পঞ্চাশ জনের কম কর্মী থাকা প্রতিষ্ঠানের জন্য স্বল্প সুদের ঋণ ২২ শতাংশ বাড়ানোর প্রস্তাব অর্থ মন্ত্রণালয়ের।',
                'body' => ['The finance ministry has proposed raising the pool of low-interest credit for small firms by 22 percent in the coming fiscal year, according to a draft seen by this newsroom.', 'Economists said the move could help workshops and food processors that struggled to find working capital, but warned that banks must be pushed to lend beyond the capital.', 'The proposal will be debated in parliament next month.'],
                'body_2nd' => ['আগামী অর্থবছরে ক্ষুদ্র প্রতিষ্ঠানের স্বল্প সুদের ঋণের তহবিল ২২ শতাংশ বাড়ানোর প্রস্তাব করেছে অর্থ মন্ত্রণালয়। খসড়ার একটি কপি এই পত্রিকার হাতে এসেছে।', 'অর্থনীতিবিদরা বলছেন, কর্মশালা ও খাদ্য প্রক্রিয়াজাতকারীরা কার্যকরী মূলধন পেতে হিমশিম খাচ্ছিল; এতে সুবিধা হতে পারে। তবে ঢাকার বাইরেও ঋণ দিতে ব্যাংকগুলোকে চাপ দিতে হবে।', 'প্রস্তাবটি আগামী মাসে সংসদে আলোচিত হবে।'],
                'featured' => true, 'views' => 3615, 'days' => 1,
            ],
            [
                'slug' => 'national-team-wins-series-decider', 'category' => 'sports', 'author' => 'farzana-akter', 'tags' => ['cricket'],
                'title' => 'National side wins series decider by five wickets',
                'title_2nd' => 'সিরিজ নির্ধারণী ম্যাচে পাঁচ উইকেটের জয় জাতীয় দলের',
                'summary' => 'A calm unbeaten fifty from the captain sealed a chase of 238 with eleven balls to spare.',
                'summary_2nd' => 'অধিনায়কের অপরাজিত ঠান্ডা মাথার হাফ সেঞ্চুরিতে ১১ বল হাতে রেখে ২৩৮ রান তাড়া করে জয়।',
                'body' => ['The national side chased down 238 in front of a full house in Mirpur to take the series 2-1.', 'After a brisk start from the openers, the middle order kept the required rate under control, and the captain finished the job with an unbeaten 56.', 'The captain praised the bowlers for restricting the visitors in the last ten overs.'],
                'body_2nd' => ['পূর্ণ গ্যালারির সামনে মিরপুরে ২৩৮ রান তাড়া করে সিরিজ ২-১ ব্যবধানে জিতেছে জাতীয় দল।', 'ওপেনারদের দ্রুত সূচনার পর মাঝের সারি প্রয়োজনীয় রান রেট নিয়ন্ত্রণে রাখে। অধিনায়ক অপরাজিত ৫৬ রানে ম্যাচ শেষ করেন।', 'শেষ ১০ ওভারে প্রতিপক্ষকে আটকে রাখায় বোলারদের প্রশংসা করেছেন অধিনায়ক।'],
                'featured' => true, 'views' => 6210, 'days' => 2,
            ],
            [
                'slug' => 'coastal-flood-barriers-tested', 'category' => 'chattogram', 'author' => 'nusrat-jahan', 'tags' => ['climate'],
                'title' => 'New flood barriers on the Chattogram coast pass first high-tide test',
                'title_2nd' => 'চট্টগ্রাম উপকূলের নতুন বাঁধ প্রথম জোয়ারের পরীক্ষায় উত্তীর্ণ',
                'summary' => 'Engineers say the 4.2 km embankment held through the spring tide with no seepage.',
                'body' => ['Engineers inspecting the newly built embankment said it held through this week\'s spring tide without seepage.', 'Residents of three low-lying wards said water stayed out of their lanes for the first time in four monsoons.'],
                'views' => 1980, 'days' => 3,
            ],
            [
                'slug' => 'university-opens-ai-research-lab', 'category' => 'technology', 'author' => 'imran-hossain', 'tags' => ['ai', 'education'],
                'title' => 'Padma Valley University opens a Bangla language AI lab',
                'title_2nd' => 'পদ্মা ভ্যালি বিশ্ববিদ্যালয়ে বাংলা ভাষার এআই গবেষণাগার চালু',
                'summary' => 'The lab will build open datasets for Bangla speech and text, and train 60 students a year.',
                'summary_2nd' => 'গবেষণাগারটি বাংলা কথা ও লেখার উন্মুক্ত ডেটাসেট তৈরি করবে এবং বছরে ৬০ জন শিক্ষার্থীকে প্রশিক্ষণ দেবে।',
                'body' => ['Padma Valley University opened a research lab on Tuesday that will build open datasets for Bangla speech and text.', 'The lab plans to train 60 students a year and publish its tools under an open licence, its director said.'],
                'body_2nd' => ['মঙ্গলবার পদ্মা ভ্যালি বিশ্ববিদ্যালয়ে একটি গবেষণাগার চালু হয়েছে, যা বাংলা কথা ও লেখার উন্মুক্ত ডেটাসেট তৈরি করবে।', 'পরিচালক জানান, বছরে ৬০ জন শিক্ষার্থীকে প্রশিক্ষণ দেওয়া হবে এবং সরঞ্জামগুলো উন্মুক্ত লাইসেন্সে প্রকাশ করা হবে।'],
                'views' => 2740, 'days' => 4,
            ],
            [
                'slug' => 'startup-raises-seed-round-farm-logistics', 'category' => 'business', 'author' => 'imran-hossain', 'tags' => ['startups', 'agriculture'],
                'title' => 'Farm logistics startup raises seed round to cut vegetable waste',
                'summary' => 'The Rajshahi-based company says cold-chain pickups have cut spoilage for its farmers from 30 to 9 percent.',
                'body' => ['A Rajshahi-based logistics startup announced a seed round to expand its cold-chain pickups to ten more districts.', 'The company says vegetable spoilage among partner farmers fell from 30 percent to 9 percent over two seasons.'],
                'views' => 1430, 'days' => 5,
            ],
            [
                'slug' => 'monsoon-fever-cases-hospital-advice', 'category' => 'bangladesh', 'author' => 'nusrat-jahan', 'tags' => ['health'],
                'title' => 'Hospitals advise early testing as monsoon fever cases rise',
                'title_2nd' => 'বর্ষায় জ্বরের রোগী বাড়ছে, আগে পরীক্ষার পরামর্শ হাসপাতালগুলোর',
                'summary' => 'Doctors say patients who test within the first three days recover faster and avoid admission.',
                'body' => ['Several city hospitals reported a rise in fever cases this week and urged people to get tested within the first three days.', 'Doctors advised clearing standing water around homes and using nets at night.'],
                'body_2nd' => ['এ সপ্তাহে শহরের কয়েকটি হাসপাতালে জ্বরের রোগী বেড়েছে। প্রথম তিন দিনের মধ্যে পরীক্ষা করানোর আহ্বান জানিয়েছেন চিকিৎসকরা।', 'বাড়ির আশপাশে জমে থাকা পানি সরানো ও রাতে মশারি ব্যবহারের পরামর্শ দেওয়া হয়েছে।'],
                'views' => 3120, 'days' => 6,
            ],
            [
                'slug' => 'film-festival-opens-with-debut-drama', 'category' => 'entertainment', 'author' => 'farzana-akter', 'tags' => ['film', 'music'],
                'title' => 'Film festival opens with a debut drama set in a river town',
                'summary' => 'Twenty-two features from nine countries will screen over ten days.',
                'body' => ['The festival opened with a debut drama about two families in a river town.', 'Twenty-two features from nine countries will screen over ten days, with free matinees for students.'],
                'views' => 880, 'days' => 8,
            ],
            [
                'slug' => 'why-cities-need-night-buses', 'category' => 'opinion', 'author' => 'tanvir-rahman', 'tags' => ['transport', 'economy'],
                'title' => 'Opinion: Why Dhaka needs night buses more than another flyover',
                'title_2nd' => 'মতামত: নতুন উড়ালসড়কের চেয়ে ঢাকার রাতের বাস বেশি জরুরি',
                'summary' => 'Shift workers, nurses and delivery riders have no safe way home after 10 pm.',
                'body' => ['Every night, thousands of shift workers, nurses and delivery riders finish work after the last reliable bus has gone.', 'A modest night network on five corridors would cost a fraction of a flyover and serve people the city depends on.'],
                'body_2nd' => ['প্রতি রাতে হাজার হাজার শিফট কর্মী, নার্স ও ডেলিভারি রাইডার শেষ নির্ভরযোগ্য বাস চলে যাওয়ার পর কাজ শেষ করেন।', 'পাঁচটি করিডোরে সীমিত রাতের বাস নেটওয়ার্ক একটি উড়ালসড়কের চেয়ে অনেক কম খরচে শহরের এই মানুষগুলোর সেবা দিতে পারে।'],
                'views' => 2290, 'days' => 9,
            ],
            [
                'slug' => 'street-food-trail-old-dhaka', 'category' => 'lifestyle', 'author' => 'farzana-akter', 'tags' => ['food', 'travel'],
                'title' => 'A morning food trail through the lanes of old Dhaka',
                'summary' => 'Six stalls, one walking route and what to order at each.',
                'body' => ['Start early: the best stalls in old Dhaka sell out by nine.', 'This route covers six stalls within a ten-minute walk, from fresh bread to sweet yoghurt.'],
                'views' => 1710, 'days' => 11,
            ],
            [
                'slug' => 'regional-football-league-preview', 'category' => 'sports', 'author' => 'farzana-akter', 'tags' => ['football'],
                'title' => 'Regional football league kicks off with a new youth quota',
                'summary' => 'Every squad must now field at least three players under 20.',
                'body' => ['The regional league begins this weekend with a new rule: every squad must field at least three players under 20.', 'Coaches are split, but academies say the rule gives young players a path into senior football.'],
                'views' => 760, 'days' => 14,
            ],
            [
                'slug' => 'global-shipping-rates-ease', 'category' => 'world', 'author' => 'tanvir-rahman', 'tags' => ['economy'],
                'title' => 'Global container shipping rates ease for a third month',
                'summary' => 'Importers expect lower freight costs on garment inputs by next quarter.',
                'body' => ['Container freight rates on major routes fell for a third straight month, according to industry data.', 'Importers of garment inputs said they expect lower costs to reach factory floors by next quarter.'],
                'views' => 540, 'days' => 18,
            ],
            // Not live yet: a scheduled story, one in review and one draft, so editors' lists look real.
            [
                'slug' => 'metro-line-extension-opening-date', 'category' => 'dhaka', 'author' => 'nusrat-jahan', 'tags' => ['transport'],
                'title' => 'Metro line extension to open next week, officials say',
                'summary' => 'Trial runs finished over the weekend; fares will be announced on opening day.',
                'body' => ['Officials said trial runs on the new stations finished over the weekend and the extension will open to passengers next week.'],
                'status' => ArticleStatus::Scheduled, 'days' => -6, 'views' => 0,
            ],
            [
                'slug' => 'school-meal-programme-expands', 'category' => 'bangladesh', 'author' => 'nusrat-jahan', 'tags' => ['education', 'health'],
                'title' => 'School meal programme to reach 12 more districts',
                'summary' => 'A review copy awaiting the education editor.',
                'body' => ['The government plans to extend the school meal programme to twelve more districts next term.'],
                'status' => ArticleStatus::InReview, 'views' => 0,
            ],
            [
                'slug' => 'draft-budget-explainer', 'category' => 'business', 'author' => 'tanvir-rahman', 'tags' => ['budget'],
                'title' => 'Explainer: what the budget means for your household',
                'summary' => 'Work in progress.',
                'body' => ['Notes for the explainer: taxes, fuel, food prices and loans.'],
                'status' => ArticleStatus::Draft, 'views' => 0,
            ],
        ];
    }
}
