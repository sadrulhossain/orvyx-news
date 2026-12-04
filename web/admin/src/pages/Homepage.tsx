import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { moveId } from '../lib/reorder'
import type { Listing } from '../types'

interface Story {
  id: number
  title: string
  status: string
}

interface Slot {
  key: string
  label: string
  limit: number
  articles: Story[]
}

/** Homepage slots manager: pick, order and remove the articles pinned to the lead, top stories and editor's picks. */
export function HomepagePage() {
  const slots = useQuery({
    queryKey: ['homepage-slots'],
    queryFn: async () => ((await api.request('GET', '/v1/homepage-slots')) as { data: Slot[] }).data,
  })

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-semibold">Homepage</h1>
      <p className="text-ink-muted">Choose the stories pinned to the homepage. Stories that are not published yet are marked and stay hidden from readers until they are.</p>
      {slots.isError && (
        <p role="alert" className="text-danger">
          Could not load the homepage slots.
        </p>
      )}
      <div className="grid gap-4 lg:grid-cols-3">
        {slots.data?.map((slot) => <SlotCard key={`${slot.key}-${slot.articles.map((a) => a.id).join(',')}`} slot={slot} />)}
      </div>
    </section>
  )
}

function SlotCard({ slot }: { slot: Slot }) {
  const queryClient = useQueryClient()
  const canUpdate = useAuth((s) => s.can)('homepage.update')
  const [items, setItems] = useState<Story[]>(slot.articles)
  const [term, setTerm] = useState('')
  const full = items.length >= slot.limit
  const dirty = items.map((a) => a.id).join() !== slot.articles.map((a) => a.id).join()

  const search = useQuery({
    queryKey: ['crud', '/v1/articles', 'slot-search', term],
    enabled: term.trim().length >= 2 && canUpdate,
    queryFn: async () => (await api.request('GET', '/v1/articles', { query: { q: term.trim() } })) as Listing<Story>,
  })

  const save = useMutation({
    mutationFn: () => api.request('PUT', `/v1/homepage-slots/${slot.key}`, { body: { article_ids: items.map((a) => a.id) } }),
    onSuccess: () => {
      toast.success(`${slot.label} saved`)
      void queryClient.invalidateQueries({ queryKey: ['homepage-slots'] })
    },
    onError: () => toast.error('Could not save the slot'),
  })

  const move = (id: number, delta: number) => {
    const ids = items.map((a) => a.id)
    const target = ids[ids.indexOf(id) + delta]
    if (target === undefined) return
    const next = moveId(ids, id, target)
    setItems(next.map((i) => items.find((a) => a.id === i)!))
  }

  return (
    <div className="card space-y-3 p-4">
      <h2 className="text-lg font-semibold">
        {slot.label} <span className="text-sm font-normal text-ink-muted">({items.length}/{slot.limit})</span>
      </h2>
      <ol className="space-y-2">
        {items.length === 0 && <li className="text-sm text-ink-muted">Empty.</li>}
        {items.map((a) => (
          <li key={a.id} className="flex items-center justify-between gap-2 rounded-md border border-line p-2 text-sm">
            <span>
              {a.title}
              {a.status !== 'published' && <span className="ms-2 text-ink-muted">({a.status.replace('_', ' ')})</span>}
            </span>
            {canUpdate && (
              <span className="inline-flex shrink-0 gap-1">
                <IconButton variant="row" icon="chevron-left" label={`Move ${a.title} up`} className="rotate-90" onClick={() => move(a.id, -1)} />
                <IconButton variant="row" icon="chevron-right" label={`Move ${a.title} down`} className="rotate-90" onClick={() => move(a.id, 1)} />
                <IconButton variant="row-danger" icon="trash" label={`Remove ${a.title}`} onClick={() => setItems(items.filter((x) => x.id !== a.id))} />
              </span>
            )}
          </li>
        ))}
      </ol>

      {canUpdate && (
        <>
          {!full && (
            <div className="space-y-2">
              <input type="search" className="field" placeholder="Find an article to add" aria-label={`Find an article for ${slot.label}`} value={term} onChange={(e) => setTerm(e.target.value)} />
              <ul className="space-y-1">
                {search.data?.data
                  .filter((a) => !items.some((i) => i.id === a.id))
                  .slice(0, 6)
                  .map((a) => (
                    <li key={a.id}>
                      <button
                        type="button"
                        className="w-full rounded-md px-2 py-1 text-left text-sm hover:bg-primary-50"
                        onClick={() => {
                          setItems([...items, a])
                          setTerm('')
                        }}
                      >
                        {a.title}
                      </button>
                    </li>
                  ))}
              </ul>
            </div>
          )}
          <div className="flex justify-end">
            <IconButton showText variant="primary" icon="save" label="Save" disabled={!dirty || save.isPending} onClick={() => save.mutate()} />
          </div>
        </>
      )}
    </div>
  )
}
