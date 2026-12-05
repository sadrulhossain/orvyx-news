import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { getValidToken } from '../auth/oauth'
import { useAuth } from '../auth/store'
import { ConfirmDialog } from '../components/ConfirmDialog'
import { DataTable } from '../components/DataTable'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { config } from '../lib/config'
import type { Listing } from '../types'

interface Subscriber {
  id: number
  email: string
  locale: string | null
  created_at: string
}

/** Subscriber list with search, delete and CSV export (the export is a file download, so it bypasses the JSON client). */
export function NewsletterPage() {
  const queryClient = useQueryClient()
  const can = useAuth((s) => s.can)
  const [page, setPage] = useState(1)
  const [q, setQ] = useState('')
  const [deleting, setDeleting] = useState<Subscriber | null>(null)

  const list = useQuery({
    queryKey: ['crud', '/v1/newsletter-subscribers', page, q],
    placeholderData: keepPreviousData,
    queryFn: async () => (await api.request('GET', '/v1/newsletter-subscribers', { query: { page, q: q || undefined } })) as Listing<Subscriber>,
  })

  const remove = useMutation({
    mutationFn: (id: number) => api.request('DELETE', `/v1/newsletter-subscribers/${id}`),
    onSuccess: () => {
      setDeleting(null)
      void queryClient.invalidateQueries({ queryKey: ['crud', '/v1/newsletter-subscribers'] })
    },
    onError: () => toast.error('Could not delete the subscriber'),
  })

  async function exportCsv() {
    try {
      const response = await fetch(`${config.apiBase().replace(/\/+$/, '')}/v1/newsletter-subscribers/export`, { headers: { Authorization: `Bearer ${await getValidToken()}` } })
      if (!response.ok) throw new Error(String(response.status))
      const url = URL.createObjectURL(await response.blob())
      Object.assign(document.createElement('a'), { href: url, download: 'newsletter-subscribers.csv' }).click()
      URL.revokeObjectURL(url)
    } catch {
      toast.error('Could not export the subscribers')
    }
  }

  const meta = list.data?.meta

  return (
    <section className="space-y-4">
      <header className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-semibold">Newsletter</h1>
        <div className="flex items-center gap-3">
          <input
            type="search"
            aria-label="Search by email"
            placeholder="Search email"
            className="rounded-md border border-line bg-surface px-3 py-2"
            value={q}
            onChange={(e) => {
              setQ(e.target.value)
              setPage(1)
            }}
          />
          {can('newsletter.export') && <IconButton showText variant="secondary" icon="save" label="Export CSV" onClick={() => void exportCsv()} />}
        </div>
      </header>

      {list.isError ? (
        <p role="alert" className="text-danger">
          Could not load subscribers.
        </p>
      ) : (
        <DataTable
          columns={[
            { key: 'email', header: 'Email' },
            { key: 'locale', header: 'Language' },
            { key: 'created_at', header: 'Subscribed', render: (s: Subscriber) => new Date(s.created_at).toLocaleDateString() },
          ]}
          rows={list.data?.data ?? []}
          rowKey={(s) => s.id}
          loading={list.isPending}
          empty="No subscribers."
          actions={(s) => can('newsletter.delete') && <IconButton variant="row" icon="trash" label="Delete" onClick={() => setDeleting(s)} />}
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
        title="Delete subscriber"
        message={`Remove ${deleting?.email ?? ''} from the list?`}
        confirmLabel="Delete"
        danger
        busy={remove.isPending}
        onConfirm={() => deleting && remove.mutate(deleting.id)}
        onCancel={() => setDeleting(null)}
      />
    </section>
  )
}
