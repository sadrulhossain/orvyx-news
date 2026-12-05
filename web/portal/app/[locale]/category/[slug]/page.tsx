import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { JsonLd } from '../../../../components/JsonLd'
import { ArticleGrid } from '../../../../components/news/ArticleCard'
import { Pagination, pageParam } from '../../../../components/news/Pagination'
import { getArticles, getCategories, getSettings } from '../../../../lib/api'
import { fill, getMessages, isLocale, localePath } from '../../../../lib/i18n'
import { breadcrumbJsonLd, pageMetadata } from '../../../../lib/seo'

type Props = { params: Promise<{ locale: string; slug: string }>; searchParams: Promise<{ page?: string }> }

async function load(locale: string, slug: string) {
  if (!isLocale(locale) || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)) notFound()
  const categories = await getCategories(locale)
  const category = categories.find((c) => c.slug === slug)
  if (!category) notFound()

  return { category, children: categories.filter((c) => c.parent_id === category.id), parent: categories.find((c) => c.id === category.parent_id) }
}

export async function generateMetadata({ params, searchParams }: Props): Promise<Metadata> {
  const { locale, slug } = await params
  const [{ category }, settings, page] = await Promise.all([load(locale, slug), getSettings(locale), searchParams.then((q) => pageParam(q.page))])

  // Later pages canonicalise to the first: they are views of one list.
  return pageMetadata({ locale, path: `/category/${category.slug}`, siteName: settings.site_name, title: `${category.name}${page > 1 ? ` (${page})` : ''}`, description: settings.tagline })
}

export default async function CategoryPage({ params, searchParams }: Props) {
  const { locale, slug } = await params
  const [{ category, children, parent }, settings] = await Promise.all([load(locale, slug), getSettings(locale)])
  const messages = getMessages(locale)
  const t = messages.news
  const { articles, page, lastPage } = await getArticles(locale, { category: slug, page: pageParam((await searchParams).page) })
  const base = localePath(locale, `/category/${slug}`)
  const trail = [
    { name: settings.site_name, path: '/' },
    ...(parent ? [{ name: parent.name, path: `/category/${parent.slug}` }] : []),
    { name: category.name, path: `/category/${slug}` },
  ]

  return (
    <div className="mx-auto max-w-6xl px-4 py-10 sm:py-14">
      <JsonLd data={breadcrumbJsonLd(trail, locale)} />
      <h1 className="font-display text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">{category.name}</h1>
      <p className="mt-2">
        <a href={`/${locale}/category/${slug}/feed.xml`} className="text-sm font-semibold text-brand-700 hover:underline">
          {fill(messages.audience.feed.category, { name: category.name })}
        </a>
      </p>

      {children.length > 0 && (
        <nav aria-label={t.subcategories} className="mt-4 flex flex-wrap gap-2">
          {children.map((c) => (
            <Link key={c.id} href={localePath(locale, `/category/${c.slug}`)} className="rounded-full border border-line px-4 py-1.5 hover:bg-brand-50">
              {c.name}
            </Link>
          ))}
        </nav>
      )}

      <div className="mt-8">
        {articles.length === 0 ? <p className="text-ink-muted">{t.empty}</p> : <ArticleGrid articles={articles} locale={locale} messages={messages} />}
      </div>
      <Pagination page={page} lastPage={lastPage} messages={messages} href={(n) => (n > 1 ? `${base}?page=${n}` : base)} />
    </div>
  )
}
