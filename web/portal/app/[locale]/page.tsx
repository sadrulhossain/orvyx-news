import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { JsonLd } from '../../components/JsonLd'
import { ArticleCard, ArticleGrid } from '../../components/news/ArticleCard'
import { getArticles, getCategories, getHomepage, getPopular, getSettings, type Article, type Category } from '../../lib/api'
import { fill, getMessages, isLocale, localePath } from '../../lib/i18n'
import { pageMetadata, websiteJsonLd } from '../../lib/seo'
import Link from 'next/link'

type Props = { params: Promise<{ locale: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params
  if (!isLocale(locale)) return {}
  const settings = await getSettings(locale)

  // No title: the layout's default (site name | tagline) applies.
  return pageMetadata({ locale, path: '/', siteName: settings.site_name, description: settings.tagline })
}

const heading = 'mb-4 border-b-2 border-brand-600 pb-2 font-display text-xl font-extrabold'

/** Articles of `list` that are not in `shown`, so the front page never repeats a story. */
const fresh = (list: Article[], shown: Set<number>) => list.filter((a) => !shown.has(a.id))

export default async function Home({ params }: Props) {
  const { locale } = await params
  if (!isLocale(locale)) notFound()

  const messages = getMessages(locale)
  const t = messages.news
  const [settings, slots, latest, breaking, popular, categories] = await Promise.all([
    getSettings(locale),
    getHomepage(locale),
    getArticles(locale),
    getArticles(locale, { breaking: true }),
    getPopular(locale, 5),
    getCategories(locale),
  ])

  // The editors' slots win; an empty slot falls back to the newest stories so the page is never bare.
  const slot = (key: string) => slots.find((s) => s.key === key)?.articles ?? []
  const shown = new Set<number>()
  const take = (list: Article[], count: number) => {
    const picked = fresh(list, shown).slice(0, count)
    picked.forEach((a) => shown.add(a.id))

    return picked
  }
  const lead = take([...slot('lead'), ...latest.articles], 1)[0]
  const top = take([...slot('top_stories'), ...latest.articles], 4)
  const picks = take([...slot('editors_picks'), ...latest.articles], 3)
  const more = take(latest.articles, 6)

  // Three top-level sections, each with its newest stories not already on the page.
  const sections: { category: Category; articles: Article[] }[] = await Promise.all(
    categories
      .filter((c) => c.parent_id === null)
      .slice(0, 3)
      .map(async (category) => ({ category, articles: (await getArticles(locale, { category: category.slug })).articles })),
  )

  return (
    <div className="mx-auto max-w-6xl px-4 py-8 sm:py-10">
      <JsonLd data={websiteJsonLd(settings, locale)} />
      <h1 className="sr-only">{settings.site_name}</h1>

      {breaking.articles.length > 0 && (
        <aside aria-label={t.breaking} className="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 rounded-md border border-danger/30 bg-danger/5 px-4 py-2">
          <strong className="text-sm tracking-wide text-danger uppercase">{t.breaking}</strong>
          {breaking.articles.slice(0, 3).map((a) => (
            <Link key={a.id} href={localePath(locale, `/article/${a.slug}`)} className="font-medium hover:underline">
              {a.title}
            </Link>
          ))}
        </aside>
      )}

      {!lead ? (
        <p className="text-ink-muted">{t.empty}</p>
      ) : (
        <div className="grid gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
          <div className="space-y-8">
            <ArticleCard article={lead} locale={locale} messages={messages} variant="lead" priority />
            {top.length > 0 && (
              <section aria-labelledby="top-stories">
                <h2 id="top-stories" className={heading}>
                  {t.topStories}
                </h2>
                <ArticleGrid articles={top} locale={locale} messages={messages} />
              </section>
            )}
          </div>

          <aside className="space-y-8">
            <section aria-labelledby="most-read">
              <h2 id="most-read" className={heading}>
                {t.mostRead}
              </h2>
              <ol>
                {popular.map((a, i) => (
                  <ArticleCard key={a.id} article={a} locale={locale} messages={messages} variant="compact" rank={i + 1} />
                ))}
              </ol>
            </section>
            {picks.length > 0 && (
              <section aria-labelledby="picks">
                <h2 id="picks" className={heading}>
                  {t.editorsPicks}
                </h2>
                <ul>
                  {picks.map((a) => (
                    <ArticleCard key={a.id} article={a} locale={locale} messages={messages} variant="row" />
                  ))}
                </ul>
              </section>
            )}
          </aside>
        </div>
      )}

      {more.length > 0 && (
        <section aria-labelledby="latest" className="mt-12">
          <h2 id="latest" className={heading}>
            {t.latest}
          </h2>
          <ArticleGrid articles={more} locale={locale} messages={messages} />
        </section>
      )}

      {sections
        .filter((s) => s.articles.length > 0)
        .map(({ category, articles }) => (
          <section key={category.id} aria-labelledby={`cat-${category.slug}`} className="mt-12">
            <h2 id={`cat-${category.slug}`} className={`${heading} flex items-baseline justify-between`}>
              <span>{fill(t.moreIn, { name: category.name })}</span>
              <Link href={localePath(locale, `/category/${category.slug}`)} className="text-sm font-semibold text-brand-700 hover:underline">
                {t.allStories} <span aria-hidden="true">→</span>
              </Link>
            </h2>
            <ul>
              {articles.slice(0, 3).map((a) => (
                <ArticleCard key={a.id} article={a} locale={locale} messages={messages} variant="row" />
              ))}
            </ul>
          </section>
        ))}
    </div>
  )
}
