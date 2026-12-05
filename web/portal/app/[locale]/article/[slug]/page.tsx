import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { AdSlot } from '../../../../components/AdSlot'
import { CommentSection } from '../../../../components/CommentSection'
import { JsonLd } from '../../../../components/JsonLd'
import { Picture } from '../../../../components/Media'
import { ArticleGrid, formatDate } from '../../../../components/news/ArticleCard'
import { MostRead } from '../../../../components/news/MostRead'
import { getAds, getArticle, getPopular, getSettings } from '../../../../lib/api'
import { fill, getMessages, isLocale, localePath } from '../../../../lib/i18n'
import { breadcrumbJsonLd, newsArticleJsonLd, pageMetadata } from '../../../../lib/seo'

type Props = { params: Promise<{ locale: string; slug: string }> }

async function load(locale: string, slug: string) {
  if (!isLocale(locale) || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)) notFound()
  const article = await getArticle(locale, slug)
  if (!article) notFound()

  return article
}

// Rendered on first request, then cached (ISR) until the content tag is revalidated.
export function generateStaticParams() {
  return []
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params
  const [article, settings] = await Promise.all([load(locale, slug), getSettings(locale)])

  return pageMetadata({
    locale,
    path: `/article/${article.slug}`,
    siteName: settings.site_name,
    title: article.seo_title || article.title,
    description: article.seo_description || article.summary,
    image: article.image?.url ?? settings.logo?.url,
    type: 'article',
    publishedTime: article.published_at,
    modifiedTime: article.updated_at,
  })
}

export default async function ArticlePage({ params }: Props) {
  const { locale, slug } = await params
  const [article, settings, ads, popular] = await Promise.all([load(locale, slug), getSettings(locale), getAds(locale).catch(() => []), getPopular(locale, 5)])
  const messages = getMessages(locale)
  const t = messages.news
  const published = formatDate(locale, article.published_at)
  const trail = [
    { name: settings.site_name, path: '/' },
    ...(article.category ? [{ name: article.category.name, path: `/category/${article.category.slug}` }] : []),
    { name: article.title, path: `/article/${article.slug}` },
  ]

  return (
    <div className="mx-auto max-w-3xl px-4 py-10 sm:py-14">
      <JsonLd data={newsArticleJsonLd(article, settings, locale)} />
      <JsonLd data={breadcrumbJsonLd(trail, locale)} />
      <article>
        <header>
          {article.category && (
            <Link href={localePath(locale, `/category/${article.category.slug}`)} className="font-semibold text-brand-700 hover:underline">
              {article.category.name}
            </Link>
          )}
          <h1 className="mt-2 font-display text-3xl leading-tight font-extrabold tracking-tight text-balance sm:text-5xl">{article.title}</h1>
          {article.summary && <p className="mt-4 text-xl text-ink-muted">{article.summary}</p>}
          <p className="mt-4 text-ink-muted">
            {article.author && (
              <Link href={localePath(locale, `/author/${article.author.slug}`)} className="font-semibold text-ink hover:underline">
                {fill(t.by, { name: article.author.name })}
              </Link>
            )}
            {article.author && published && ' · '}
            {published && <time dateTime={article.published_at ?? undefined}>{published}</time>}
          </p>
        </header>

        {article.image && (
          <figure className="mt-8">
            <Picture image={article.image} alt={article.image_caption ?? article.title} sizes="(min-width: 768px) 48rem, 100vw" loading="eager" className="aspect-[16/9] w-full rounded-lg object-cover" />
            {article.image_caption && <figcaption className="mt-2 text-sm text-ink-muted">{article.image_caption}</figcaption>}
          </figure>
        )}

        {/* The API sanitises `body` on every write (HtmlSanitizer allowlist), so it is rendered as HTML. */}
        {article.body && <div className="post-body mt-8 text-lg" dangerouslySetInnerHTML={{ __html: article.body }} />}

        <AdSlot ads={ads} slot="in_article" label={messages.audience.ad} className="mt-8" />

        {article.tags.length > 0 && (
          <footer className="mt-8">
            <h2 className="sr-only">{t.tags}</h2>
            <ul className="flex flex-wrap gap-2">
              {article.tags.map((tag) => (
                <li key={tag.id}>
                  <Link href={localePath(locale, `/tag/${tag.slug}`)} className="rounded-full border border-line px-3 py-1 text-sm hover:bg-brand-50">
                    #{tag.name}
                  </Link>
                </li>
              ))}
            </ul>
          </footer>
        )}

        {article.author?.bio && (
          <aside className="mt-10 rounded-lg border border-line bg-surface p-5">
            <p className="font-semibold">
              <Link href={localePath(locale, `/author/${article.author.slug}`)} className="hover:underline">
                {article.author.name}
              </Link>
              {article.author.title && <span className="font-normal text-ink-muted"> · {article.author.title}</span>}
            </p>
            <p className="mt-1 text-ink-muted">{article.author.bio}</p>
          </aside>
        )}
      </article>

      <CommentSection slug={article.slug} locale={locale} messages={messages.audience.comments} />

      {article.related && article.related.length > 0 && (
        <section aria-labelledby="related" className="mt-14">
          <h2 id="related" className="mb-4 border-b-2 border-brand-600 pb-2 font-display text-xl font-extrabold">
            {t.related}
          </h2>
          <ArticleGrid articles={article.related} locale={locale} messages={messages} />
        </section>
      )}

      <div className="mt-14">
        <MostRead articles={popular.filter((a) => a.id !== article.id)} locale={locale} messages={messages} id="most-read" headingClass="mb-4 border-b-2 border-brand-600 pb-2 font-display text-xl font-extrabold" />
      </div>
    </div>
  )
}
