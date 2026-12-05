import type { CrudConfig } from './components/CrudPage'
import { ToggleCell } from './components/ToggleCell'

/** "team.view" -> row "team", column "view". */
export function permissionOption(name: string) {
  const [group = name, ...action] = name.split('.')

  return { value: name, label: action.join('.') || name, group }
}

/** Small preview for a row's `image` ({url} or null). */
const thumb = (r: Record<string, unknown>) => {
  const image = r.image as { url: string } | null | undefined

  return image ? <img src={image.url} alt="" className="h-10 w-14 rounded object-cover" /> : null
}

const yesNo = (value: unknown) => (value ? 'Yes' : 'No')

/**
 * Admin modules are data. Each entry becomes a route (`path`, gated by `${key}.view`) and a CrudPage.
 * Sidebar entries come from the API (/me/menus), so a module also needs its menu row seeded.
 */
export const modules: CrudConfig[] = [
  {
    key: 'team',
    image: true,
    path: '/team',
    title: 'Team',
    noun: 'Team member',
    endpoint: '/v1/team',
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'image', header: 'Photo', render: thumb },
      { key: 'name', header: 'Name' },
      { key: 'role', header: 'Role' },
      { key: 'is_visible', header: 'Visible', render: (r) => yesNo(r.is_visible) },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'role', label: 'Role', bilingual: true, required: true },
      { name: 'bio', label: 'Bio', type: 'textarea', bilingual: true },
      { name: 'sort_order', label: 'Order', type: 'number', initial: 0 },
      { name: 'is_visible', label: 'Visible', type: 'checkbox', initial: true },
    ],
  },
  {
    key: 'gallery',
    image: true,
    path: '/gallery',
    title: 'Gallery',
    noun: 'Gallery item',
    endpoint: '/v1/gallery',
    rowLabel: (r) => String(r.title ?? r.id),
    columns: [
      { key: 'image', header: 'Image', render: thumb },
      { key: 'title', header: 'Title' },
      { key: 'caption', header: 'Caption' },
      { key: 'is_visible', header: 'Visible', render: (r) => yesNo(r.is_visible) },
    ],
    fields: [
      { name: 'title', label: 'Title', bilingual: true },
      { name: 'caption', label: 'Caption', bilingual: true },
      { name: 'sort_order', label: 'Order', type: 'number', initial: 0 },
      { name: 'is_visible', label: 'Visible', type: 'checkbox', initial: true },
    ],
  },
  {
    // The API's `status` is draft, in_review, published or scheduled. A future "Publish at" schedules the article;
    // "published" with no time publishes now. NP2 replaces this screen with the newsroom editor.
    key: 'articles',
    path: '/articles',
    title: 'Articles',
    noun: 'Article',
    endpoint: '/v1/articles',
    image: true,
    rowLabel: (r) => String(r.title),
    columns: [
      { key: 'image', header: 'Cover', render: thumb },
      { key: 'title', header: 'Title' },
      { key: 'category', header: 'Category', render: (r) => String((r.category as { name?: string } | null)?.name ?? '') },
      { key: 'status', header: 'Status' },
      { key: 'view_count', header: 'Views' },
    ],
    fields: [
      { name: 'title', label: 'Title', bilingual: true, required: true },
      { name: 'slug', label: 'Slug', required: true, hint: 'Lowercase letters, numbers and dashes. Used in the article URL.' },
      { name: 'category_id', label: 'Category', type: 'select', optionsFrom: { endpoint: '/v1/categories', map: (c: { id: number; name: string }) => ({ value: c.id, label: c.name }) } },
      { name: 'author_id', label: 'Author', type: 'select', optionsFrom: { endpoint: '/v1/authors', map: (a: { id: number; name: string }) => ({ value: a.id, label: a.name }) } },
      {
        name: 'status',
        label: 'Status',
        type: 'select',
        initial: 'draft',
        options: [
          { value: 'draft', label: 'Draft' },
          { value: 'in_review', label: 'In review' },
          { value: 'published', label: 'Published' },
          { value: 'scheduled', label: 'Scheduled' },
        ],
      },
      { name: 'published_at', label: 'Publish at', type: 'datetime', hint: 'Pick a date and time. Empty publishes immediately; a future time schedules it.' },
      { name: 'summary', label: 'Summary', type: 'textarea', bilingual: true },
      { name: 'body', label: 'Body', type: 'richtext', bilingual: true },
      { name: 'image_caption', label: 'Cover caption', bilingual: true },
      { name: 'is_featured', label: 'Featured', type: 'checkbox', initial: false },
      { name: 'is_breaking', label: 'Breaking', type: 'checkbox', initial: false },
      { name: 'seo_title', label: 'SEO title', bilingual: true, hint: 'Up to 70 characters. Falls back to the title.' },
      { name: 'seo_description', label: 'SEO description', type: 'textarea', bilingual: true, hint: 'Up to 320 characters; about 155 shows fully in search results.' },
    ],
  },
  {
    key: 'categories',
    path: '/categories',
    title: 'Categories',
    noun: 'Category',
    endpoint: '/v1/categories',
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Name' },
      { key: 'slug', header: 'Slug' },
      { key: 'sort_order', header: 'Order' },
    ],
    fields: [
      { name: 'name', label: 'Name', bilingual: true, required: true },
      { name: 'slug', label: 'Slug', required: true, hint: 'Lowercase letters, numbers and dashes.' },
      { name: 'parent_id', label: 'Parent category', type: 'select', optionsFrom: { endpoint: '/v1/categories', map: (c: { id: number; name: string }) => ({ value: c.id, label: c.name }) }, hint: 'Leave empty for a top-level category.' },
      { name: 'sort_order', label: 'Order', type: 'number', initial: 0 },
    ],
  },
  {
    // Seeded and edit-only: the portal renders sections by key.
    key: 'sections',
    // Each section can carry an image (About shows it beside the text); the hero banner has its own Hero screen.
    image: true,
    path: '/sections',
    title: 'Sections',
    noun: 'Section',
    endpoint: '/v1/sections',
    canCreate: false,
    canDelete: false,
    // Drag a row to reorder; the visibility checkbox saves immediately.
    reorder: { endpoint: '/v1/sections/reorder' },
    rowLabel: (r) => String(r.title),
    columns: [
      { key: 'key', header: 'Key' },
      { key: 'title', header: 'Title' },
      {
        key: 'is_visible',
        header: 'Visible',
        render: (r) => <ToggleCell endpoint="/v1/sections" permissionKey="sections" row={r} field="is_visible" label={`Visible: ${String(r.title)}`} />,
      },
    ],
    fields: [
      { name: 'title', label: 'Title', bilingual: true, required: true },
      { name: 'content', label: 'Content', type: 'textarea', bilingual: true },
      { name: 'sort_order', label: 'Order', type: 'number', initial: 0 },
      { name: 'is_visible', label: 'Visible', type: 'checkbox', initial: false },
    ],
  },
  {
    key: 'users',
    path: '/users',
    title: 'Users',
    noun: 'User',
    endpoint: '/v1/users',
    rowLabel: (r) => String(r.email),
    columns: [
      { key: 'name', header: 'Name' },
      { key: 'email', header: 'Email' },
      { key: 'roles', header: 'Roles', render: (r) => (Array.isArray(r.roles) ? r.roles.join(', ') : '') },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'email', label: 'Email', required: true },
      { name: 'password', label: 'Password', type: 'password', hint: 'At least 12 characters. When editing, leave blank to keep the current one.' },
      { name: 'roles', label: 'Roles', type: 'checkgroup', optionsFrom: { endpoint: '/v1/roles', map: (role: { name: string }) => ({ value: role.name, label: role.name }) } },
    ],
  },
  {
    // The matrix: one row per module, one column per action, built from /v1/permissions ("team.view" -> row team, column view).
    key: 'roles',
    path: '/roles',
    title: 'Roles',
    noun: 'Role',
    endpoint: '/v1/roles',
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Name' },
      { key: 'permissions', header: 'Permissions', render: (r) => (Array.isArray(r.permissions) ? r.permissions.length : 0) },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true, hint: 'Lowercase letters, numbers, dashes and underscores.' },
      { name: 'permissions', label: 'Permissions', type: 'checkgroup', optionsFrom: { endpoint: '/v1/permissions', map: permissionOption } },
    ],
  },
  {
    // Seeded tree, edit-only. Rows arrive depth-first; drag reorders within the same parent.
    key: 'menus',
    path: '/menus',
    title: 'Menus',
    noun: 'Menu entry',
    endpoint: '/v1/menus',
    canCreate: false,
    canDelete: false,
    reorder: { endpoint: '/v1/menus/reorder', group: (r) => r.parent_id ?? null },
    rowLabel: (r) => String(r.title),
    columns: [
      { key: 'title', header: 'Title', render: (r) => <span style={{ paddingLeft: `${Number(r.depth ?? 0) * 1.5}rem` }}>{String(r.title)}</span> },
      { key: 'path', header: 'Path' },
      { key: 'permission_name', header: 'Permission' },
    ],
    fields: [
      { name: 'title', label: 'Title', required: true },
      { name: 'icon', label: 'Icon', type: 'icon', hint: 'Shown beside the menu entry in the sidebar.' },
    ],
  },
  {
    key: 'tags',
    path: '/tags',
    title: 'Tags',
    noun: 'Tag',
    endpoint: '/v1/tags',
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Name' },
      { key: 'slug', header: 'Slug' },
    ],
    fields: [
      { name: 'name', label: 'Name', bilingual: true, required: true },
      { name: 'slug', label: 'Slug', required: true, hint: 'Lowercase letters, numbers and dashes.' },
    ],
  },
  {
    key: 'authors',
    path: '/authors',
    title: 'Authors',
    noun: 'Author',
    endpoint: '/v1/authors',
    image: true,
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'image', header: 'Photo', render: thumb },
      { key: 'name', header: 'Name' },
      { key: 'title', header: 'Title' },
    ],
    fields: [
      { name: 'name', label: 'Name', bilingual: true, required: true },
      { name: 'slug', label: 'Slug', required: true, hint: 'Lowercase letters, numbers and dashes. Used in the author page URL.' },
      { name: 'title', label: 'Job title', bilingual: true },
      { name: 'bio', label: 'Bio', type: 'textarea', bilingual: true },
    ],
  },
  {
    key: 'comments',
    path: '/comments',
    title: 'Comments',
    noun: 'Comment',
    endpoint: '/v1/comments',
    canCreate: false,
    rowLabel: (r) => `${String(r.name)}: ${String(r.body).slice(0, 40)}`,
    columns: [
      { key: 'status', header: 'Status', render: (r) => (r.status === 'pending' ? <strong>Pending</strong> : String(r.status)) },
      { key: 'name', header: 'From' },
      { key: 'body', header: 'Comment', render: (r) => <span className="line-clamp-2 max-w-md">{String(r.body)}</span> },
      { key: 'article', header: 'Article', render: (r) => String((r.article as { title?: string } | undefined)?.title ?? '') },
    ],
    fields: [
      {
        name: 'status',
        label: 'Status',
        type: 'select',
        required: true,
        hint: 'Only approved comments are shown to readers.',
        options: [
          { value: 'pending', label: 'Pending' },
          { value: 'approved', label: 'Approved' },
          { value: 'rejected', label: 'Rejected' },
        ],
      },
    ],
  },
  {
    // The screen is NewsletterPage (search + CSV export); this entry gives it a route and its permission gate.
    key: 'newsletter',
    path: '/newsletter',
    title: 'Newsletter',
    noun: 'Subscriber',
    endpoint: '/v1/newsletter-subscribers',
    canCreate: false,
    columns: [
      { key: 'email', header: 'Email' },
      { key: 'locale', header: 'Language' },
    ],
    fields: [],
  },
  {
    key: 'ads',
    path: '/ads',
    title: 'Advertisements',
    noun: 'Advertisement',
    endpoint: '/v1/ads',
    canCreate: false,
    canDelete: false,
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Placement' },
      { key: 'image_url', header: 'Image', render: (r) => (r.image_url ? <img src={String(r.image_url)} alt="" className="h-10 max-w-32 rounded object-contain" /> : null) },
      { key: 'is_active', header: 'Live', render: (r) => yesNo(r.is_active) },
    ],
    fields: [
      { name: 'image_url', label: 'Image URL', hint: 'Full https address of the banner image.' },
      { name: 'link_url', label: 'Link URL', hint: 'Where a click goes.' },
      { name: 'alt', label: 'Alt text' },
      { name: 'is_active', label: 'Show on the site', type: 'checkbox', initial: false, hint: 'Needs an image.' },
    ],
  },
]
