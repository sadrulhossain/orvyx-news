import type { Article } from '../../lib/api'
import type { Messages } from '../../lib/i18n'
import { ArticleCard } from './ArticleCard'

/** The "Most read" widget: a numbered list of the most viewed stories. Used on the front page, articles and the 404 page. */
export function MostRead({ articles, locale, messages, id = 'most-read', headingClass }: { articles: Article[]; locale: string; messages: Messages; id?: string; headingClass: string }) {
  if (articles.length === 0) return null

  return (
    <section aria-labelledby={id}>
      <h2 id={id} className={headingClass}>
        {messages.news.mostRead}
      </h2>
      <ol>
        {articles.map((a, i) => (
          <ArticleCard key={a.id} article={a} locale={locale} messages={messages} variant="compact" rank={i + 1} />
        ))}
      </ol>
    </section>
  )
}
