import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { ArticleCard } from '../../../components/news/ArticleCard'
import { Pagination, pageParam } from '../../../components/news/Pagination'
import { SearchForm } from '../../../components/news/SearchForm'
import { getSettings, searchArticles } from '../../../lib/api'
import { fill, getMessages, isLocale, localePath } from '../../../lib/i18n'
import { pageMetadata } from '../../../lib/seo'

type Props = { params: Promise<{ locale: string }>; searchParams: Promise<{ q?: string; page?: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params
  if (!isLocale(locale)) return {}
  const settings = await getSettings(locale)

  // Result pages are not landing pages: keep them out of the index.
  return { ...pageMetadata({ locale, path: '/search', siteName: settings.site_name, title: getMessages(locale).news.searchTitle }), robots: { index: false, follow: true } }
}

export default async function SearchPage({ params, searchParams }: Props) {
  const { locale } = await params
  if (!isLocale(locale)) notFound()

  const messages = getMessages(locale)
  const t = messages.news
  const { q: raw, page: rawPage } = await searchParams
  const q = (raw ?? '').trim().slice(0, 100)
  const results = q.length >= 2 ? await searchArticles(locale, q, pageParam(rawPage)) : null

  return (
    <div className="mx-auto max-w-4xl px-4 py-10 sm:py-14">
      <h1 className="font-display text-3xl font-extrabold tracking-tight sm:text-4xl">{t.searchTitle}</h1>
      <SearchForm locale={locale} messages={messages} value={q} className="mt-6" />

      {q.length > 0 && q.length < 2 && <p className="mt-6 text-ink-muted">{t.searchShort}</p>}
      {results && (
        <>
          <p role="status" className="mt-6 text-ink-muted">
            {results.total === 0 ? fill(t.searchNone, { q }) : fill(t.searchResults, { count: String(results.total), q })}
          </p>
          <ul className="mt-2">
            {results.articles.map((a) => (
              <ArticleCard key={a.id} article={a} locale={locale} messages={messages} variant="row" />
            ))}
          </ul>
          <Pagination page={results.page} lastPage={results.lastPage} messages={messages} href={(n) => `${localePath(locale, '/search')}?q=${encodeURIComponent(q)}${n > 1 ? `&page=${n}` : ''}`} />
        </>
      )}
    </div>
  )
}
