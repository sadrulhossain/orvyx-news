import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { ConfirmDialog } from '../components/ConfirmDialog'
import { DataTable, type Column } from '../components/DataTable'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import type { Listing } from '../types'

export interface ArticleRow {
  id: number
  title: string
  status: string
  published_at: string | null
  view_count: number
  is_featured: boolean
  is_breaking: boolean
  image: { url: string } | null
  category: { name: string } | null
  author: { name: string } | null
}

export const STATUS_LABELS: Record<string, string> = { draft: 'Draft', in_review: 'In review', published: 'Published', scheduled: 'Scheduled' }

const field = 'field !w-auto'

/** Article list: filters, bulk status for the ticked rows, links into the editor. */
export function ArticlesPage() {
  const queryClient = useQueryClient()
  const can = useAuth((s) => s.can)
  const [page, setPage] = useState(1)
  const [filters, setFilters] = useState({ status: '', category_id: '', author_id: '', q: '' })
  const [selected, setSelected] = useState<number[]>([])
  const [bulk, setBulk] = useState('in_review')
  const [deleting, setDeleting] = useState<ArticleRow | null>(null)

  const list = useQuery({
    queryKey: ['crud', '/v1/articles', page, filters],
    placeholderData: keepPreviousData,
    queryFn: async () => {
      const query = Object.fromEntries(Object.entries({ page, ...filters }).filter(([, v]) => v !== ''))

      return (await api.request('GET', '/v1/articles', { query })) as Listing<ArticleRow>
    },
  })
  const categories = useQuery({ queryKey: ['options', '/v1/categories'], staleTime: 60_000, queryFn: async () => ((await api.request('GET', '/v1/categories')) as { data: { id: number; name: string }[] }).data })
  const authors = useQuery({ queryKey: ['options', '/v1/authors'], staleTime: 60_000, queryFn: async () => ((await api.request('GET', '/v1/authors')) as { data: { id: number; name: string }[] }).data })

  const refresh = () => queryClient.invalidateQueries({ queryKey: ['crud', '/v1/articles'] })
  const rows = list.data?.data ?? []
  const meta = list.data?.meta
  const canPublish = can('articles.publish')
  const setFilter = (name: keyof typeof filters, value: string) => {
    setFilters((f) => ({ ...f, [name]: value }))
    setPage(1)
    setSelected([])
  }

  const applyBulk = useMutation({
    mutationFn: () => api.request('POST', '/v1/articles/bulk-status', { body: { ids: selected, status: bulk } }) as Promise<{ data: { updated: number[]; skipped: number[] } }>,
    onSuccess: ({ data }) => {
      const skipped = data.skipped.length ? `, ${data.skipped.length} skipped` : ''
      toast.success(`${data.updated.length} updated${skipped}`)
      setSelected([])
      void refresh()
    },
    onError: () => toast.error('Could not change the status'),
  })

  const remove = useMutation({
    mutationFn: (row: ArticleRow) => api.request('DELETE', `/v1/articles/${row.id}`),
    onSuccess: () => {
      toast.success('Article deleted')
      setDeleting(null)
      void refresh()
    },
    onError: () => toast.error('Could not delete the article'),
  })

  const toggle = (id: number) => setSelected((s) => (s.includes(id) ? s.filter((x) => x !== id) : [...s, id]))
  const allTicked = rows.length > 0 && rows.every((r) => selected.includes(r.id))

  const columns: Column<ArticleRow>[] = [
    {
      key: 'select',
      header: '',
      render: (r) => <input type="checkbox" className="size-4" aria-label={`Select ${r.title}`} checked={selected.includes(r.id)} onChange={() => toggle(r.id)} />,
    },
    { key: 'title', header: 'Title', render: (r) => <Link className="font-medium text-primary-700 hover:underline" to={`/articles/${r.id}`}>{r.title}</Link> },
    { key: 'category', header: 'Category', render: (r) => r.category?.name ?? '' },
    { key: 'author', header: 'Author', render: (r) => r.author?.name ?? '' },
    { key: 'status', header: 'Status', render: (r) => STATUS_LABELS[r.status] ?? r.status },
    { key: 'published_at', header: 'Publish date', render: (r) => (r.published_at ? new Date(r.published_at).toLocaleString() : '') },
    { key: 'view_count', header: 'Views' },
    { key: 'flags', header: 'Flags', render: (r) => [r.is_featured && 'Featured', r.is_breaking && 'Breaking'].filter(Boolean).join(', ') },
  ]

  return (
    <section className="space-y-4">
      <header className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">Articles</h1>
        {can('articles.create') && (
          <Link to="/articles/new" className="btn btn-primary">
            New article
          </Link>
        )}
      </header>

      <div className="flex flex-wrap items-end gap-3" role="search" aria-label="Filter articles">
        <input type="search" className={field} placeholder="Search titles" aria-label="Search titles" value={filters.q} onChange={(e) => setFilter('q', e.target.value)} />
        <select className={field} aria-label="Status" value={filters.status} onChange={(e) => setFilter('status', e.target.value)}>
          <option value="">All statuses</option>
          {Object.entries(STATUS_LABELS).map(([value, label]) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </select>
        <select className={field} aria-label="Category" value={filters.category_id} onChange={(e) => setFilter('category_id', e.target.value)}>
          <option value="">All categories</option>
          {categories.data?.map((c) => (
            <option key={c.id} value={c.id}>
              {c.name}
            </option>
          ))}
        </select>
        <select className={field} aria-label="Author" value={filters.author_id} onChange={(e) => setFilter('author_id', e.target.value)}>
          <option value="">All authors</option>
          {authors.data?.map((a) => (
            <option key={a.id} value={a.id}>
              {a.name}
            </option>
          ))}
        </select>
      </div>

      {can('articles.update') && (
        <div className="flex flex-wrap items-center gap-3">
          <label className="flex items-center gap-2 text-ink-muted">
            <input type="checkbox" className="size-4" checked={allTicked} onChange={() => setSelected(allTicked ? [] : rows.map((r) => r.id))} />
            Select all on this page
          </label>
          <select className={field} aria-label="Bulk status" value={bulk} onChange={(e) => setBulk(e.target.value)}>
            <option value="draft">Draft</option>
            <option value="in_review">In review</option>
            {canPublish && <option value="published">Published</option>}
          </select>
          <IconButton showText variant="secondary" icon="check" label={`Set ${selected.length} selected`} disabled={selected.length === 0 || applyBulk.isPending} onClick={() => applyBulk.mutate()} />
        </div>
      )}

      {list.isError ? (
        <p role="alert" className="text-danger">
          Could not load articles.
        </p>
      ) : (
        <DataTable
          columns={columns}
          rows={rows}
          rowKey={(r) => r.id}
          loading={list.isPending}
          actions={
            can('articles.delete')
              ? (row) => <IconButton variant="row-danger" icon="trash" label="Delete" onClick={() => setDeleting(row)} />
              : undefined
          }
        />
      )}

      {meta && meta.last_page > 1 && (
        <nav className="flex items-center justify-end gap-3" aria-label="Pagination">
          <IconButton variant="secondary" icon="chevron-left" label="Previous" disabled={page <= 1} onClick={() => setPage(page - 1)} />
          <span className="text-ink-muted">
            {meta.current_page} / {meta.last_page}
          </span>
          <IconButton variant="secondary" icon="chevron-right" label="Next" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)} />
        </nav>
      )}

      <ConfirmDialog
        open={deleting !== null}
        title="Delete article"
        message={`Delete "${deleting?.title ?? ''}"? This cannot be undone.`}
        confirmLabel="Delete"
        danger
        busy={remove.isPending}
        onConfirm={() => deleting && remove.mutate(deleting)}
        onCancel={() => setDeleting(null)}
      />
    </section>
  )
}
