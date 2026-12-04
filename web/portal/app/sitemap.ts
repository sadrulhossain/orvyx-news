import type { MetadataRoute } from 'next'
import { getArticles, getCategories, getSections, getTags } from '../lib/api'
import { defaultLocale, localePath, locales } from '../lib/i18n'
import { SECTION_PAGES } from '../lib/section-page'
import { absolute } from '../lib/seo'

/**
 * Every public page in every locale, each with its hreflang alternates. Pages that come from a section are listed only
 * while that section is visible. Built from the same cached, tagged fetches as the pages, so an admin edit refreshes it.
 */
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const sections = await getSections(defaultLocale)
  const [articles, categories, tags] = await Promise.all([allArticles(), getCategories(defaultLocale), getTags(defaultLocale)])

  const authors = [...new Map(articles.flatMap((a) => (a.author ? [[a.author.slug, a.author] as const] : []))).values()]

  const paths: { path: string; modified?: string }[] = [
    { path: '/' },
    ...sections.flatMap((s) => (SECTION_PAGES[s.key] ? [{ path: SECTION_PAGES[s.key]! }] : [])),
    { path: '/search' },
    ...categories.map((c) => ({ path: `/category/${c.slug}` })),
    ...tags.map((t) => ({ path: `/tag/${t.slug}` })),
    ...authors.map((a) => ({ path: `/author/${a.slug}` })),
    { path: '/contact' },
    { path: '/privacy' },
    { path: '/terms' },
    ...articles.map((p) => ({ path: `/article/${p.slug}`, modified: p.updated_at })),
  ]

  return paths.flatMap(({ path, modified }) =>
    locales.map((locale) => ({
      url: absolute(localePath(locale, path)),
      lastModified: modified ? new Date(modified) : undefined,
      alternates: { languages: Object.fromEntries(locales.map((code) => [code, absolute(localePath(code, path))])) },
    })),
  )
}

async function allArticles() {
  const first = await getArticles(defaultLocale)
  const rest = await Promise.all(Array.from({ length: Math.max(0, first.lastPage - 1) }, (_, i) => getArticles(defaultLocale, { page: i + 2 })))

  return [first, ...rest].flatMap((page) => page.articles)
}
