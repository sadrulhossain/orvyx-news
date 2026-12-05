import type { Article } from './api'
import { localePath } from './i18n'
import { absolute as abs } from './seo'

const absolute = (locale: string, path: string) => abs(localePath(locale, path))

/** Escapes text for XML. Control characters that XML forbids are dropped. */
export function xml(value: string | null | undefined): string {
  return (value ?? '')
    .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&apos;')
}

interface FeedOptions {
  title: string
  description: string
  /** Portal path of the page the feed mirrors ("/" or "/category/x"). */
  path: string
  /** Portal path of the feed itself. */
  selfPath: string
  locale: string
  articles: Article[]
}

/** An RSS 2.0 document: the newest stories with title, link, summary, category and publication time. */
export function rssFeed({ title, description, path, selfPath, locale, articles }: FeedOptions): string {
  const items = articles
    .map((a) => {
      const link = absolute(locale, `/article/${a.slug}`)

      return [
        '<item>',
        `<title>${xml(a.title)}</title>`,
        `<link>${xml(link)}</link>`,
        `<guid isPermaLink="true">${xml(link)}</guid>`,
        a.published_at ? `<pubDate>${new Date(a.published_at).toUTCString()}</pubDate>` : '',
        a.category ? `<category>${xml(a.category.name)}</category>` : '',
        a.author ? `<dc:creator>${xml(a.author.name)}</dc:creator>` : '',
        `<description>${xml(a.summary)}</description>`,
        a.image ? `<enclosure url="${xml(a.image.url)}" type="${a.image.url.endsWith('.png') ? 'image/png' : a.image.url.endsWith('.webp') ? 'image/webp' : 'image/jpeg'}" length="0"/>` : '',
        '</item>',
      ]
        .filter(Boolean)
        .join('')
    })
    .join('')

  return (
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel>' +
    `<title>${xml(title)}</title><link>${xml(absolute(locale, path))}</link><description>${xml(description)}</description>` +
    `<language>${xml(locale)}</language><atom:link href="${xml(absolute(locale, selfPath))}" rel="self" type="application/rss+xml"/>` +
    (articles[0]?.published_at ? `<lastBuildDate>${new Date(articles[0].published_at).toUTCString()}</lastBuildDate>` : '') +
    items +
    '</channel></rss>'
  )
}

export const rssResponse = (body: string) => new Response(body, { headers: { 'Content-Type': 'application/rss+xml; charset=utf-8', 'Cache-Control': 'public, s-maxage=3600, stale-while-revalidate=600' } })
