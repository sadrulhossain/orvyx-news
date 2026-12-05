'use client'

import { useCallback, useEffect, useState } from 'react'

export interface Captcha {
  id: string
  question: string
}

/**
 * One captcha challenge from the API (through /api/contact/captcha). It works once, so call `reload` after every submit.
 * Fetched in the browser, never rendered on the server, so a cached page cannot ship a used-up challenge.
 */
export function useCaptcha() {
  const [captcha, setCaptcha] = useState<Captcha | null>(null)

  const reload = useCallback(async () => {
    setCaptcha(null)
    try {
      const response = await fetch('/api/contact/captcha', { cache: 'no-store' })
      setCaptcha(((await response.json()) as { data: Captcha }).data)
    } catch {
      setCaptcha(null)
    }
  }, [])

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect
    void reload()
  }, [reload])

  return { captcha, reload }
}
