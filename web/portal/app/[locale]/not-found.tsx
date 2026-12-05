import { NotFoundContent } from '../../components/NotFoundContent'
import { ArticleCard } from '../../components/news/ArticleCard'
import { getArticles } from '../../lib/api'
import { defaultLocale, getMessages, locales } from '../../lib/i18n'

/**
 * Localised 404, rendered inside the locale layout (header and footer included). It must not read request headers:
 * that would turn every locale route dynamic and cost the static (ISR) pages. See NotFoundContent.
 * The latest stories of every locale are rendered here (cached and tagged like the pages); the client shows the one for the URL.
 */
export default async function NotFound() {
  const texts = Object.fromEntries(locales.map((code) => [code, getMessages(code).notFound]))
  const latest = Object.fromEntries(
    await Promise.all(
      locales.map(async (code) => {
        const messages = getMessages(code)
        const { articles } = await getArticles(code).catch(() => ({ articles: [] }))

        return [
          code,
          articles.length > 0 ? (
            <ul key={code}>
              {articles.slice(0, 5).map((a) => (
                <ArticleCard key={a.id} article={a} locale={code} messages={messages} variant="row" />
              ))}
            </ul>
          ) : null,
        ] as const
      }),
    ),
  )

  return <NotFoundContent texts={texts} defaultLocale={defaultLocale} latest={latest} />
}
