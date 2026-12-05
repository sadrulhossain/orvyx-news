import { notFound } from 'next/navigation'
import { getArticles, getCategories, getSettings } from '../../../../../lib/api'
import { rssFeed, rssResponse } from '../../../../../lib/feed'
import { isLocale } from '../../../../../lib/i18n'

export const revalidate = 3600

/** RSS 2.0 feed of one category (sub-categories included). */
export async function GET(_request: Request, { params }: { params: Promise<{ locale: string; slug: string }> }) {
  const { locale, slug } = await params
  if (!isLocale(locale) || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)) notFound()

  const category = (await getCategories(locale)).find((c) => c.slug === slug)
  if (!category) notFound()

  const [settings, { articles }] = await Promise.all([getSettings(locale), getArticles(locale, { category: slug })])

  return rssResponse(
    rssFeed({ title: `${category.name} | ${settings.site_name}`, description: settings.tagline ?? settings.site_name, path: `/category/${slug}`, selfPath: `/category/${slug}/feed.xml`, locale, articles }),
  )
}
