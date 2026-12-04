import { ApiError, createClient } from '@orvyx-news/api-client'
import { defaultLocale } from './i18n'

/**
 * Server-side API access with classic Next caching: every public read is cached for REVALIDATE seconds and tagged with
 * the table name the API's webhook sends (/api/revalidate), so an edit in the admin refreshes just that content.
 */
export const REVALIDATE = 3600

/** "/v1/public/team" -> "team_members", the tag ContentObserver sends (the model's table name). */
const TAGS: Record<string, string> = {
  settings: 'settings',
  sections: 'sections',
  team: 'team_members',
  gallery: 'gallery_items',
  categories: 'categories',
  articles: 'articles',
}

export function tagFor(url: string): string[] {
  const resource = new URL(url).pathname.split('/public/')[1]?.split('/')[0]
  const tag = resource ? TAGS[resource] : undefined

  return tag ? [tag] : []
}

const baseUrl = () => process.env.API_INTERNAL_URL ?? 'http://api.localhost/api'

/** One client per locale: `?lang=` makes the API return a single language per field (the second falls back to the first). */
export function apiFor(locale: string) {
  return createClient({
    baseUrl: baseUrl(),
    lang: locale === defaultLocale ? undefined : locale,
    fetch: (input, init) => fetch(input, { ...init, next: { revalidate: REVALIDATE, tags: tagFor(String(input)) } }),
  })
}

export interface Media {
  url: string
  webp: Record<string, string>
}

export interface Settings {
  site_name: string
  tagline: string | null
  logo?: Media | null
  currency?: string | null
  currency_symbol?: string | null
  favicon?: Media | null
  address: string | null
  phone: string | null
  email: string | null
  hours: Record<string, { open: string | null; close: string | null; closed: boolean }> | null
  social_links: Record<string, string | null>
}

export interface Section {
  id: number
  key: string
  title: string
  content: string | null
  image: Media | null
  sort_order: number
  is_visible: boolean
}

export interface TeamMember {
  id: number
  name: string
  role: string
  bio: string | null
  image: Media | null
}

export interface GalleryItem {
  id: number
  title: string | null
  caption: string | null
  image: Media | null
}

type Listing<T> = { data: T[] }

export async function getSettings(locale: string): Promise<Settings> {
  return ((await apiFor(locale).request('GET', '/v1/public/settings')) as { data: Settings }).data
}

/** Visible sections in display order. The API already filters; `is_visible` is checked again so a stale cache cannot show a hidden one. */
export async function getSections(locale: string): Promise<Section[]> {
  const rows = ((await apiFor(locale).request('GET', '/v1/public/sections')) as Listing<Section>).data

  return rows.filter((section) => section.is_visible)
}

export interface Category {
  id: number
  name: string
  slug: string
}

export interface Article {
  id: number
  title: string
  slug: string
  summary: string | null
  /** Sanitised HTML (the API's HtmlSanitizer), safe to render as is. */
  body: string | null
  image: Media | null
  category: Category | null
  seo_title: string | null
  seo_description: string | null
  published_at: string | null
  updated_at: string
}

export interface ArticlePage {
  articles: Article[]
  page: number
  lastPage: number
}

/** One page of published posts (12 per page), optionally of one category. */
export async function getArticles(locale: string, { page = 1, category }: { page?: number; category?: string } = {}): Promise<ArticlePage> {
  const body = (await apiFor(locale).request('GET', '/v1/public/articles', { query: { page, category } })) as {
    data: Article[]
    meta?: { current_page: number; last_page: number }
  }

  return { articles: body.data, page: body.meta?.current_page ?? 1, lastPage: body.meta?.last_page ?? 1 }
}

/** One published post by slug; null when it is a draft, scheduled or gone. */
export async function getArticle(locale: string, slug: string): Promise<Article | null> {
  try {
    return ((await apiFor(locale).request('GET', `/v1/public/articles/${encodeURIComponent(slug)}`)) as { data: Article }).data
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null
    throw error
  }
}

export async function getCategories(locale: string): Promise<Category[]> {
  return ((await apiFor(locale).request('GET', '/v1/public/categories')) as Listing<Category>).data
}

export async function getList<T>(locale: string, resource: 'team' | 'gallery'): Promise<T[]> {
  return ((await apiFor(locale).request('GET', `/v1/public/${resource}`)) as Listing<T>).data
}
