import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { ApiError } from '@orvyx-news/api-client'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { BilingualField } from '../components/BilingualField'
import { FormField, type FieldOption } from '../components/FormField'
import { IconButton } from '../components/IconButton'
import { ImagePanel } from '../components/ImagePanel'
import { toast } from '../components/Toast'
import { blank, fieldErrors, payload } from '../lib/crud'
import { modules } from '../modules'
import type { Listing } from '../types'

const config = modules.find((m) => m.key === 'articles')!

type Values = Record<string, unknown>

interface Revision {
  id: number
  title: string
  created_at: string
  user: { name: string } | null
}

const optionsOf = (endpoint: string) => ({
  queryKey: ['options', endpoint],
  staleTime: 60_000,
  queryFn: async () => ((await api.request('GET', endpoint)) as { data: { id: number; name: string }[] }).data.map((o): FieldOption => ({ value: o.id, label: o.name })),
})

/** Article → form values: the API's tags become the ids the checkbox group edits. */
function toValues(article: Values): Values {
  const tags = (article.tags as { id: number }[] | undefined) ?? []

  return { ...blank(config.fields), ...article, tag_ids: tags.map((t) => String(t.id)) }
}

/** `/articles/new` and `/articles/:id`: the newsroom editor. The cover image needs a saved article, so a new one saves first. */
export function ArticleEditor() {
  const { id } = useParams()
  const isNew = id === undefined
  const article = useQuery({
    queryKey: ['article', id],
    enabled: !isNew,
    queryFn: async () => ((await api.request('GET', `/v1/articles/${id}`)) as { data: Values }).data,
  })

  if (isNew) return <EditorForm key="new" article={null} />
  if (article.isError) {
    return (
      <p role="alert" className="text-danger">
        Could not load the article.
      </p>
    )
  }
  if (!article.data) return <p className="text-ink-muted">Loading...</p>

  return <EditorForm key={`${id}-${String(article.data.updated_at)}`} article={article.data} />
}

