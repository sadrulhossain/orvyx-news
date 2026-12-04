# Changelog

Format: [Keep a Changelog](https://keepachangelog.com), versions follow [SemVer](https://semver.org).
Each entry lists new environment variables and seeders to run, because upgrades need them (see docs/UPGRADE.md).

## [Unreleased]

### Phase NP0: fork and rename
- Renamed the stack to Orvyx News: project name, containers, database, package scope (`@orvyx-news/*`) and images (`orvyx-news-api:local`, `orvyx-news-api:prod`, `orvyx-news-web:prod`, `orvyx-news-nginx:prod`).
- Host ports moved to the 36xxx block (`NGINX_HTTP_PORT=36080`, `MARIADB_PORT=36306`, Mailpit `36025`/`36026`, dev servers `36300`/`36301`).
- Removed the pricing, services, testimonials and FAQ modules from the API, admin and portal (list in docs/TRIM.md).

### Phase NP1: articles and taxonomy API
- Blog posts became articles (status draft, in review, published, scheduled; featured and breaking flags; view count; cover caption; SEO fields; both languages) with revisions of every title or body change.
- New: nested categories, tags, author profiles. Public endpoints: latest (filter by category, tag, author, featured, breaking), most read, full-text search, article detail with related stories, tags, authors.
- New permissions `articles.*`, `tags.*`, `authors.*` (replace `posts.*`); run `php artisan db:seed` after migrating. Demo news: `php artisan db:seed --class="Database\Seeders\Site\SiteDataSeeder"`.
- `LOCALE_SUPPORTED` defaults to `en,bn`.

### Phase NP2: newsroom admin
- Article list with search, status, category and author filters and a bulk status action; a full-page editor (both languages, rich text, cover image, tags, SEO, scheduling, revision history with restore); tags and authors screens; nested categories.
- New roles `writer` and `editor` (plus `admin`) and the permission `articles.publish`; run `php artisan db:seed` after migrating.
- Homepage manager: lead story, top stories and editor's picks, served at `GET /v1/public/homepage`.

### Phase NP3: reader portal
- New front page, article, category, tag, author and search pages in both languages; header with top categories and search; sitemap lists every article, category, tag and author.
- `NewsArticle`, breadcrumb, website and person structured data; Open Graph for articles.
- `/blog` is gone (404). Demo news now also pins the homepage slots.
- Fixed `{placeholder}` replacement in portal messages.
