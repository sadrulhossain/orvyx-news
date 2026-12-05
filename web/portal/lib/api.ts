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
  tags: 'tags',
  authors: 'authors',
  homepage: 'homepage_slots',
  ads: 'ad_slots',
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
  parent_id: number | null
}

export interface Tag {
  id: number
  name: string
  slug: string
}

export interface Author {
  id: number
  name: string
  slug: string
  title: string | null
  bio: string | null
  image: Media | null
}

export interface Article {
  id: number
  title: string
  slug: string
  summary: string | null
  /** Sanitised HTML (the API's HtmlSanitizer), safe to render as is. Absent in lists. */
  body?: string | null
  image: Media | null
  image_caption: string | null
  category: Category | null
  author: Author | null
  tags: Tag[]
  seo_title?: string | null
  seo_description?: string | null
  is_featured: boolean
  is_breaking: boolean
  view_count: number
  published_at: string | null
  updated_at: string
  /** Detail only: up to four stories sharing the category or a tag. */
  related?: Article[]
}

export interface ArticlePage {
  articles: Article[]
  page: number
  lastPage: number
  total: number
}

export interface ArticleQuery {
  page?: number
  category?: string
  tag?: string
  author?: string
  featured?: boolean
  breaking?: boolean
}

export interface HomepageSlot {
  key: 'lead' | 'top_stories' | 'editors_picks'
  label: string
  limit: number
  articles: Article[]
}

type Paged = { data: Article[]; meta?: { current_page: number; last_page: number; total: number } }

const toPage = (body: Paged): ArticlePage => ({
  articles: body.data,
  page: body.meta?.current_page ?? 1,
  lastPage: body.meta?.last_page ?? 1,
  total: body.meta?.total ?? body.data.length,
})

/** One page of live articles (12 per page), newest first, optionally of one category (with its sub-categories), tag or author. */
export async function getArticles(locale: string, { page = 1, category, tag, author, featured, breaking }: ArticleQuery = {}): Promise<ArticlePage> {
  const query = { page, category, tag, author, featured: featured ? 1 : undefined, breaking: breaking ? 1 : undefined }

  return toPage((await apiFor(locale).request('GET', '/v1/public/articles', { query })) as Paged)
}

/** Full-text search over live articles; `q` is 2 to 100 characters. */
export async function searchArticles(locale: string, q: string, page = 1): Promise<ArticlePage> {
  return toPage((await apiFor(locale).request('GET', '/v1/public/articles/search', { query: { q, page } })) as Paged)
}

/** The most read live articles. */
export async function getPopular(locale: string, limit = 5): Promise<Article[]> {
  return ((await apiFor(locale).request('GET', '/v1/public/articles/popular', { query: { limit } })) as Listing<Article>).data
}

/** The editors' homepage slots; only live articles come back. */
export async function getHomepage(locale: string): Promise<HomepageSlot[]> {
  return ((await apiFor(locale).request('GET', '/v1/public/homepage')) as Listing<HomepageSlot>).data
}

/** One live article by slug with related stories; null when it is a draft, scheduled for later or gone. */
export async function getArticle(locale: string, slug: string): Promise<Article | null> {
  return found(() => apiFor(locale).request('GET', `/v1/public/articles/${encodeURIComponent(slug)}`) as Promise<{ data: Article }>)
}

export async function getCategories(locale: string): Promise<Category[]> {
  return ((await apiFor(locale).request('GET', '/v1/public/categories')) as Listing<Category>).data
}

/** Tags that have at least one live article. */
export async function getTags(locale: string): Promise<Tag[]> {
  return ((await apiFor(locale).request('GET', '/v1/public/tags')) as Listing<Tag>).data
}

export async function getAuthor(locale: string, slug: string): Promise<Author | null> {
  return found(() => apiFor(locale).request('GET', `/v1/public/authors/${encodeURIComponent(slug)}`) as Promise<{ data: Author }>)
}

/** `data` of a response, or null for a 404. */
async function found<T>(load: () => Promise<{ data: T }>): Promise<T | null> {
  try {
    return (await load()).data
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null
    throw error
  }
}

export async function getList<T>(locale: string, resource: 'team' | 'gallery'): Promise<T[]> {
  return ((await apiFor(locale).request('GET', `/v1/public/${resource}`)) as Listing<T>).data
}

export interface Ad {
  key: 'header_banner' | 'sidebar' | 'in_article'
  name: string
  image_url: string
  link_url: string | null
  alt: string | null
}

/** Active advertisements, one per placement. */
export async function getAds(locale: string): Promise<Ad[]> {
  return ((await apiFor(locale).request('GET', '/v1/public/ads')) as Listing<Ad>).data
}