function EditorForm({ article }: { article: Values | null }) {
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  const can = useAuth((s) => s.can)
  const [values, setValues] = useState<Values>(() => (article ? toValues(article) : { ...blank(config.fields), tag_ids: [] }))
  const [errors, setErrors] = useState<Record<string, string>>({})
  const set = (name: string, value: unknown) => setValues((v) => ({ ...v, [name]: value }))

  const categories = useQuery(optionsOf('/v1/categories'))
  const authors = useQuery(optionsOf('/v1/authors'))
  const tags = useQuery(optionsOf('/v1/tags'))

  // A writer cannot publish, and cannot change an article once it is live (the API enforces both).
  const live = article !== null && ['published', 'scheduled'].includes(String(article.status))
  const canPublish = can('articles.publish')
  const locked = live && !canPublish
  const statuses = [
    { value: 'draft', label: 'Draft' },
    { value: 'in_review', label: 'In review' },
    ...(canPublish ? [{ value: 'published', label: 'Published' }, { value: 'scheduled', label: 'Scheduled' }] : []),
  ]

  const save = useMutation({
    mutationFn: async () => {
      const body = { ...payload(config.fields, values), tag_ids: ((values.tag_ids as string[]) ?? []).map(Number) }

      return (article ? await api.request('PATCH', `/v1/articles/${article.id}`, { body }) : await api.request('POST', '/v1/articles', { body })) as { data: { id: number } }
    },
    onSuccess: ({ data }) => {
      toast.success('Article saved')
      void queryClient.invalidateQueries({ queryKey: ['crud', '/v1/articles'] })
      void queryClient.invalidateQueries({ queryKey: ['article'] })
      if (!article) void navigate(`/articles/${data.id}`, { replace: true })
    },
    onError: (error) => {
      setErrors(fieldErrors(error))
      toast.error(error instanceof ApiError && error.status === 422 ? 'Please fix the highlighted fields' : 'Could not save the article')
    },
  })

  const field = (name: string) => config.fields.find((f) => f.name === name)!
  const plain = (name: string, options?: FieldOption[]) => {
    const f = field(name)

    return <FormField label={f.label} name={name} type={f.type} required={f.required} hint={f.hint} options={options} value={values[name]} error={errors[name]} onChange={(v) => set(name, v)} />
  }
  const bilingual = (name: string) => {
    const f = field(name)

    return <BilingualField label={f.label} name={name} type={f.type === 'textarea' || f.type === 'richtext' ? f.type : 'text'} required={f.required} values={values} errors={errors} onChange={set} />
  }

  return (
    <section className="space-y-4">
      <header className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">{article ? 'Edit article' : 'New article'}</h1>
        <Link to="/articles" className="btn btn-secondary">
          Back to articles
        </Link>
      </header>

      {locked && (
        <p role="status" className="rounded-md border border-line bg-surface-muted p-3 text-ink-muted">
          This article is live. Only an editor can change it.
        </p>
      )}

      <form
        className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]"
        noValidate
        onSubmit={(e) => {
          e.preventDefault()
          setErrors({})
          save.mutate()
        }}
      >
        <fieldset disabled={locked} className="min-w-0 space-y-4">
          {bilingual('title')}
          {plain('slug')}
          {bilingual('summary')}
          {bilingual('body')}
          {bilingual('image_caption')}
          <h2 className="pt-2 text-lg font-semibold">Search engines</h2>
          {bilingual('seo_title')}
          {bilingual('seo_description')}
        </fieldset>

        <aside className="space-y-4">
          <fieldset disabled={locked} className="card space-y-3 p-4">
            {plain('status', statuses)}
            {plain('published_at')}
            {plain('category_id', categories.data)}
            {plain('author_id', authors.data)}
            <FormField label="Tags" name="tag_ids" type="checkgroup" options={tags.data} value={values.tag_ids} error={errors.tag_ids} onChange={(v) => set('tag_ids', v)} />
            {plain('is_featured')}
            {plain('is_breaking')}
          </fieldset>

          <div className="card p-4">
            {article ? (
              <ImagePanel
                label="Cover image"
                endpoint={`/v1/articles/${article.id}/image`}
                image={article.image as { url: string } | null}
                onChange={() => void queryClient.invalidateQueries({ queryKey: ['crud', '/v1/articles'] })}
              />
            ) : (
              <p className="text-sm text-ink-muted">Save the article first, then add the cover image.</p>
            )}
          </div>

          {!locked && (
            <div className="flex justify-end">
              <IconButton showText type="submit" variant="primary" icon="save" label="Save article" disabled={save.isPending} />
            </div>
          )}

          {article && <Revisions articleId={Number(article.id)} canRestore={!locked && can('articles.update')} />}
        </aside>
      </form>
    </section>
  )
}

/** Earlier titles and bodies; restoring one saves it as the current text (the text it replaces becomes a revision). */
function Revisions({ articleId, canRestore }: { articleId: number; canRestore: boolean }) {
  const queryClient = useQueryClient()
  const revisions = useQuery({
    queryKey: ['article', String(articleId), 'revisions'],
    queryFn: async () => (await api.request('GET', `/v1/articles/${articleId}/revisions`)) as Listing<Revision>,
  })
  const restore = useMutation({
    mutationFn: (revision: Revision) => api.request('POST', `/v1/articles/${articleId}/revisions/${revision.id}/restore`),
    onSuccess: () => {
      toast.success('Revision restored')
      void queryClient.invalidateQueries({ queryKey: ['article'] })
    },
    onError: () => toast.error('Could not restore the revision'),
  })

  return (
    <div className="card space-y-2 p-4">
      <h2 className="text-lg font-semibold">Revision history</h2>
      {revisions.data?.data.length === 0 && <p className="text-sm text-ink-muted">No earlier versions yet.</p>}
      <ul className="space-y-2">
        {revisions.data?.data.map((r) => (
          <li key={r.id} className="flex items-start justify-between gap-2 text-sm">
            <span>
              <span className="block font-medium">{r.title}</span>
              <span className="text-ink-muted">
                {new Date(r.created_at).toLocaleString()}
                {r.user ? ` · ${r.user.name}` : ''}
              </span>
            </span>
            {canRestore && <IconButton showText variant="secondary" icon="check" label="Restore" disabled={restore.isPending} onClick={() => restore.mutate(r)} />}
          </li>
        ))}
      </ul>
    </div>
  )
}
