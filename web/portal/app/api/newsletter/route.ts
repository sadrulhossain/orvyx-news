import { forward } from '../../../lib/proxy'

/** Newsletter signup form -> API. */
export const POST = (request: Request) => forward(request, '/v1/newsletter', 'POST')
