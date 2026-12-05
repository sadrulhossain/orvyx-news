import { notFound } from 'next/navigation'
import { getArticles, getSettings } from '../../../lib/api'
import { rssFeed, rssResponse } from '../../../lib/feed'
import { isLocale } from '../../../lib/i18n'

export const revalidate = 3600

/** RSS 2.0 feed of the newest stories in this language (the API's cache tags refresh it on edits). */
export async function GET(_request: Request, { params }: { params: Promise<{ locale: string }> }) {
  const { locale } = await params
  if (!isLocale(locale)) notFound()

  const [settings, { articles }] = await Promise.all([getSettings(locale), getArticles(locale)])

  return rssResponse(rssFeed({ title: settings.site_name, description: settings.tagline ?? settings.site_name, path: '/', selfPath: '/feed.xml', locale, articles }))
}
