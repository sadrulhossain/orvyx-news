import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { JsonLd } from '../../../../components/JsonLd'
import { Picture } from '../../../../components/Media'
import { ArticleGrid } from '../../../../components/news/ArticleCard'
import { Pagination, pageParam } from '../../../../components/news/Pagination'
import { getArticles, getAuthor, getSettings } from '../../../../lib/api'
import { fill, getMessages, isLocale, localePath } from '../../../../lib/i18n'
import { absolute, pageMetadata } from '../../../../lib/seo'

type Props = { params: Promise<{ locale: string; slug: string }>; searchParams: Promise<{ page?: string }> }

async function load(locale: string, slug: string) {
  if (!isLocale(locale) || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)) notFound()
  const author = await getAuthor(locale, slug)
  if (!author) notFound()

  return author
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params
  const [author, settings] = await Promise.all([load(locale, slug), getSettings(locale)])

  return pageMetadata({ locale, path: `/author/${author.slug}`, siteName: settings.site_name, title: author.name, description: author.bio ?? author.title, image: author.image?.url })
}

export default async function AuthorPage({ params, searchParams }: Props) {
  const { locale, slug } = await params
  const author = await load(locale, slug)
  const messages = getMessages(locale)
  const { articles, page, lastPage } = await getArticles(locale, { author: slug, page: pageParam((await searchParams).page) })
  const base = localePath(locale, `/author/${slug}`)
  const person = {
    '@context': 'https://schema.org',
    '@type': 'Person',
    name: author.name,
    jobTitle: author.title ?? undefined,
    description: author.bio ?? undefined,
    image: author.image?.url,
    url: absolute(base),
  }

  return (
    <div className="mx-auto max-w-6xl px-4 py-10 sm:py-14">
      <JsonLd data={person} />
      <header className="flex items-center gap-5">
        {author.image && <Picture image={author.image} alt="" sizes="96px" loading="eager" className="size-24 rounded-full object-cover" />}
        <div>
          <h1 className="font-display text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">{author.name}</h1>
          {author.title && <p className="text-ink-muted">{author.title}</p>}
        </div>
      </header>
      {author.bio && <p className="mt-4 max-w-3xl text-lg text-ink-muted">{author.bio}</p>}

      <h2 className="mt-10 mb-4 border-b-2 border-brand-600 pb-2 font-display text-xl font-extrabold">{fill(messages.news.authorStories, { name: author.name })}</h2>
      {articles.length === 0 ? <p className="text-ink-muted">{messages.news.empty}</p> : <ArticleGrid articles={articles} locale={locale} messages={messages} />}
      <Pagination page={page} lastPage={lastPage} messages={messages} href={(n) => (n > 1 ? `${base}?page=${n}` : base)} />
    </div>
  )
}
