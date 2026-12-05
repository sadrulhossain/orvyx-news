'use client'

import { useState, type FormEvent } from 'react'
import type { Messages } from '../lib/i18n'
import { useCaptcha } from './useCaptcha'

type Status = 'idle' | 'sending' | 'success' | 'error'

const control = 'w-full rounded-md border border-white/30 bg-white/10 px-4 py-3 text-white placeholder:text-white/60 focus:outline-2 focus:outline-accent-400'

/** Newsletter signup for the footer (dark background). Same captcha and honeypot rules as the contact form. */
export function NewsletterForm({ locale, messages }: { locale: string; messages: Messages['audience']['newsletter'] }) {
  const { captcha, reload } = useCaptcha()
  const [email, setEmail] = useState('')
  const [answer, setAnswer] = useState('')
  const [website, setWebsite] = useState('')
  const [status, setStatus] = useState<Status>('idle')
  const [notice, setNotice] = useState('')

  async function submit(event: FormEvent) {
    event.preventDefault()
    if (!captcha) return
    setStatus('sending')
    setNotice('')

    try {
      const response = await fetch('/api/newsletter', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ email, locale, captcha_id: captcha.id, captcha_answer: Number.parseInt(answer, 10), website: website || undefined }),
      })

      if (response.ok) {
        setStatus('success')
        setEmail('')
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

    setAnswer('')
    void reload()
  }

  return (
    <div className="space-y-3">
      <h2 className="text-sm font-semibold tracking-widest text-accent-400 uppercase">{messages.title}</h2>
      <p className="text-white/75">{messages.text}</p>

      {status === 'success' ? (
        <p role="status" className="rounded-md border border-white/30 p-3 text-white">
          {messages.success}
        </p>
      ) : (
        <form onSubmit={submit} noValidate className="space-y-3">
          {notice && (
            <p role="alert" className="rounded-md border border-white/40 bg-white p-2 text-sm text-danger">
              {notice}
            </p>
          )}
          <label htmlFor="newsletter-email" className="sr-only">
            {messages.email}
          </label>
          <input id="newsletter-email" type="email" required autoComplete="email" placeholder={messages.email} className={control} value={email} onChange={(e) => setEmail(e.target.value)} />

          {/* Honeypot: off-screen, not focusable, not announced. */}
          <div aria-hidden="true" className="absolute -start-[9999px] h-0 w-0 overflow-hidden">
            <label htmlFor="newsletter-website">Website</label>
            <input id="newsletter-website" type="text" tabIndex={-1} autoComplete="off" value={website} onChange={(e) => setWebsite(e.target.value)} />
          </div>

          <label htmlFor="newsletter-captcha" className="block text-sm text-white/75">
            {captcha ? messages.captcha.replace('{question}', captcha.question) : messages.captchaLoading}
          </label>
          <input id="newsletter-captcha" type="text" inputMode="numeric" autoComplete="off" required disabled={!captcha} className={`${control} max-w-32`} value={answer} onChange={(e) => setAnswer(e.target.value)} />

          <button type="submit" disabled={status === 'sending' || !captcha} className="rounded-full bg-brand-700 px-6 py-2.5 font-semibold text-white transition hover:bg-brand-600 disabled:opacity-60">
            {status === 'sending' ? messages.sending : messages.button}
          </button>
        </form>
      )}
    </div>
  )
}
