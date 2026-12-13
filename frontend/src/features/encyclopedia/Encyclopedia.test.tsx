import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { App } from '../../App'

// Données fictives de test (aucun contenu du corpus).
const summary = {
  id: 'ART-DEMO-X',
  node: 'DEMO-X',
  title: 'Article fictif',
  subtitle: 'Sous-titre fictif',
  slug: 'article-fictif',
  language: 'fr',
  format: 'standard',
  editorialStatus: 'DRAFT',
  scientificStatus: 'DRAFT',
  revision: 2,
  updatedAt: '2026-12-13T10:00:00+00:00',
  links: {
    self: '/api/v1/articles/ART-DEMO-X',
    revisions: '/api/v1/articles/ART-DEMO-X/revisions',
    neural: '/neural/DEMO-X',
  },
}

const content = (label: string) => ({
  sections: [
    { type: 'notice', text: 'Avertissement fictif.' },
    { type: 'summary', title: 'Résumé', text: `Texte ${label}.` },
    { type: 'bibliography', title: 'Bibliographie', items: [] },
  ],
})

function json(body: unknown, status = 200) {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
}

function stubApi() {
  vi.stubGlobal(
    'fetch',
    vi.fn(async (input: RequestInfo | URL) => {
      const url = String(input)
      if (url.startsWith('/api/v1/articles?'))
        return json({ items: [summary], page: 1, limit: 50, total: 1, pages: 1 })
      if (url === '/api/v1/articles/ART-DEMO-X') return json({ ...summary, content: content('courant') })
      if (url === '/api/v1/articles/ART-DEMO-X/revisions')
        return json({
          article: 'ART-DEMO-X',
          items: [
            {
              number: 1,
              title: 'Article fictif',
              author: 'test',
              comment: 'Création',
              createdAt: '2026-12-12T09:00:00+00:00',
            },
            {
              number: 2,
              title: 'Article fictif',
              author: 'test',
              comment: null,
              createdAt: '2026-12-13T10:00:00+00:00',
            },
          ],
        })
      if (url === '/api/v1/articles/ART-DEMO-X/revisions/1')
        return json({
          number: 1,
          title: 'Article fictif',
          author: 'test',
          comment: 'Création',
          createdAt: '2026-12-12T09:00:00+00:00',
          content: content('ancien'),
        })
      return json({ title: 'Not Found', status: 404, detail: 'Article introuvable.' }, 404)
    }),
  )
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

describe('Encyclopédie', () => {
  it('liste les articles publics avec leurs statuts', async () => {
    stubApi()
    renderAt('/encyclopedia')
    const link = await screen.findByRole('link', { name: 'Article fictif' })
    expect(link).toHaveAttribute('href', '/encyclopedia/ART-DEMO-X')
    const list = screen.getByRole('list', { name: 'Articles' })
    expect(within(list).getByText(/révision 2 · éditorial DRAFT · scientifique DRAFT/)).toBeInTheDocument()
  })

  it('affiche un article, son avertissement et le lien vers RISS NEURAL', async () => {
    stubApi()
    renderAt('/encyclopedia/ART-DEMO-X')
    expect(await screen.findByRole('heading', { level: 1, name: 'Article fictif' })).toBeInTheDocument()
    expect(screen.getByRole('note')).toHaveTextContent('Avertissement fictif.')
    expect(screen.getByText('Texte courant.')).toBeInTheDocument()
    expect(screen.getByText('Aucun élément pour l’instant.')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Voir dans RISS NEURAL' })).toHaveAttribute(
      'href',
      '/neural/DEMO-X',
    )
  })

  it('affiche une ancienne révision en le signalant', async () => {
    stubApi()
    renderAt('/encyclopedia/ART-DEMO-X')
    await userEvent.click(await screen.findByRole('link', { name: 'Révision 1' }))
    expect(await screen.findByText('Texte ancien.')).toBeInTheDocument()
    expect(screen.getByRole('status')).toHaveTextContent('révision 1, qui n’est pas la version courante (2)')
  })

  it('signale un article introuvable ou non public', async () => {
    stubApi()
    renderAt('/encyclopedia/ART-PRIVE')
    expect(await screen.findByText('Cet article est introuvable ou non public.')).toBeInTheDocument()
  })
})
