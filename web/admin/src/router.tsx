import type { ComponentType } from 'react'
import { createBrowserRouter } from 'react-router'
import { RequireAuth, RequirePermission } from './auth/guards'
import { CrudPage, type CrudConfig } from './components/CrudPage'
import { GalleryUploader } from './components/GalleryUploader'
import { AppShell } from './layout/AppShell'
import { messages } from './messagesConfig'
import { modules } from './modules'
import { Callback, SignedOut } from './pages/auth'
import { ArticleEditor } from './pages/ArticleEditor'
import { ArticlesPage } from './pages/Articles'
import { Dashboard } from './pages/Dashboard'
import { NotFound } from './pages/errors'
import { HomepagePage } from './pages/Homepage'
import { MessagesPage } from './pages/Messages'
import { NewsletterPage } from './pages/Newsletter'
import { ProfilePage } from './pages/Profile'
import { SettingsPage } from './pages/Settings'
import { about, hero, settings } from './settingsConfig'
import { Showcase } from './showcase'

/** Plain CrudPage plus the gallery's bulk uploader above it. */
function GalleryPage({ config }: { config: CrudConfig }) {
  return (
    <div className="space-y-4">
      <GalleryUploader endpoint={config.endpoint} />
      <CrudPage config={config} />
    </div>
  )
}

/** Modules that need more than the plain page; everything else renders CrudPage directly. */
const pages: Record<string, ComponentType<{ config: CrudConfig }>> = { gallery: GalleryPage, articles: () => <ArticlesPage />, newsletter: () => <NewsletterPage /> }

export const router = createBrowserRouter([
  // Public: the OAuth redirect target, the post-logout page and the theme showcase.
  { path: '/auth/callback', element: <Callback /> },
  { path: '/signed-out', element: <SignedOut /> },
  { path: '/showcase', element: <Showcase /> },

  // Everything else needs a session; each page also needs its permission (403 otherwise).
  {
    element: (
      <RequireAuth>
        <AppShell />
      </RequireAuth>
    ),
    children: [
      {
        index: true,
        element: (
          <RequirePermission permission="dashboard.view">
            <Dashboard />
          </RequirePermission>
        ),
      },
      // The article editor is a full page (the list is ArticlesPage, from `pages` above).
      { path: 'articles/new', element: <RequirePermission permission="articles.create"><ArticleEditor /></RequirePermission> },
      { path: 'articles/:id', element: <RequirePermission permission="articles.view"><ArticleEditor /></RequirePermission> },
      { path: 'homepage', element: <RequirePermission permission="homepage.view"><HomepagePage /></RequirePermission> },
      ...modules.map((config) => {
        const Page = pages[config.key] ?? CrudPage

        return {
          path: config.path.slice(1),
          element: (
            <RequirePermission permission={`${config.key}.view`}>
              <Page config={config} />
            </RequirePermission>
          ),
        }
      }),
      {
        path: about.path.slice(1),
        element: (
          <RequirePermission permission={`${about.key}.view`}>
            <SettingsPage config={about} />
          </RequirePermission>
        ),
      },
      {
        path: hero.path.slice(1),
        element: (
          <RequirePermission permission={`${hero.key}.view`}>
            <SettingsPage config={hero} />
          </RequirePermission>
        ),
      },
      {
        path: settings.path.slice(1),
        element: (
          <RequirePermission permission={`${settings.key}.view`}>
            <SettingsPage config={settings} />
          </RequirePermission>
        ),
      },
      {
        path: messages.path.slice(1),
        element: (
          <RequirePermission permission={`${messages.key}.view`}>
            <MessagesPage config={messages} />
          </RequirePermission>
        ),
      },
      // Own profile: any signed-in user, no permission.
      { path: 'profile', element: <ProfilePage /> },
      { path: '*', element: <NotFound /> },
    ],
  },
])
