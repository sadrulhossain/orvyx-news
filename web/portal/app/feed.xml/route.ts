import { GET as localeFeed } from '../[locale]/feed.xml/route'
import { defaultLocale } from '../../lib/i18n'

export const revalidate = 3600

/** The default language's feed at the plain /feed.xml address (dotted paths skip the locale proxy). */
export const GET = (request: Request) => localeFeed(request, { params: Promise.resolve({ locale: defaultLocale }) })
