import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { api } from './api'
import { useAuth } from './auth/store'
import { modules } from './modules'
import { ArticlesPage } from './pages/Articles'
import { HomepagePage } from './pages/Homepage'

vi.mock('./api', () => ({ api: { request: vi.fn() } }))

const request = vi.mocked(api.request)
const me = (permissions: string[]) => ({ id: 1, name: 'A', email: 'a@example.test', is_superadmin: false, roles: [], permissions }) as never
const article = { id: 7, title: 'Budget day', status: 'draft', published_at: null, view_count: 0, is_featured: false, is_breaking: false, image: null, category: { name: 'Business' }, author: null }

const show = (ui: React.ReactNode) =>
  render(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <MemoryRouter>{ui}</MemoryRouter>
    </QueryClientProvider>,
  )

beforeEach(() => {
  request.mockReset()
  useAuth.getState().clear()
})
afterEach(cleanup)

describe('tags and authors modules', () => {
  it('are CrudPage modules with bilingual names', () => {
    for (const key of ['tags', 'authors']) {
      const m = modules.find((x) => x.key === key)!
      expect(m.endpoint).toBe(`/v1/${key}`)
      expect(m.fields.find((f) => f.name === 'name')?.bilingual).toBe(true)
    }
    expect(modules.find((m) => m.key === 'authors')?.image).toBe(true)
  })
})

describe('ArticlesPage', () => {
  it('lists articles and sends the ticked ones to the bulk status endpoint', async () => {
    useAuth.getState().setUser(me(['articles.view', 'articles.update']))
    request.mockImplementation((async (method: string, path: string) => {
      if (path === '/v1/articles/bulk-status') return { data: { updated: [7], skipped: [] } }
      if (path === '/v1/articles') return { data: [article], meta: { current_page: 1, last_page: 1, total: 1 } }

      return { data: [] }
    }) as never)

    show(<ArticlesPage />)
    fireEvent.click(await screen.findByLabelText('Select Budget day'))
    // A user without articles.publish is not offered "Published".
    expect(within(screen.getByLabelText('Bulk status')).queryByRole('option', { name: 'Published' })).toBeNull()
    fireEvent.click(screen.getByRole('button', { name: 'Set 1 selected' }))

    await waitFor(() => expect(request).toHaveBeenCalledWith('POST', '/v1/articles/bulk-status', { body: { ids: [7], status: 'in_review' } }))
  })

  it('filters by status through the query string of the list call', async () => {
    useAuth.getState().setUser(me(['articles.view']))
    request.mockResolvedValue({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } } as never)

    show(<ArticlesPage />)
    fireEvent.change(await screen.findByLabelText('Status'), { target: { value: 'scheduled' } })

    await waitFor(() => expect(request).toHaveBeenCalledWith('GET', '/v1/articles', { query: { page: 1, status: 'scheduled' } }))
  })
})

describe('HomepagePage', () => {
  it('saves a slot with the articles in the chosen order', async () => {
    useAuth.getState().setUser(me(['homepage.view', 'homepage.update']))
    const story = (id: number, title: string) => ({ id, title, status: 'published' })
    request.mockImplementation((async (method: string, path: string) => {
      if (method === 'GET' && path === '/v1/homepage-slots') {
        return { data: [{ key: 'top_stories', label: 'Top stories', limit: 5, articles: [story(1, 'First'), story(2, 'Second')] }] }
      }

      return { data: {} }
    }) as never)

    show(<HomepagePage />)
    fireEvent.click(await screen.findByLabelText('Move Second up'))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() => expect(request).toHaveBeenCalledWith('PUT', '/v1/homepage-slots/top_stories', { body: { article_ids: [2, 1] } }))
  })

  it('is read-only without the update permission', async () => {
    useAuth.getState().setUser(me(['homepage.view']))
    request.mockResolvedValue({ data: [{ key: 'lead', label: 'Lead story', limit: 1, articles: [] }] } as never)

    show(<HomepagePage />)
    await screen.findByText('Lead story')
    expect(screen.queryByRole('button', { name: 'Save' })).toBeNull()
  })
})
