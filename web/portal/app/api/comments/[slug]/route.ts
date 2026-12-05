import { forward, isSlug } from '../../../../lib/proxy'

type Context = { params: Promise<{ slug: string }> }

const bad = () => Response.json({ error: { code: 'not_found', message: 'Not found.' } }, { status: 404 })

/** Approved comments of an article (never cached: moderation changes them without a content webhook). */
export async function GET(request: Request, { params }: Context) {
  const { slug } = await params

  return isSlug(slug) ? forward(request, `/v1/public/articles/${slug}/comments`, 'GET') : bad()
}

/** New comment form -> API. */
export async function POST(request: Request, { params }: Context) {
  const { slug } = await params

  return isSlug(slug) ? forward(request, `/v1/articles/${slug}/comments`, 'POST') : bad()
}
