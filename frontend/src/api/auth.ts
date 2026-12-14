import { ApiError } from './knowledge'

export type SessionUser = { email: string; displayName: string; roles: string[] }
export type Session = { authenticated: boolean; user: SessionUser | null; csrfToken: string | null }

async function problem(response: Response): Promise<ApiError> {
  let detail = `HTTP ${response.status}`
  try {
    const body = (await response.json()) as { detail?: string }
    detail = body.detail ?? detail
  } catch {
    // corps non JSON
  }
  return new ApiError(response.status, detail)
}

/** Requête JSON de l'espace de rédaction : cookie de session et, pour l'écriture, jeton CSRF. */
export async function sendJson<T>(
  method: string,
  path: string,
  body?: unknown,
  csrfToken?: string | null,
): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (csrfToken) headers['X-CSRF-Token'] = csrfToken
  const response = await fetch(path, {
    method,
    headers,
    credentials: 'same-origin',
    body: body === undefined ? undefined : JSON.stringify(body),
  })
  if (!response.ok) throw await problem(response)
  if (response.status === 204) return undefined as T
  return (await response.json()) as T
}

export const auth = {
  session: () => sendJson<Session>('GET', '/api/v1/auth/session'),
  login: (email: string, password: string) =>
    sendJson<Session>('POST', '/api/v1/auth/login', { email, password }),
  logout: (csrfToken: string | null) => sendJson<void>('POST', '/api/v1/auth/logout', undefined, csrfToken),
}

export function isEditor(session: Session | undefined): boolean {
  const roles = session?.user?.roles ?? []
  return roles.includes('ROLE_EDITOR') || roles.includes('ROLE_ADMIN')
}
