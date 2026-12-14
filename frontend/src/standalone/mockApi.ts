// API simulée de la version autonome : sert un instantané du jeu de démonstration FICTIF (DEMO-*),
// produit par l'API réelle sur une base ne contenant que ce jeu. Aucun contenu du corpus n'y figure.
import type { Graph, GraphLink, GraphNode, Relation } from '../api/knowledge'
import snapshotJson from './demo-snapshot.json'

type ArticleEntry = {
  article: Record<string, unknown>
  revisions: Record<string, unknown>[]
  revisionContents: Record<string, Record<string, unknown>>
}

type Snapshot = {
  domains: { code: string; label: string; status: string }[]
  graph: Graph
  nodes: Record<string, Record<string, unknown> & { title: string; summary: string | null }>
  relations: Record<string, Relation[]>
  articles: Record<string, ArticleEntry>
  methodologies: unknown[]
}

const snapshot = snapshotJson as unknown as Snapshot

function json(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': status >= 400 ? 'application/problem+json' : 'application/json' },
  })
}

function problem(status: number, detail: string): Response {
  return json({ type: 'about:blank', title: status === 404 ? 'Not Found' : 'Error', status, detail }, status)
}

/** Sous-graphe induit : nœuds retenus et liens entre eux, degré recalculé (taille = degré). */
function subgraph(keep: Map<string, number | null>, extra: Partial<Graph> = {}): Graph {
  const links = snapshot.graph.links.filter((l) => keep.has(l.source) && keep.has(l.target))
  const degree = new Map<string, number>()
  for (const l of links) {
    degree.set(l.source, (degree.get(l.source) ?? 0) + 1)
    degree.set(l.target, (degree.get(l.target) ?? 0) + 1)
  }
  const nodes: GraphNode[] = snapshot.graph.nodes
    .filter((n) => keep.has(n.id))
    .map((n) => {
      const depth = keep.get(n.id)
      return {
        ...n,
        degree: degree.get(n.id) ?? 0,
        ...(depth === null || depth === undefined ? {} : { depth }),
      }
    })
  return { nodes, links, metric: snapshot.graph.metric, ...extra }
}

function neighbourhood(focus: string, depth: number): Graph {
  const max = Math.min(Math.max(depth, 0), 4)
  const adjacency = new Map<string, string[]>()
  for (const l of snapshot.graph.links as GraphLink[]) {
    adjacency.set(l.source, [...(adjacency.get(l.source) ?? []), l.target])
    adjacency.set(l.target, [...(adjacency.get(l.target) ?? []), l.source])
  }
  const seen = new Map<string, number | null>([[focus, 0]])
  let frontier = [focus]
  for (let d = 1; d <= max; d++) {
    const next: string[] = []
    for (const id of frontier) {
      for (const other of adjacency.get(id) ?? []) {
        if (!seen.has(other)) {
          seen.set(other, d)
          next.push(other)
        }
      }
    }
    frontier = next
  }
  return subgraph(seen, { focus, depth: max })
}

