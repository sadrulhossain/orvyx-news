# Trim (Phase NP0)

Modules removed from the inherited code: **pricing, services, testimonials, FAQ**. Kept: blog (becomes articles in NP1), about, contact, team, gallery, hero, sections, settings, users, roles, menus.
Inherited migrations are edited in place, so a fresh database holds only this product's tables.

## API (`api/`)

- Controllers: `Faq`, `Pricing`, `Service`, `ServiceImage`, `Testimonial`, `TestimonialImage`.
- Requests: `StoreFaq`, `UpdateFaq`, `StorePricing`, `UpdatePricing`, `StoreService`, `UpdateService`, `StoreServiceImage`, `StoreTestimonial`, `UpdateTestimonial`, `StoreTestimonialImage`.
- Resources: `FaqResource`, `PricingResource`, `ServiceResource`, `TestimonialResource`.
- Models and policies: `Faq`, `Pricing`, `Service`, `Testimonial`.
- Migrations: `create_faqs_table`, `create_services_table`, `create_testimonials_table`, `create_pricings_table`.
- Seeders: `FaqsModuleSeeder`, `PricingModuleSeeder`, `ServicesModuleSeeder`, `TestimonialsModuleSeeder`, `Site/SiteFaqsSeeder`, `Site/SitePricingSeeder`, `Site/SiteServicesSeeder`, `Site/SiteTestimonialsSeeder`.
- Tests: `FaqsTest`, `PricingTest`, `ServicesTest`, `TestimonialsTest`.
- Edited: `routes/api.php` (public and admin routes), `AppServiceProvider` (observers), `DashboardController` (counts), `DatabaseSeeder`, `Site/SiteDataSeeder`, `SectionsModuleSeeder` and `Site/SiteSectionsSeeder` (section keys `services`, `pricing`, `testimonials`, `faq`), and the remaining tests that name these modules.

## Admin (`web/admin`)

- Module configs `faqs`, `pricing`, `services`, `testimonials` in `src/modules.tsx`; their dashboard tiles in `src/pages/Dashboard.tsx`.
- Tests and e2e that name them are repointed to modules that stay (`team`, `gallery`).

## Portal (`web/portal`)

- Pages: `/faq`, `/pricing`, `/services`, `/services/[id]`; component `PricingPlans`.
- Section views `Services`, `PricingView`, `Testimonials`, `Faqs`; API helpers and types in `lib/api.ts`; sitemap entries; message keys for these pages in `messages/*.json`.

## Shared (`packages/`)

- `packages/api-types/openapi.json` and `src/schema.d.ts`: regenerated without the removed endpoints and schemas (`pnpm generate:types`, needs the running API).

## Kept on purpose

- `settings.currency` and `currency_symbol`: the site shows money (BDT) in later phases.
- The `services` key in `config/services.php` is Laravel's third-party credentials file, unrelated to the removed module.
