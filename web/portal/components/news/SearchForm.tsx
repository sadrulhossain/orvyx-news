import { localePath, type Messages } from '../../lib/i18n'

/** A plain GET form to /search: works without JavaScript. */
export function SearchForm({ locale, messages, value = '', className = '' }: { locale: string; messages: Messages; value?: string; className?: string }) {
  return (
    <form action={localePath(locale, '/search')} method="get" role="search" className={`flex gap-2 ${className}`}>
      <input type="search" name="q" defaultValue={value} minLength={2} maxLength={100} required aria-label={messages.news.searchLabel} placeholder={messages.news.searchPlaceholder} className="w-full min-w-0 rounded-full border border-line bg-surface px-4 py-2" />
      <button type="submit" className="rounded-full bg-brand-600 px-5 py-2 font-semibold text-white hover:bg-brand-700">
        {messages.news.searchButton}
      </button>
    </form>
  )
}
