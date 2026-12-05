import type { Metadata } from 'next'
import type { Article, Settings } from './api'
import { defaultLocale, localePath, locales } from './i18n'

/** Public origin of the portal, for canonical URLs, Open Graph, the sitemap and JSON-LD. Set SITE_URL in production. */
export function siteUrl(): string {
  return (process.env.SITE_URL ?? 'http://localhost:3000').replace(/\/+$/, '')
}

export const absolute = (path: string): string => `${siteUrl()}${path}`

/** Canonical plus one hreflang per locale (and x-default) for the same page. Paths are unprefixed ("/article/slug"). */
export function alternates(locale: string, path: string): NonNullable<Metadata['alternates']> {
  return {
    canonical: localePath(locale, path),
    languages: { ...Object.fromEntries(locales.map((code) => [code, localePath(code, path)])), 'x-default': localePath(defaultLocale, path) },
    // Feed discovery for readers and aggregators (explicit prefix: dotted paths skip the locale proxy).
    types: { 'application/rss+xml': `/${locale}/feed.xml` },
  }
}

interface PageMeta {
  locale: string
  path: string
  siteName: string
  title?: string
  description?: string | null
  image?: string | null
  type?: 'website' | 'article'
  publishedTime?: string | null
  modifiedTime?: string | null
}

/**
 * Metadata for one page: title and description, canonical and hreflang, Open Graph and Twitter card.
 * `title` is the page's own part; the layout's template appends the site name. Without it the layout default applies.
 */
export function pageMetadata({ locale, path, siteName, title, description, image, type = 'website', publishedTime, modifiedTime }: PageMeta): Metadata {
  const text = description?.trim().slice(0, 200) || undefined

  return {
    ...(title ? { title } : {}),
    description: text,
    alternates: alternates(locale, path),
    openGraph: {
      type,
      siteName,
      locale,
      title: title ?? siteName,
      description: text,
      url: localePath(locale, path),
      images: image ? [{ url: image }] : undefined,
      ...(type === 'article' ? { publishedTime: publishedTime ?? undefined, modifiedTime: modifiedTime ?? undefined } : {}),
    },
    twitter: { card: image ? 'summary_large_image' : 'summary', title: title ?? siteName, description: text, images: image ? [image] : undefined },
  }
}

const DAY_IRI: Record<string, string> = {
  mon: 'Monday',
  tue: 'Tuesday',
  wed: 'Wednesday',
  thu: 'Thursday',
  fri: 'Friday',
  sat: 'Saturday',
  sun: 'Sunday',
}

/** schema.org LocalBusiness from public settings; empty fields are left out. */
export function localBusinessJsonLd(settings: Settings, locale: string): Record<string, unknown> {
  const opening = Object.entries(settings.hours ?? {})
    .filter(([day, entry]) => DAY_IRI[day] && !entry.closed && entry.open && entry.close)
    .map(([day, entry]) => ({ '@type': 'OpeningHoursSpecification', dayOfWeek: DAY_IRI[day], opens: entry.open, closes: entry.close }))
  const sameAs = Object.values(settings.social_links ?? {}).filter((url): url is string => Boolean(url))

  return clean({
    '@context': 'https://schema.org',
    '@type': 'LocalBusiness',
    name: settings.site_name,
    description: settings.tagline,
    url: absolute(localePath(locale)),
    telephone: settings.phone,
    email: settings.email,
    address: settings.address ? { '@type': 'PostalAddress', streetAddress: settings.address } : undefined,
    openingHoursSpecification: opening.length ? opening : undefined,
    sameAs: sameAs.length ? sameAs : undefined,
  })
}

/** schema.org NewsArticle; a named author gets a Person with their page, the site is the publisher. */
export function newsArticleJsonLd(article: Article, settings: Settings, locale: string): Record<string, unknown> {
  const url = absolute(localePath(locale, `/article/${article.slug}`))
  const publisher = { '@type': 'Organization', name: settings.site_name, url: absolute(localePath(locale)), logo: settings.logo ? { '@type': 'ImageObject', url: settings.logo.url } : undefined }

  return clean({
    '@context': 'https://schema.org',
    '@type': 'NewsArticle',
    headline: article.title.slice(0, 110),
    description: article.seo_description || article.summary,
    image: article.image ? [article.image.url] : undefined,
    datePublished: article.published_at ?? article.updated_at,
    dateModified: article.updated_at,
    inLanguage: locale,
    mainEntityOfPage: { '@type': 'WebPage', '@id': url },
    url,
    articleSection: article.category?.name,
    keywords: article.tags.length ? article.tags.map((t) => t.name).join(', ') : undefined,
    isAccessibleForFree: true,
    author: article.author
      ? { '@type': 'Person', name: article.author.name, url: absolute(localePath(locale, `/author/${article.author.slug}`)) }
      : { '@type': 'Organization', name: settings.site_name },
    publisher,
  })
}

/** schema.org BreadcrumbList for `trail` (name + unprefixed path), ending at the current page. */
export function breadcrumbJsonLd(trail: { name: string; path: string }[], locale: string): Record<string, unknown> {
  return {
    '@context': 'https://schema.org',
    '@type': 'BreadcrumbList',
    itemListElement: trail.map((item, i) => ({ '@type': 'ListItem', position: i + 1, name: item.name, item: absolute(localePath(locale, item.path)) })),
  }
}

/** schema.org WebSite with a search action, for the homepage. */
export function websiteJsonLd(settings: Settings, locale: string): Record<string, unknown> {
  return clean({
    '@context': 'https://schema.org',
    '@type': 'WebSite',
    name: settings.site_name,
    description: settings.tagline,
    url: absolute(localePath(locale)),
    inLanguage: locale,
    potentialAction: { '@type': 'SearchAction', target: `${absolute(localePath(locale, '/search'))}?q={search_term_string}`, 'query-input': 'required name=search_term_string' },
  })
}

/** Drops undefined and null values, recursively through plain objects. */
function clean(value: Record<string, unknown>): Record<string, unknown> {
  return Object.fromEntries(
    Object.entries(value)
      .filter(([, v]) => v !== undefined && v !== null && v !== '')
      .map(([key, v]) => [key, v && typeof v === 'object' && !Array.isArray(v) ? clean(v as Record<string, unknown>) : v]),
  )
}
