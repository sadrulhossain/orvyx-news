import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { ArticleGrid } from '../../../../components/news/ArticleCard'
import { Pagination, pageParam } from '../../../../components/news/Pagination'
import { getArticles, getSettings, getTags } from '../../../../lib/api'
import { fill, getMessages, isLocale, localePath } from '../../../../lib/i18n'
import { pageMetadata } from '../../../../lib/seo'

type Props = { params: Promise<{ locale: string; slug: string }>; searchParams: Promise<{ page?: string }> }

async function load(locale: string, slug: string) {
  if (!isLocale(locale) || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)) notFound()
  // The public list holds only tags with a live article, so a tag with none is a 404.
  const tag = (await getTags(locale)).find((t) => t.slug === slug)
  if (!tag) notFound()

  return tag
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params
  const [tag, settings] = await Promise.all([load(locale, slug), getSettings(locale)])

  return pageMetadata({ locale, path: `/tag/${tag.slug}`, siteName: settings.site_name, title: `#${tag.name}`, description: settings.tagline })
}

export default async function TagPage({ params, searchParams }: Props) {
  const { locale, slug } = await params
  const tag = await load(locale, slug)
  const messages = getMessages(locale)
  const { articles, page, lastPage } = await getArticles(locale, { tag: slug, page: pageParam((await searchParams).page) })
  const base = localePath(locale, `/tag/${slug}`)

  return (
    <div className="mx-auto max-w-6xl px-4 py-10 sm:py-14">
      <h1 className="font-display text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">{fill(messages.news.tagStories, { name: tag.name })}</h1>
      <div className="mt-8">
        {articles.length === 0 ? <p className="text-ink-muted">{messages.news.empty}</p> : <ArticleGrid articles={articles} locale={locale} messages={messages} />}
      </div>
      <Pagination page={page} lastPage={lastPage} messages={messages} href={(n) => (n > 1 ? `${base}?page=${n}` : base)} />
    </div>
  )
}
