import Link from 'next/link'
import type { Article } from '../../lib/api'
import { fill, localePath, type Messages } from '../../lib/i18n'
import { Picture } from '../Media'
import { DefaultMark } from '../SiteLogo'

type Variant = 'lead' | 'card' | 'row' | 'compact'

/** `12 Mar 2026` style date in the page's language. */
export function formatDate(locale: string, iso: string | null): string | null {
  return iso ? new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(new Date(iso)) : null
}

function Cover({ article, className, loading, sizes }: { article: Article; className: string; loading?: 'lazy' | 'eager'; sizes?: string }) {
  if (article.image) return <Picture image={article.image} className={className} loading={loading} sizes={sizes} />

  return (
    <div aria-hidden="true" className={`flex items-center justify-center bg-gradient-to-br from-brand-100 via-brand-50 to-accent-300/40 ${className}`}>
      <DefaultMark className="size-12 opacity-40 grayscale-[30%]" />
    </div>
  )
}

function Meta({ article, locale, messages }: { article: Article; locale: string; messages: Messages }) {
  const date = formatDate(locale, article.published_at)

  return (
    <p className="flex flex-wrap items-center gap-x-2 text-sm text-ink-muted">
      {article.is_breaking && <span className="rounded bg-danger px-1.5 py-0.5 text-xs font-bold tracking-wide text-white uppercase">{messages.news.breaking}</span>}
      {article.category && (
        <Link href={localePath(locale, `/category/${article.category.slug}`)} className="font-semibold text-brand-700 hover:underline">
          {article.category.name}
        </Link>
      )}
      {date && <time dateTime={article.published_at ?? undefined}>{date}</time>}
    </p>
  )
}

/** One story in a list. `lead` is the big front-page card, `compact` a numbered text-only line (most read). */
export function ArticleCard({ article, locale, messages, variant = 'card', rank, priority = false }: { article: Article; locale: string; messages: Messages; variant?: Variant; rank?: number; priority?: boolean }) {
  const href = localePath(locale, `/article/${article.slug}`)
  const loading = priority ? 'eager' : 'lazy'

  if (variant === 'compact') {
    return (
      <li className="flex gap-3 border-b border-line py-3 last:border-0">
        {rank !== undefined && <span aria-hidden="true" className="font-display text-2xl font-extrabold text-brand-300">{rank}</span>}
        <div className="space-y-1">
          <Link href={href} className="font-semibold hover:text-brand-700 hover:underline">
            {article.title}
          </Link>
          <p className="text-sm text-ink-muted">{fill(messages.news.views, { n: new Intl.NumberFormat(locale).format(article.view_count) })}</p>
        </div>
      </li>
    )
  }

  if (variant === 'lead') {
    return (
      <article className="group overflow-hidden rounded-lg border border-line bg-surface shadow-soft">
        <Cover article={article} className="aspect-[16/9] w-full object-cover" loading={loading} sizes="(min-width: 1024px) 50vw, 100vw" />
        <div className="space-y-3 p-5 sm:p-6">
          <Meta article={article} locale={locale} messages={messages} />
          <h2 className="font-display text-2xl leading-tight font-extrabold text-balance sm:text-4xl">
            <Link href={href} className="hover:text-brand-700 hover:underline">
              {article.title}
            </Link>
          </h2>
          {article.summary && <p className="text-lg text-ink-muted">{article.summary}</p>}
        </div>
      </article>
    )
  }

  if (variant === 'row') {
    return (
      <li className="flex gap-4 border-b border-line py-4 last:border-0">
        <Cover article={article} className="aspect-[3/2] w-28 shrink-0 rounded-md object-cover sm:w-40" loading={loading} sizes="160px" />
        <div className="space-y-1.5">
          <Meta article={article} locale={locale} messages={messages} />
          <h3 className="text-lg leading-snug font-semibold">
            <Link href={href} className="hover:text-brand-700 hover:underline">
              {article.title}
            </Link>
          </h3>
          {article.summary && <p className="hidden text-ink-muted sm:block">{article.summary}</p>}
        </div>
      </li>
    )
  }

  return (
    <li className="flex flex-col overflow-hidden rounded-lg border border-line bg-surface shadow-soft transition duration-300 hover:-translate-y-1 hover:shadow-lift">
      <Cover article={article} className="aspect-[3/2] w-full object-cover" loading={loading} />
      <div className="flex flex-1 flex-col gap-2 p-4">
        <Meta article={article} locale={locale} messages={messages} />
        <h3 className="text-lg leading-snug font-semibold">
          <Link href={href} className="hover:text-brand-700 hover:underline">
            {article.title}
          </Link>
        </h3>
        {article.summary && <p className="text-ink-muted">{article.summary}</p>}
      </div>
    </li>
  )
}

/** Cards in a responsive grid. */
export function ArticleGrid({ articles, locale, messages }: { articles: Article[]; locale: string; messages: Messages }) {
  return (
    <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      {articles.map((a) => (
        <ArticleCard key={a.id} article={a} locale={locale} messages={messages} />
      ))}
    </ul>
  )
}
