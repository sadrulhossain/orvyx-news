const apiBase = () => (process.env.API_INTERNAL_URL ?? 'http://api.localhost/api').replace(/\/+$/, '')

/**
 * Browser form -> API for the audience features. Forwards the body (captcha and honeypot included) and the visitor's
 * address (so the API's per-IP throttle sees the visitor), and relays status and body so 422 and 429 reach the form.
 */
export async function forward(request: Request, path: string, method: 'GET' | 'POST'): Promise<Response> {
  const forwardedFor = request.headers.get('x-forwarded-for')
  const search = method === 'GET' ? new URL(request.url).search : ''

  try {
    const response = await fetch(`${apiBase()}${path}${search}`, {
      method,
      headers: {
        Accept: 'application/json',
        ...(method === 'POST' ? { 'Content-Type': 'application/json' } : {}),
        ...(forwardedFor ? { 'X-Forwarded-For': forwardedFor } : {}),
      },
      body: method === 'POST' ? await request.text() : undefined,
      cache: 'no-store',
    })

    return new Response(await response.text(), { status: response.status, headers: { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' } })
  } catch {
    return Response.json({ error: { code: 'unavailable', message: 'The service is unavailable.' } }, { status: 502 })
  }
}

/** Article slugs only: keeps the proxied path from being steered anywhere else on the API. */
export const isSlug = (value: string) => /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value)
