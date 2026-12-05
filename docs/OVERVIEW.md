# Product overview

A ready-to-launch news website. Readers get a fast public site in two languages; the editors manage every story, picture and advertisement from a private admin area, with no developer needed for day-to-day work.

## At a glance

| Part | What it is | Who uses it |
|------|------------|-------------|
| **Public website (portal)** | The news site | Readers |
| **Admin area** | A private dashboard to run the newsroom | Writers, editors and the owner |
| **Backend (API)** | Stores the data, handles logins, sends emails | Works behind the scenes |

## What the client gets

- **A branded website** with their logo, favicon, colours, site name, contact details, desk hours and social links.
- **Two languages**: English plus one more of their choice (for example Bangla). Visitors switch language from the header; the second language has its own address (`/bn`).
- **An admin dashboard** to change all content without code, with an overview of what has been added and which messages are unread.
- **Staff accounts with roles**: the owner decides who can see and edit what (for example a writer who can only edit articles).
- **A contact inbox**: messages from the contact form arrive in the admin (and by email), can be read and marked as read.
- **Audience tools**: RSS feeds, a newsletter signup list with CSV export, moderated reader comments and three advertisement placements.
- **Ready for search engines**: page titles and descriptions, social-sharing previews, a sitemap and structured data are produced automatically.
- **Works on phones**, tablets and desktops, for both the website and the admin.
- **Secure by default**: protected logins, permission checks on every action, spam protection on the contact form, safe image uploads. Review results are in [SECURITY.md](SECURITY.md).
- **Optional demo content** so the site looks complete on day one, then replaced with the client's own content.

## Website sections and pages

Pages visitors see (every one in both languages):

| Page / section | What it shows |
|----------------|---------------|
| **Home** | Hero banner, about summary, team, gallery and contact call-to-action, each can be switched on or off |
| **About us** | The newsroom story and staff |
| **Gallery** | Photo gallery |
| **Team** | Staff profiles with photos |
| **News** | Front page, articles, categories, tags, author pages and search in both languages |
| **Contact** | Contact form, opening hours, map link, social links |
| **Privacy and Terms** | Legal pages |
| **Friendly 404** | A branded "page not found" that lists the latest stories |

## What the admin can manage

| Area | What the client can do |
|------|------------------------|
| **Settings** | Site name, logo, favicon, currency, contact details, hours, social links, in both languages |
| **Sections** | Show or hide homepage sections and drag them into the order they prefer |
| **Team** | Staff profiles and photos |
| **Gallery** | Upload many photos at once |
| **Newsroom** | Rich-text editor, cover image, categories, tags, authors, review and scheduling, revisions, homepage slots, SEO |
| **Contact messages** | Read, review and mark messages as read |
| **Audience** | Approve or reject comments, search and export newsletter subscribers, switch advertisement slots on and off |
| **Users and roles** | Invite staff, choose exactly what each role may do |
| **Menus** | Reorder what appears in the admin sidebar |
| **Profile** | Each user's own name and password |

Content changes appear on the public website straight away. Uploaded images are automatically converted to a light, fast format.

## Technology

| Layer | Technology |
|-------|------------|
| Public website | Next.js, Tailwind CSS |
| Admin area | React (Vite), Tailwind CSS, TipTap editor |
| Backend | Laravel (PHP) with OAuth 2 sign-in |
| Database | MariaDB |

Exact versions: [VERSIONS.md](VERSIONS.md).

## Making it theirs

The look (colours, logo, texts, images) is set from the admin. Adding a new language, changing the brand palette or adding new kinds of content is a small code change by a developer: see [CUSTOMIZE.md](CUSTOMIZE.md).

## More information

| Topic | Document |
|-------|----------|
| Customising the product | [CUSTOMIZE.md](CUSTOMIZE.md) |
| Updating a running site | [UPGRADE.md](UPGRADE.md) |
| Security, accessibility and performance results | [SECURITY.md](SECURITY.md) |
