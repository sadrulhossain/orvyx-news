import Link from 'next/link'
import { fill, type Messages } from '../../lib/i18n'

/** Previous / next with "Page x of y"; `href` builds the link for a page number. Renders nothing for a single page. */
export function Pagination({ page, lastPage, href, messages }: { page: number; lastPage: number; href: (page: number) => string; messages: Messages }) {
  if (lastPage <= 1) return null
  const t = messages.news
  const button = 'rounded-full border border-line px-5 py-2.5 font-medium hover:bg-brand-50'

  return (
    <nav aria-label={t.pagination} className="mt-10 flex items-center justify-between gap-4">
      {page > 1 ? (
        <Link href={href(page - 1)} rel="prev" className={button}>
          <span aria-hidden="true">←</span> {t.previous}
        </Link>
      ) : (
        <span />
      )}
      <span className="text-ink-muted">{fill(t.pageOf, { page: String(page), last: String(lastPage) })}</span>
      {page < lastPage ? (
        <Link href={href(page + 1)} rel="next" className={button}>
          {t.next} <span aria-hidden="true">→</span>
        </Link>
      ) : (
        <span />
      )}
    </nav>
  )
}

/** `?page=n` from a search param, 1 when missing or invalid. */
export function pageParam(value: string | undefined): number {
  const n = Number.parseInt(value ?? '1', 10)

  return Number.isFinite(n) && n > 0 ? n : 1
}
