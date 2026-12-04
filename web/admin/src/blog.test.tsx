import { cleanup, render, screen, waitFor } from '@testing-library/react'
import { afterEach, describe, expect, it } from 'vitest'
import { RichText } from './components/RichText'
import { blank, payload } from './lib/crud'
import { checkPasswordChange } from './lib/profile'
import { modules } from './modules'

afterEach(cleanup)
const articles = modules.find((m) => m.key === 'articles')!
const categories = modules.find((m) => m.key === 'categories')!

describe('articles config', () => {
  it('is a CrudPage module on /v1/articles with a cover image', () => {
    expect(articles).toMatchObject({ path: '/articles', endpoint: '/v1/articles', image: true })
    expect(articles.fields.map((f) => f.name)).not.toContain('image')
  })

  it('has a bilingual rich-text body and bilingual SEO fields', () => {
    const body = articles.fields.find((f) => f.name === 'body')!
    expect(body).toMatchObject({ type: 'richtext', bilingual: true })
    expect(articles.fields.filter((f) => f.name.startsWith('seo_')).every((f) => f.bilingual)).toBe(true)
    expect(articles.fields.filter((f) => f.name.startsWith('seo_')).map((f) => f.name)).toEqual(['seo_title', 'seo_description'])
  })

  it('status is a four-state select that starts as draft', () => {
    const status = articles.fields.find((f) => f.name === 'status')!
    expect(status.type).toBe('select')
    expect(status.options?.map((o) => o.value)).toEqual(['draft', 'in_review', 'published', 'scheduled'])
    expect(blank(articles.fields)).toMatchObject({ status: 'draft', body: '', body_2nd: '' })
  })

  it('category options come from /v1/categories', () => {
    const field = articles.fields.find((f) => f.name === 'category_id')!
    expect(field.optionsFrom?.endpoint).toBe(categories.endpoint)
    expect(field.optionsFrom?.map({ id: 3, name: 'News' } as never)).toEqual({ value: 3, label: 'News' })
  })

  it('payload sends blanks as null and keeps both languages', () => {
    const body = payload(articles.fields, { title: 'T', title_2nd: '', slug: 's', status: 'published', category_id: '', published_at: '', body: '<p>x</p>', body_2nd: '' })
    expect(body).toMatchObject({ title: 'T', title_2nd: null, status: 'published', category_id: null, published_at: null, body: '<p>x</p>', body_2nd: null })
  })
})

describe('checkPasswordChange', () => {
  const ok = { current_password: 'old-password-1', password: 'a-new-long-password', password_confirmation: 'a-new-long-password' }

  it('accepts a valid change', () => {
    expect(checkPasswordChange(ok)).toEqual({})
  })

  it('reports each problem on its field', () => {
    expect(checkPasswordChange({ ...ok, current_password: '' })).toHaveProperty('current_password')
    expect(checkPasswordChange({ ...ok, password: 'short', password_confirmation: 'short' })).toHaveProperty('password')
    expect(checkPasswordChange({ ...ok, password_confirmation: 'nope' })).toHaveProperty('password_confirmation')
    expect(checkPasswordChange({ ...ok, current_password: ok.password })).toHaveProperty('password')
  })
})

describe('RichText', () => {
  it('renders the HTML value in an accessible editor with a toolbar', async () => {
    render(<RichText id="b" label="Body" value="<h2>Title</h2><p>Hello <strong>world</strong></p>" onChange={() => undefined} />)

    await waitFor(() => expect(screen.getByRole('textbox', { name: 'Body' }).textContent).toContain('Hello world'))
    expect(screen.getByRole('textbox', { name: 'Body' }).querySelector('h2')?.textContent).toBe('Title')
    expect(screen.getByRole('toolbar', { name: 'Body formatting' })).toBeTruthy()
    expect(screen.getByRole('button', { name: 'Bold' })).toBeTruthy()
  })
})
