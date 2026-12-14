import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { App } from '../../App'

// Données fictives de test (aucun contenu du corpus).
const graph = {
  nodes: [
    {
      id: 'DEMO-A',
      type: 'phenomenon',
      title: 'Nœud fictif A',
      slug: 'a',
      primaryDomain: 'ZZ',
      epistemicStatus: 'HYP',
      validationStatus: 'DRAFT',
      degree: 2,
    },
    {
      id: 'DEMO-B',
      type: 'actor',
      title: 'Nœud fictif B',
      slug: 'b',
      primaryDomain: 'ZZ',
      epistemicStatus: 'INV',
      validationStatus: 'DRAFT',
      degree: 1,
    },
    {
      id: 'DEMO-C',
      type: 'actor',
      title: 'Nœud fictif C',
      slug: 'c',
      primaryDomain: 'ZZ',
      epistemicStatus: 'CTR',
      validationStatus: 'DRAFT',
      degree: 1,
    },
  ],
  links: [
    {
      id: '00000000-0000-7000-8000-000000000001',
      source: 'DEMO-A',
      target: 'DEMO-B',
      type: 'INFLUENCES',
      direction: 'DIRECTED',
      epistemicStatus: 'HYP',
      validationStatus: 'DRAFT',
      causalClaim: true,
    },
    {
      id: '00000000-0000-7000-8000-000000000002',
      source: 'DEMO-A',
      target: 'DEMO-C',
      type: 'ASSOCIATED_WITH',
      direction: 'SYMMETRIC',
      epistemicStatus: 'CTR',
      validationStatus: 'DRAFT',
      causalClaim: false,
    },
  ],
  metric: {
    size: 'degree',
    explanation: 'Taille = nombre de relations visibles ; aucune importance morale ni causale.',
  },
}

const nodeB = {
  ...graph.nodes[1],
  summary: 'Résumé fictif.',
  investigations: null,
  domains: ['ZZ'],
  origin: 'IA',
  restitution: 'NEW',
  epistemicLabel: 'À investiguer',
  article: null,
}

const relationsB = {
  node: 'DEMO-B',
  items: [
    {
      ...graph.links[0],
      targetKind: 'node',
      description: null,
      justification: 'Justification fictive.',
      epistemicLabel: 'Hypothèse',
      origin: 'IA',
      sources: [],
    },
  ],
}

function json(body: unknown, status = 200) {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
}

