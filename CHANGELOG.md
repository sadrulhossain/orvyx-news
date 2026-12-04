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
