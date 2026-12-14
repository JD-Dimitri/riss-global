// Client de l'API publique en lecture /api/v1 (F3). Aucune donnée privée n'est exposée par l'API.

export type EpistemicStatus = 'FE' | 'FR' | 'HYP' | 'CTR' | 'INV' | 'PL' | 'INC' | 'REF'

export type Domain = { code: string; label: string; status: 'VALIDATED' | 'PROPOSED' | string }

export type NodeSummary = {
  id: string
  type: string
  title: string
  slug: string
  primaryDomain: string | null
  epistemicStatus: EpistemicStatus
  validationStatus: string
}

export type GraphNode = NodeSummary & { degree: number; depth?: number | null }

export type GraphLink = {
  id: string
  source: string
  target: string
  type: string
  direction: string
  epistemicStatus: EpistemicStatus
  validationStatus: string
  causalClaim: boolean
}

export type Graph = {
  nodes: GraphNode[]
  links: GraphLink[]
  metric: { size: string; explanation: string }
  focus?: string
  depth?: number
}

export type Relation = GraphLink & {
  targetKind: 'node' | 'domain' | string
  description: string | null
  justification: string | null
  epistemicLabel: string
  origin: string
  sources: { title: string; type: string; authors: string | null; year: number | null; url: string | null }[]
}

export type NodeDetail = NodeSummary & {
  summary: string | null
  investigations: string | null
  domains: string[]
  origin: string
  restitution: string
  epistemicLabel: string
  resolvedFrom?: string
  article: { id: string; title: string } | null
}

export type ArticleSection = {
  type: string
  title?: string
  text?: string
  items?: string[]
}

export type ArticleContent = { sections?: ArticleSection[] }

export type ArticleSummary = {
  id: string
  node: string
  title: string
  subtitle: string | null
  slug: string
  language: string
  format: string
  editorialStatus: string
  scientificStatus: string
  revision: number
  updatedAt: string
  links: { self: string; revisions: string; neural: string }
}

export type Article = ArticleSummary & { content: ArticleContent | null }

export type Revision = {
  number: number
  title: string
  author: string
  comment: string | null
  createdAt: string
  content?: ArticleContent
}

export type Page<T> = { items: T[]; page: number; limit: number; total: number; pages: number }

export class ApiError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.status = status
  }
}

async function getJson<T>(path: string, signal?: AbortSignal): Promise<T> {
  const response = await fetch(path, {
    signal,
    headers: { Accept: 'application/json' },
    credentials: 'same-origin',
  })
  if (!response.ok) {
    let detail = `HTTP ${response.status}`
    try {
      const problem = (await response.json()) as { detail?: string; title?: string }
      detail = problem.detail ?? problem.title ?? detail
    } catch {
      // réponse non JSON : on garde le code HTTP
    }
    throw new ApiError(response.status, detail)
  }
  return (await response.json()) as T
}

export const enc = encodeURIComponent

export const api = {
  domains: (signal?: AbortSignal) => getJson<{ items: Domain[] }>('/api/v1/domains', signal),
  graph: (domain: string | null, signal?: AbortSignal) =>
    getJson<Graph>(`/api/v1/graph${domain ? `?domain=${enc(domain)}` : ''}`, signal),
  neighborhood: (node: string, depth: number, signal?: AbortSignal) =>
    getJson<Graph>(`/api/v1/graph/neighborhood?node=${enc(node)}&depth=${depth}`, signal),
  node: (id: string, signal?: AbortSignal) => getJson<NodeDetail>(`/api/v1/nodes/${enc(id)}`, signal),
  nodeRelations: (id: string, signal?: AbortSignal) =>
    getJson<{ node: string; items: Relation[] }>(`/api/v1/nodes/${enc(id)}/relations`, signal),
  relation: (id: string, signal?: AbortSignal) => getJson<Relation>(`/api/v1/relations/${enc(id)}`, signal),
  articles: (page: number, signal?: AbortSignal) =>
    getJson<Page<ArticleSummary>>(`/api/v1/articles?page=${page}&limit=50`, signal),
  article: (id: string, signal?: AbortSignal) => getJson<Article>(`/api/v1/articles/${enc(id)}`, signal),
  revisions: (id: string, signal?: AbortSignal) =>
    getJson<{ article: string; items: Revision[] }>(`/api/v1/articles/${enc(id)}/revisions`, signal),
  revision: (id: string, n: number, signal?: AbortSignal) =>
    getJson<Revision>(`/api/v1/articles/${enc(id)}/revisions/${n}`, signal),
  search: (q: string, signal?: AbortSignal) =>
    getJson<{ query: string; items: NodeSummary[]; total: number }>(
      `/api/v1/search?q=${enc(q)}&limit=10`,
      signal,
    ),
}