function stubApi() {
  const fetchMock = vi.fn(async (input: RequestInfo | URL, _init?: RequestInit) => {
    const url = String(input)
    if (url.startsWith('/api/v1/domains'))
      return json({ items: [{ code: 'ZZ', label: 'Domaine fictif', status: 'VALIDATED' }] })
    if (url.startsWith('/api/v1/graph/neighborhood')) return json({ ...graph, focus: 'DEMO-B', depth: 2 })
    if (url.startsWith('/api/v1/graph')) return json(graph)
    if (url === '/api/v1/nodes/DEMO-B') return json(nodeB)
    if (url === '/api/v1/nodes/DEMO-B/relations') return json(relationsB)
    if (url.startsWith('/api/v1/nodes/'))
      return json({ type: 'about:blank', title: 'Not Found', status: 404, detail: 'Nœud introuvable.' }, 404)
    if (url.startsWith('/api/v1/search'))
      return json({ query: 'fictif', items: [graph.nodes[2]], page: 1, limit: 10, total: 1, pages: 1 })
    return json({}, 404)
  })
  vi.stubGlobal('fetch', fetchMock)
  return fetchMock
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

describe('RISS NEURAL', () => {
  it('résout un lien permanent et affiche le QR code du nœud', async () => {
    stubApi()
    renderAt('/n/DEMO-B')
    expect(await screen.findByRole('heading', { name: 'Nœud fictif B' })).toBeInTheDocument()
    expect(await screen.findByRole('img', { name: 'QR code du lien permanent : DEMO-B' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: /\/n\/DEMO-B$/ })).toHaveAttribute('href', '/n/DEMO-B')
  })

  it('n’affiche ni lien public ni QR pour une reconstruction (L6)', async () => {
    const fetchMock = stubApi()
    const base = fetchMock.getMockImplementation()
    fetchMock.mockImplementation(async (input: RequestInfo | URL) =>
      String(input) === '/api/v1/nodes/DEMO-B' ? json({ ...nodeB, restitution: 'REC' }) : base!(input),
    )
    renderAt('/neural/DEMO-B')
    expect(
      await screen.findByText('Reconstruction : pas de lien public ni de QR code (L6).'),
    ).toBeInTheDocument()
    expect(screen.queryByRole('img', { name: /QR code/ })).not.toBeInTheDocument()
  })

  it('n’offre pas la création de relation sans session de rédaction', async () => {
    stubApi()
    renderAt('/neural/DEMO-B')
    expect(await screen.findByRole('heading', { name: 'Nœud fictif B' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Ajouter une relation' })).not.toBeInTheDocument()
  })

  it('crée une relation depuis la fiche quand on est rédacteur', async () => {
    const fetchMock = stubApi()
    const base = fetchMock.getMockImplementation()
    fetchMock.mockImplementation(async (input: RequestInfo | URL, init?: RequestInit) => {
      const url = String(input)
      if (url === '/api/v1/auth/session')
        return json({
          authenticated: true,
          user: { email: 'editeur@example.invalid', displayName: 'Rédaction test', roles: ['ROLE_EDITOR'] },
          csrfToken: 'jeton-fictif',
        })
      if (url === '/api/v1/editor/relations' && init?.method === 'POST') return json({ id: 'r-new' }, 201)
      return base!(input)
    })
    renderAt('/neural/DEMO-B')
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter une relation' }))
    const form = screen.getByRole('form', { name: 'Nouvelle relation' })
    expect(within(form).queryByRole('option', { name: /^FE/ })).not.toBeInTheDocument()
    await userEvent.type(within(form).getByLabelText('Identifiant de l’entrée cible'), 'DEMO-A')
    await userEvent.selectOptions(within(form).getByLabelText('Type de relation'), 'IMPACTS')
    expect(within(form).getByLabelText(/Justification \(obligatoire/)).toBeRequired()
    await userEvent.type(within(form).getByLabelText(/Justification/), 'Justification fictive.')
    await userEvent.click(within(form).getByRole('button', { name: 'Créer la relation' }))
    expect(await within(form).findByText('Relation créée en brouillon.')).toBeInTheDocument()
    const call = fetchMock.mock.calls.find(([u]) => String(u) === '/api/v1/editor/relations')
    expect(call).toBeDefined()
    const init = call![1] as RequestInit
    expect((init.headers as Record<string, string>)['X-CSRF-Token']).toBe('jeton-fictif')
    expect(JSON.parse(String(init.body))).toMatchObject({
      source: 'DEMO-B',
      target: 'DEMO-A',
      type: 'IMPACTS',
      epistemicStatus: 'HYP',
      justification: 'Justification fictive.',
    })
  })

  it('n’offre « Ajouter un item » qu’à la rédaction', async () => {
    stubApi()
    renderAt('/neural')
    await screen.findByRole('list', { name: 'Nœuds du graphe' })
    expect(screen.queryByRole('button', { name: 'Ajouter un item' })).not.toBeInTheDocument()
  })

  it('ajoute un item privé pris en compte dans un domaine, verbatim inchangé', async () => {
    const fetchMock = stubApi()
    const base = fetchMock.getMockImplementation()
    fetchMock.mockImplementation(async (input: RequestInfo | URL, init?: RequestInit) => {
      const url = String(input)
      if (url === '/api/v1/auth/session')
        return json({
          authenticated: true,
          user: { email: 'editeur@example.invalid', displayName: 'Rédaction test', roles: ['ROLE_EDITOR'] },
          csrfToken: 'jeton-fictif',
        })
      if (url === '/api/v1/editor/inbox' && init?.method === 'POST') {
        const body = JSON.parse(String(init.body)) as Record<string, unknown>
        return json({ ...body, id: 'INB-P-0000000001', visibility: 'PRIVATE', triageStatus: 'RECEIVED' }, 201)
      }
      return base!(input)
    })
    renderAt('/neural')
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter un item' }))
    const form = screen.getByRole('form', { name: 'Ajouter un item' })
    expect(within(form).queryByRole('option', { name: /IA/ })).not.toBeInTheDocument()
    await userEvent.selectOptions(within(form).getByLabelText('Prendre en compte dans'), 'DOMAIN')
    await userEvent.selectOptions(within(form).getByLabelText('Domaine'), 'ZZ')
    await userEvent.type(within(form).getByLabelText('Information (verbatim)'), ' Idée fictive ')
    await userEvent.click(within(form).getByRole('button', { name: 'Valider' }))
    expect(
      await within(form).findByText(
        'Pris en compte dans le domaine ZZ : brouillon privé INB-P-0000000001, à trier.',
      ),
    ).toBeInTheDocument()
    const call = fetchMock.mock.calls.find(([u]) => String(u) === '/api/v1/editor/inbox')
    const init = call![1] as RequestInit
    expect((init.headers as Record<string, string>)['X-CSRF-Token']).toBe('jeton-fictif')
    expect(JSON.parse(String(init.body))).toEqual({
      verbatim: ' Idée fictive ',
      kind: 'IDEA',
      target: 'DOMAIN',
      targetRef: 'ZZ',
      origin: 'ORI',
    })
  })

  it('bascule sur la vue texte sans WebGL et liste les nœuds par degré', async () => {
    stubApi()
    renderAt('/neural')
    expect(await screen.findByRole('heading', { name: 'RISS NEURAL' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Vue 3D' })).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Vue texte' })).toHaveAttribute('aria-pressed', 'true')
    const list = await screen.findByRole('list', { name: 'Nœuds du graphe' })
    const items = within(list).getAllByRole('listitem')
    expect(items[0]).toHaveTextContent('Nœud fictif A')
    expect(items[0]).toHaveTextContent('2 relation(s)')
    expect(screen.getByText(/aucune importance morale ni causale/)).toBeInTheDocument()
    expect(screen.getByText('3 nœud(s), 2 lien(s) affichés.')).toBeInTheDocument()
  })

  it('propose les domaines en filtre', async () => {
    stubApi()
    renderAt('/neural')
    expect(await screen.findByRole('option', { name: 'ZZ · Domaine fictif' })).toBeInTheDocument()
  })

  it('ouvre la fiche d’un nœud avec ses relations, statuts et justification', async () => {
    const fetchMock = stubApi()
    renderAt('/neural')
    await userEvent.click(await screen.findByRole('button', { name: 'Nœud fictif B' }))
    expect(await screen.findByRole('heading', { name: 'Nœud fictif B' })).toBeInTheDocument()
    expect(screen.getByText('Résumé fictif.')).toBeInTheDocument()
    expect(await screen.findByText('Justification fictive.')).toBeInTheDocument()
    expect(screen.getByText(/affirmation causale/)).toBeInTheDocument()
    expect(screen.getByText('Aucune source rattachée.')).toBeInTheDocument()
    expect(fetchMock).toHaveBeenCalledWith(
      expect.stringContaining('/api/v1/graph/neighborhood?node=DEMO-B&depth=2'),
      expect.anything(),
    )
    expect(screen.getByLabelText('Profondeur du voisinage')).toHaveValue('2')
  })

  it('signale un nœud introuvable ou non public', async () => {
    stubApi()
    renderAt('/neural/PRIV-X')
    expect(
      await screen.findByText('Ce nœud est introuvable ou non public.', { selector: 'aside p' }),
    ).toBeInTheDocument()
  })

  it('recherche un nœud et y navigue', async () => {
    stubApi()
    renderAt('/neural')
    await userEvent.type(await screen.findByLabelText('Rechercher un nœud ou un thème'), 'fictif')
    await userEvent.click(screen.getByRole('button', { name: 'OK' }))
    const results = await screen.findByRole('list', { name: 'Résultats de recherche' })
    expect(within(results).getByRole('button', { name: 'Nœud fictif C' })).toBeInTheDocument()
  })

  it('recherche un thème et filtre le graphe sur ce domaine', async () => {
    const fetchMock = stubApi()
    renderAt('/neural')
    await userEvent.type(await screen.findByLabelText('Rechercher un nœud ou un thème'), 'fictif')
    await userEvent.click(screen.getByRole('button', { name: 'OK' }))
    const themes = await screen.findByRole('list', { name: 'Thèmes trouvés' })
    await userEvent.click(within(themes).getByRole('button', { name: 'Thème ZZ : Domaine fictif' }))
    expect(fetchMock).toHaveBeenCalledWith('/api/v1/graph?domain=ZZ', expect.anything())
  })

  it('n’active « Étaler » qu’en vue 3D', async () => {
    stubApi()
    renderAt('/neural')
    await screen.findByRole('list', { name: 'Nœuds du graphe' })
    expect(screen.getByRole('button', { name: 'Étaler' })).toBeDisabled()
  })

  it('masque un type de nœud et recalcule la taille sur les relations visibles', async () => {
    stubApi()
    renderAt('/neural')
    await screen.findByRole('list', { name: 'Nœuds du graphe' })
    await userEvent.click(screen.getByRole('tab', { name: 'Types' }))
    await userEvent.click(screen.getByRole('checkbox', { name: /phenomenon/ }))
    const list = screen.getByRole('list', { name: 'Nœuds du graphe' })
    expect(within(list).queryByText('Nœud fictif A')).not.toBeInTheDocument()
    expect(within(list).getAllByRole('listitem')[0]).toHaveTextContent('0 relation(s)')
    await userEvent.click(screen.getByRole('tab', { name: 'Filtres' }))
    expect(screen.getByText('2 nœud(s), 0 lien(s) affichés.')).toBeInTheDocument()
  })

  it('liste les domaines du graphe et filtre la vue globale sur l’un d’eux', async () => {
    const fetchMock = stubApi()
    renderAt('/neural')
    await screen.findByRole('list', { name: 'Nœuds du graphe' })
    await userEvent.click(screen.getByRole('tab', { name: 'Domaines' }))
    await userEvent.click(await screen.findByRole('button', { name: 'ZZ · Domaine fictif' }))
    expect(fetchMock).toHaveBeenCalledWith('/api/v1/graph?domain=ZZ', expect.anything())
  })

  it('liste les sphères rattachées au nœud touché, avec leurs informations', async () => {
    stubApi()
    renderAt('/neural/DEMO-B')
    const section = await screen.findByRole('region', { name: 'Sphères rattachées (1)' })
    expect(within(section).getByRole('button', { name: 'Nœud fictif A' })).toBeInTheDocument()
    expect(within(section).getByText(/← INFLUENCES · .* · domaine ZZ · Hypothèse/)).toBeInTheDocument()
  })

  it('affiche toutes les sphères d’un domaine choisi avec leurs informations', async () => {
    stubApi()
    renderAt('/neural')
    await screen.findByRole('list', { name: 'Nœuds du graphe' })
    await userEvent.click(screen.getByRole('tab', { name: 'Domaines' }))
    await userEvent.click(await screen.findByRole('button', { name: 'ZZ · Domaine fictif' }))
    const section = await screen.findByRole('region', { name: 'Domaine ZZ : Domaine fictif' })
    expect(
      within(section).getByText('3 sphère(s) rattachée(s). Touchez-en une pour ouvrir sa fiche.'),
    ).toBeInTheDocument()
    expect(within(section).getAllByRole('listitem')).toHaveLength(3)
    expect(within(section).getByText(/domaine ZZ · Controverse/)).toBeInTheDocument()
  })

  it('colore et regroupe par domaine', async () => {
    stubApi()
    renderAt('/neural')
    await screen.findByRole('list', { name: 'Nœuds du graphe' })
    await userEvent.click(screen.getByRole('radio', { name: 'Domaine principal' }))
    expect(screen.getByText('ZZ · Domaine fictif', { selector: 'li' })).toBeInTheDocument()
    await userEvent.click(screen.getByRole('checkbox', { name: 'Regrouper par domaine' }))
    expect(screen.getByRole('list', { name: 'Nœuds du domaine ZZ' })).toBeInTheDocument()
  })

  it('replie et déplie les panneaux sur mobile', async () => {
    stubApi()
    renderAt('/neural')
    const toggle = await screen.findByRole('button', { name: 'Recherche et filtres' })
    expect(toggle).toHaveAttribute('aria-expanded', 'false')
    await userEvent.click(toggle)
    expect(screen.getByRole('button', { name: 'Masquer la recherche et les filtres' })).toHaveAttribute(
      'aria-expanded',
      'true',
    )
    expect(screen.getByRole('button', { name: 'Replier la fiche' })).toHaveAttribute('aria-expanded', 'true')
  })
})