function route(url: URL, method: string): Response {
  const path = url.pathname.replace(/^\/api\/v1/, '')
  const q = url.searchParams
  if (method !== 'GET') {
    if (path === '/auth/login')
      return problem(401, 'Connexion indisponible dans la version de démonstration autonome.')
    return problem(403, 'Lecture seule dans la version de démonstration autonome.')
  }
  if (path === '/health')
    return json({ status: 'ok', service: 'riss-global-demo', apiVersion: 'v1', database: 'up' })
  if (path === '/auth/session') return json({ authenticated: false, user: null, csrfToken: null })
  if (path === '/domains') return json({ items: snapshot.domains })
  if (path === '/methodologies') return json({ items: snapshot.methodologies })
  if (path === '/graph/statistics')
    return json({ publicNodes: snapshot.graph.nodes.length, publicRelations: snapshot.graph.links.length })
  if (path === '/graph') {
    const domain = q.get('domain')
    if (!domain) return json(snapshot.graph)
    const keep = new Map<string, number | null>()
    for (const [id, node] of Object.entries(snapshot.nodes)) {
      const domains = (node.domains as string[] | undefined) ?? []
      if (node.primaryDomain === domain || domains.includes(domain)) keep.set(id, null)
    }
    return json(subgraph(keep))
  }
  if (path === '/graph/neighborhood') {
    const id = q.get('node') ?? ''
    if (!snapshot.nodes[id]) return problem(404, 'Nœud introuvable.')
    return json(neighbourhood(id, Number(q.get('depth') ?? 1)))
  }
  if (path === '/search') {
    const term = (q.get('q') ?? '').trim().toLocaleLowerCase('fr')
    if (term.length < 2) return problem(400, 'La recherche doit contenir entre 2 et 200 caractères.')
    const items = snapshot.graph.nodes.filter((n) => {
      const summary = snapshot.nodes[n.id]?.summary ?? ''
      return `${n.id} ${n.title} ${summary}`.toLocaleLowerCase('fr').includes(term)
    })
    return json({ query: term, items: items.slice(0, 10), page: 1, limit: 10, total: items.length, pages: 1 })
  }
  let m = /^\/nodes\/([^/]+)\/relations$/.exec(path)
  if (m) {
    const id = decodeURIComponent(m[1] ?? '')
    return snapshot.relations[id]
      ? json({ node: id, items: snapshot.relations[id] })
      : problem(404, 'Nœud introuvable.')
  }
  m = /^\/nodes\/([^/]+)$/.exec(path)
  if (m) {
    const node = snapshot.nodes[decodeURIComponent(m[1] ?? '')]
    return node ? json(node) : problem(404, 'Nœud introuvable.')
  }
  m = /^\/relations\/([^/]+)$/.exec(path)
  if (m) {
    const id = m[1]
    for (const list of Object.values(snapshot.relations)) {
      const found = list.find((r) => r.id === id)
      if (found) return json(found)
    }
    return problem(404, 'Relation introuvable.')
  }
  if (path === '/articles') {
    const items = Object.values(snapshot.articles).map((a) => {
      const copy = { ...a.article }
      delete copy.content
      return copy
    })
    return json({ items, page: 1, limit: 50, total: items.length, pages: 1 })
  }
  m = /^\/articles\/([^/]+)\/revisions\/(\d+)$/.exec(path)
  if (m) {
    const rev = snapshot.articles[decodeURIComponent(m[1] ?? '')]?.revisionContents[m[2] ?? '']
    return rev ? json(rev) : problem(404, 'Révision introuvable.')
  }
  m = /^\/articles\/([^/]+)\/revisions$/.exec(path)
  if (m) {
    const id = decodeURIComponent(m[1] ?? '')
    const entry = snapshot.articles[id]
    return entry ? json({ article: id, items: entry.revisions }) : problem(404, 'Article introuvable.')
  }
  m = /^\/articles\/([^/]+)$/.exec(path)
  if (m) {
    const entry = snapshot.articles[decodeURIComponent(m[1] ?? '')]
    return entry ? json(entry.article) : problem(404, 'Article introuvable.')
  }
  return problem(404, 'Ressource indisponible dans la version de démonstration.')
}

/** Remplace fetch pour les seules requêtes /api/ ; tout le reste passe au fetch d'origine. */
export function installMockApi(): void {
  const original = window.fetch.bind(window)
  window.fetch = async (input: RequestInfo | URL, init?: RequestInit) => {
    const raw = typeof input === 'string' ? input : input instanceof URL ? input.href : input.url
    if (!raw.startsWith('/api/')) return original(input, init)
    const method = (init?.method ?? (input instanceof Request ? input.method : 'GET')).toUpperCase()
    return route(new URL(raw, 'https://demo.invalid'), method)
  }
}
