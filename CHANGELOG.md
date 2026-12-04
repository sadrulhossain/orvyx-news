# Changelog

Format: [Keep a Changelog](https://keepachangelog.com), versions follow [SemVer](https://semver.org).
Each entry lists new environment variables and seeders to run, because upgrades need them (see docs/UPGRADE.md).

## [Unreleased]

### Phase NP0: fork and rename
- Renamed the stack to Orvyx News: project name, containers, database, package scope (`@orvyx-news/*`) and images (`orvyx-news-api:local`, `orvyx-news-api:prod`, `orvyx-news-web:prod`, `orvyx-news-nginx:prod`).
- Host ports moved to the 36xxx block (`NGINX_HTTP_PORT=36080`, `MARIADB_PORT=36306`, Mailpit `36025`/`36026`, dev servers `36300`/`36301`).
- Removed the pricing, services, testimonials and FAQ modules from the API, admin and portal (list in docs/TRIM.md).
