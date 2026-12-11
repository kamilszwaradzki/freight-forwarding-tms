export class ApiError extends Error {
  readonly status: number
  readonly body: unknown

  constructor(status: number, body: unknown) {
    super(`API error ${status}`)
    this.status = status
    this.body = body
  }
}

interface CsrfTokenResponse {
  token: string
}

let csrfToken: string | null = null

const CSRF_EXEMPT_PATHS = new Set(['/login'])

const SAFE_METHODS = new Set(['GET', 'HEAD', 'OPTIONS', 'TRACE'])

export async function loadCsrfToken(): Promise<void> {
  const response = await api<CsrfTokenResponse>('/csrf-token')
  csrfToken = response.token
}

export function clearCsrfToken(): void {
  csrfToken = null
}

export async function api<T>(
  path: string,
  init: RequestInit = {},
): Promise<T> {
  const method = (init.method ?? 'GET').toUpperCase()
  const headers = new Headers(init.headers)

  headers.set('Accept', 'application/json')

  if (init.body !== undefined && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json')
  }

  if (!SAFE_METHODS.has(method) && !CSRF_EXEMPT_PATHS.has(path)) {
    if (csrfToken === null) {
      throw new Error('CSRF token is not initialized.')
    }

    headers.set('X-CSRF-Token', csrfToken)
  }

  const response = await fetch(`/api${path}`, {
    ...init,
    method,
    credentials: 'same-origin',
    headers,
  })

  const body = response.status === 204
    ? null
    : await response.json().catch(() => null)

  if (!response.ok) {
    throw new ApiError(response.status, body)
  }

  if (method === 'POST' && path === '/logout') {
    clearCsrfToken()
  }

  return body as T
}
