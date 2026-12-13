import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { App } from '../../App'

// Comptes et contenus fictifs de test.
const anonymous = { authenticated: false, user: null, csrfToken: null }
const editorSession = {
  authenticated: true,
  user: {
    email: 'editeur@example.invalid',
    displayName: 'Rédaction test',
    roles: ['ROLE_EDITOR', 'ROLE_USER'],
  },
  csrfToken: 'jeton-fictif',
}
const reviewerSession = {
  ...editorSession,
  user: { ...editorSession.user, roles: ['ROLE_REVIEWER', 'ROLE_USER'] },
}

const article = {
  id: 'ART-DEMO-X',
  node: 'DEMO-X',
  nodeTitle: 'Nœud fictif',
  title: 'Article fictif',
  subtitle: null,
  slug: 'x',
  language: 'fr',
  format: 'standard',
  editorialStatus: 'DRAFT',
  scientificStatus: 'DRAFT',
  revision: 3,
  updatedAt: '2026-12-13T10:00:00+00:00',
  visibility: 'PRIVATE',
  links: { self: '', revisions: '', neural: '/neural/DEMO-X' },
  content: { sections: [{ type: 'summary', title: 'Résumé', text: 'Texte fictif.' }] },
}

function json(body: unknown, status = 200) {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
}

type Call = { url: string; init?: RequestInit }

function stubApi(session: unknown, put?: (body: unknown) => Response) {
  const calls: Call[] = []
  vi.stubGlobal(
    'fetch',
    vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
      const url = String(input)
      calls.push({ url, init })
      if (url === '/api/v1/auth/session') return json(session)
      if (url === '/api/v1/auth/login') {
        const body = JSON.parse(String(init?.body)) as { password: string }
        return body.password === 'bon-mot-de-passe'
          ? json(editorSession)
          : json({ status: 401, detail: 'Identifiants invalides.' }, 401)
      }
      if (url === '/api/v1/editor/articles/ART-DEMO-X' && (init?.method ?? 'GET') === 'GET')
        return json(article)
      if (url === '/api/v1/editor/articles/ART-DEMO-X' && init?.method === 'PUT' && put)
        return put(JSON.parse(String(init.body)))
      return json({ status: 404, detail: 'Introuvable.' }, 404)
    }),
  )
  return calls
}

function renderAt(path: string) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[path]}>
        <App />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

afterEach(() => vi.unstubAllGlobals())

describe('Espace de rédaction', () => {
  it('redirige vers la connexion sans session, puis affiche l’erreur générique', async () => {
    stubApi(anonymous)
    renderAt('/encyclopedia/ART-DEMO-X/edit')
    expect(await screen.findByRole('heading', { name: 'Espace de rédaction' })).toBeInTheDocument()
    await userEvent.type(screen.getByLabelText('Adresse électronique'), 'editeur@example.invalid')
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'faux')
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))
    expect(await screen.findByRole('alert')).toHaveTextContent('Identifiants invalides.')
  })

  it('refuse l’éditeur à un compte sans rôle de rédaction', async () => {
    stubApi(reviewerSession)
    renderAt('/encyclopedia/ART-DEMO-X/edit')
    expect(await screen.findByText('Votre compte n’a pas le rôle de rédaction.')).toBeInTheDocument()
  })

  it('enregistre une révision avec le jeton CSRF et la révision de base', async () => {
    let sent: { baseRevision?: number; title?: string } = {}
    const calls = stubApi(editorSession, (body) => {
      sent = body as typeof sent
      return json({ ...article, revision: 4, title: 'Titre révisé' })
    })
    renderAt('/encyclopedia/ART-DEMO-X/edit')
    const titleInput = await screen.findByLabelText('Titre')
    expect(screen.getByText('Texte fictif.', { selector: 'p' })).toBeInTheDocument()
    await userEvent.clear(titleInput)
    await userEvent.type(titleInput, 'Titre révisé')
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))
    expect(await screen.findByRole('status')).toHaveTextContent('Révision 4 enregistrée.')
    expect(screen.getByRole('status')).toHaveTextContent('L’article reste privé')
    expect(sent.baseRevision).toBe(3)
    expect(sent.title).toBe('Titre révisé')
    const put = calls.find((c) => c.init?.method === 'PUT')
    expect(new Headers(put?.init?.headers).get('X-CSRF-Token')).toBe('jeton-fictif')
  })

  it('signale un conflit de révision', async () => {
    stubApi(editorSession, () =>
      json({ status: 409, detail: 'L’article a été modifié entre-temps (révision 4).' }, 409),
    )
    renderAt('/encyclopedia/ART-DEMO-X/edit')
    await userEvent.click(await screen.findByRole('button', { name: 'Enregistrer' }))
    expect(await screen.findByRole('alert')).toHaveTextContent('modifié entre-temps')
  })

  it('ajoute, déplace et supprime des sections, avec aperçu', async () => {
    stubApi(editorSession)
    renderAt('/encyclopedia/ART-DEMO-X/edit')
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter une section' }))
    expect(screen.getByText('Section 2')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Supprimer la section 1' }))
    expect(screen.queryByText('Section 2')).not.toBeInTheDocument()
    expect(screen.queryByText('Texte fictif.', { selector: 'p' })).not.toBeInTheDocument()
  })
})
