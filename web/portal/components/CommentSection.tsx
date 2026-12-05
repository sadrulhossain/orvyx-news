'use client'

import { useCallback, useEffect, useState, type FormEvent } from 'react'
import type { Messages } from '../lib/i18n'
import { useCaptcha } from './useCaptcha'

interface Comment {
  id: number
  name: string
  body: string
  created_at: string
}

type Status = 'idle' | 'sending' | 'success' | 'error'

const control = 'w-full rounded-md border border-line bg-surface px-4 py-3 shadow-sm focus:outline-2 focus:outline-brand-500'
const empty = { name: '', email: '', body: '', captcha_answer: '', website: '' }

/**
 * Approved comments plus the comment form. Comments load in the browser through /api/comments/<slug> (never cached,
 * so a moderator's approval shows at once and the article page itself stays static). New comments wait for moderation.
 */
export function CommentSection({ slug, locale, messages }: { slug: string; locale: string; messages: Messages['audience']['comments'] }) {
  const { captcha, reload } = useCaptcha()
  const [comments, setComments] = useState<Comment[]>([])
  const [page, setPage] = useState(1)
  const [lastPage, setLastPage] = useState(1)
  const [loaded, setLoaded] = useState<'loading' | 'ok' | 'failed'>('loading')
  const [values, setValues] = useState(empty)
  const [status, setStatus] = useState<Status>('idle')
  const [notice, setNotice] = useState('')

  const load = useCallback(
    async (next: number) => {
      try {
        const response = await fetch(`/api/comments/${slug}?page=${next}`, { cache: 'no-store' })
        if (!response.ok) throw new Error(String(response.status))
        const body = (await response.json()) as { data: Comment[]; meta?: { current_page: number; last_page: number } }
        setComments((current) => (next === 1 ? body.data : [...current, ...body.data]))
        setPage(body.meta?.current_page ?? next)
        setLastPage(body.meta?.last_page ?? 1)
        setLoaded('ok')
      } catch {
        setLoaded('failed')
      }
    },
    [slug],
  )

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect
    void load(1)
  }, [load])

  const set = (name: keyof typeof empty) => (value: string) => setValues((v) => ({ ...v, [name]: value }))

  async function submit(event: FormEvent) {
    event.preventDefault()
    if (!captcha) return
    setStatus('sending')
    setNotice('')

    try {
      const response = await fetch(`/api/comments/${slug}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ name: values.name, email: values.email, body: values.body, captcha_id: captcha.id, captcha_answer: Number.parseInt(values.captcha_answer, 10), website: values.website || undefined }),
      })

      if (response.ok) {
        setStatus('success')
        setValues(empty)
      } else {
        const body = (await response.json().catch(() => ({}))) as { error?: { details?: Record<string, string[]> } }
        const details = body.error?.details ?? {}
        setNotice(response.status === 429 ? messages.errorThrottle : details.captcha_answer || details.captcha_id ? messages.errorCaptcha : response.status === 422 ? messages.errorFields : messages.errorGeneric)
        setStatus('error')
      }
    } catch {
      setNotice(messages.errorGeneric)
      setStatus('error')
    }

    setValues((v) => ({ ...v, captcha_answer: '' }))
    void reload()
  }

  const date = (iso: string) => new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(new Date(iso))

  return (
    <section aria-labelledby="comments-title" className="mt-14">
      <h2 id="comments-title" className="mb-4 border-b-2 border-brand-600 pb-2 font-display text-xl font-extrabold">
        {messages.title}
      </h2>

      {loaded === 'failed' && <p className="text-ink-muted">{messages.loadFailed}</p>}
      {loaded === 'ok' && comments.length === 0 && <p className="text-ink-muted">{messages.none}</p>}
      {comments.length > 0 && (
        <ul className="space-y-4">
          {comments.map((c) => (
            <li key={c.id} className="rounded-lg border border-line bg-surface p-4">
              <p className="font-semibold">
                {c.name} <span className="font-normal text-ink-muted">· {date(c.created_at)}</span>
              </p>
              {/* Plain text from the API; React escapes it. */}
              <p className="mt-1 break-words whitespace-pre-line">{c.body}</p>
            </li>
          ))}
        </ul>
      )}
      {page < lastPage && (
        <button type="button" onClick={() => void load(page + 1)} className="mt-4 rounded-md border border-line px-4 py-2 hover:bg-brand-50">
          {messages.more}
        </button>
      )}

      <h3 className="mt-8 mb-3 font-display text-lg font-bold">{messages.form}</h3>
      {status === 'success' ? (
        <p role="status" className="rounded-md border border-success bg-surface p-4 text-success">
          {messages.success}
        </p>
      ) : (
        <form onSubmit={submit} noValidate className="space-y-4">
          {notice && (
            <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-danger">
              {notice}
            </p>
          )}
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-1">
              <label htmlFor="comment-name" className="block text-sm text-ink-muted">
                {messages.name}
              </label>
              <input id="comment-name" required autoComplete="name" className={control} value={values.name} onChange={(e) => set('name')(e.target.value)} />
            </div>
            <div className="space-y-1">
              <label htmlFor="comment-email" className="block text-sm text-ink-muted">
                {messages.email}
              </label>
              <input id="comment-email" type="email" required autoComplete="email" className={control} value={values.email} onChange={(e) => set('email')(e.target.value)} />
            </div>
          </div>
          <div className="space-y-1">
            <label htmlFor="comment-body" className="block text-sm text-ink-muted">
              {messages.body}
            </label>
            <textarea id="comment-body" rows={5} required className={control} value={values.body} onChange={(e) => set('body')(e.target.value)} />
          </div>

          {/* Honeypot: off-screen, not focusable, not announced. */}
          <div aria-hidden="true" className="absolute -start-[9999px] h-0 w-0 overflow-hidden">
            <label htmlFor="comment-website">Website</label>
            <input id="comment-website" type="text" tabIndex={-1} autoComplete="off" value={values.website} onChange={(e) => set('website')(e.target.value)} />
          </div>

          <div className="space-y-1">
            <label htmlFor="comment-captcha" className="block text-sm text-ink-muted">
              {captcha ? messages.captcha.replace('{question}', captcha.question) : messages.captchaLoading}
            </label>
            <input id="comment-captcha" inputMode="numeric" autoComplete="off" required disabled={!captcha} className={`${control} max-w-40`} value={values.captcha_answer} onChange={(e) => set('captcha_answer')(e.target.value)} />
          </div>

          <button type="submit" disabled={status === 'sending' || !captcha} className="rounded-full bg-brand-700 px-7 py-3 font-semibold text-white shadow-soft transition hover:bg-brand-800 disabled:opacity-60">
            {status === 'sending' ? messages.sending : messages.send}
          </button>
        </form>
      )}
    </section>
  )
}
