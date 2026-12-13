import { useQuery } from '@tanstack/react-query'
import { useCallback, useState, type FormEvent } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { api, ApiError, type Graph, type GraphLink } from '../../api/knowledge'
import { GraphCanvas } from './GraphCanvas'
import { EPISTEMIC, epistemicLabel } from './legend'
import { LinkPanel, NodePanel } from './NodePanel'
import { hasWebGL } from './webgl'

type View = '3d' | 'text'

/**
 * RISS NEURAL, espace de travail (atlas, planche 03) :
 * panneau gauche (recherche, filtres, légende), graphe central, fiche du nœud à droite.
 * Une vue texte équivalente est toujours disponible (accessibilité, absence de WebGL).
 */
export function NeuralPage() {
  const { nodeId } = useParams()
  const navigate = useNavigate()
  const [webgl] = useState(hasWebGL)
  const [view, setView] = useState<View>(webgl ? '3d' : 'text')
  const [domain, setDomain] = useState<string>('')
  const [depth, setDepth] = useState(2)
  const [selectedLink, setSelectedLink] = useState<GraphLink | null>(null)

  const domains = useQuery({ queryKey: ['domains'], queryFn: ({ signal }) => api.domains(signal) })
  const graph = useQuery({
    queryKey: nodeId ? ['neighborhood', nodeId, depth] : ['graph', domain],
    queryFn: ({ signal }) =>
      nodeId ? api.neighborhood(nodeId, depth, signal) : api.graph(domain || null, signal),
  })

  const selectNode = useCallback(
    (id: string) => {
      setSelectedLink(null)
      void navigate(`/neural/${encodeURIComponent(id)}`)
    },
    [navigate],
  )

  return (
    <div className="flex min-h-screen flex-col bg-riss-bg lg:h-screen">
      <header className="flex flex-wrap items-center gap-4 border-b border-riss-line px-4 py-3">
        <Link to="/" className="text-xs tracking-[0.3em] text-riss-cyan uppercase">
          RISS GLOBAL
        </Link>
        <h1 className="text-lg font-semibold">RISS NEURAL</h1>
        <Link to="/encyclopedia" className="text-sm hover:text-riss-cyan">
          Encyclopédie
        </Link>
        <div role="group" aria-label="Mode d’affichage" className="ml-auto flex gap-1 text-sm">
          <button
            type="button"
            aria-pressed={view === '3d'}
            disabled={!webgl}
            title={webgl ? undefined : 'WebGL indisponible sur cet appareil'}
            onClick={() => setView('3d')}
            className="rounded border border-riss-line px-3 py-1 aria-pressed:border-riss-cyan disabled:opacity-40"
          >
            Vue 3D
          </button>
          <button
            type="button"
            aria-pressed={view === 'text'}
            onClick={() => setView('text')}
            className="rounded border border-riss-line px-3 py-1 aria-pressed:border-riss-cyan"
          >
            Vue texte
          </button>
        </div>
      </header>

      <div className="grid flex-1 grid-cols-1 lg:min-h-0 lg:grid-cols-[17rem_1fr_22rem]">
        <aside
          aria-label="Recherche et filtres"
          className="flex flex-col gap-5 border-riss-line p-4 lg:order-first lg:overflow-y-auto lg:border-r"
        >
          <SearchBox onSelect={selectNode} />
          {nodeId ? (
            <div className="flex flex-col gap-2 text-sm">
              <label htmlFor="depth">Profondeur du voisinage</label>
              <select
                id="depth"
                value={depth}
                onChange={(e) => setDepth(Number(e.target.value))}
                className="rounded border border-riss-line bg-riss-panel px-2 py-1"
              >
                {[1, 2, 3, 4].map((d) => (
                  <option key={d} value={d}>
                    {d}
                  </option>
                ))}
              </select>
              <Link to="/neural" className="text-riss-cyan underline">
                Revenir à la vue globale
              </Link>
            </div>
          ) : (
            <div className="flex flex-col gap-2 text-sm">
              <label htmlFor="domain">Domaine</label>
              <select
                id="domain"
                value={domain}
                onChange={(e) => setDomain(e.target.value)}
                className="rounded border border-riss-line bg-riss-panel px-2 py-1"
              >
                <option value="">Tous les domaines</option>
                {domains.data?.items.map((d) => (
                  <option key={d.code} value={d.code}>
                    {d.code} · {d.label}
                    {d.status === 'PROPOSED' ? ' (proposé)' : ''}
                  </option>
                ))}
              </select>
            </div>
          )}
          <Legend graph={graph.data} />
        </aside>

        <main
          className="relative order-first h-[60vh] min-w-0 overflow-hidden border-b border-riss-line lg:h-auto lg:border-b-0"
          aria-label="Graphe"
        >
          {graph.isPending ? <p className="p-6 text-sm text-riss-muted">Chargement du graphe…</p> : null}
          {graph.isError ? (
            <p role="alert" className="p-6 text-sm text-riss-muted">
              {graph.error instanceof ApiError && graph.error.status === 404
                ? 'Ce nœud est introuvable ou non public.'
                : 'Le graphe n’a pas pu être chargé.'}
            </p>
          ) : null}
          {graph.data && graph.data.nodes.length === 0 ? (
            <p className="p-6 text-sm text-riss-muted">Aucun nœud public pour ce filtre.</p>
          ) : null}
          {graph.data && graph.data.nodes.length > 0 ? (
            view === '3d' && webgl ? (
              <GraphCanvas
                graph={graph.data}
                selected={nodeId ?? null}
                onSelectNode={selectNode}
                onSelectLink={setSelectedLink}
              />
            ) : (
              <TextGraph
                graph={graph.data}
                selected={nodeId ?? null}
                onSelectNode={selectNode}
                onSelectLink={setSelectedLink}
              />
            )
          ) : null}
        </main>

        <aside aria-label="Fiche" className="border-riss-line p-4 lg:overflow-y-auto lg:border-l">
          {selectedLink ? (
            <LinkPanel link={selectedLink} onClose={() => setSelectedLink(null)} />
          ) : nodeId ? (
            <NodePanel id={nodeId} onSelectNode={selectNode} />
          ) : (
            <p className="text-sm text-riss-muted">
              Sélectionnez un nœud pour afficher sa fiche, ses relations et leurs sources.
            </p>
          )}
        </aside>
      </div>
    </div>
  )
}

function SearchBox({ onSelect }: { onSelect: (id: string) => void }) {
  const [input, setInput] = useState('')
  const [query, setQuery] = useState('')
  const results = useQuery({
    queryKey: ['search', query],
    queryFn: ({ signal }) => api.search(query, signal),
    enabled: query.length >= 2,
  })
  const submit = (e: FormEvent) => {
    e.preventDefault()
    setQuery(input.trim())
  }
  return (
    <div className="flex flex-col gap-2">
      <form role="search" onSubmit={submit} className="flex gap-2">
        <label htmlFor="neural-search" className="sr-only">
          Rechercher un nœud
        </label>
        <input
          id="neural-search"
          type="search"
          value={input}
          minLength={2}
          maxLength={200}
          onChange={(e) => setInput(e.target.value)}
          placeholder="Rechercher…"
          className="min-w-0 flex-1 rounded border border-riss-line bg-riss-panel px-2 py-1 text-sm"
        />
        <button type="submit" className="rounded border border-riss-cyan px-2 text-sm text-riss-cyan">
          OK
        </button>
      </form>
      {results.data ? (
        <ul aria-label="Résultats de recherche" className="flex flex-col gap-1 text-sm">
          {results.data.items.length === 0 ? <li className="text-riss-muted">Aucun résultat.</li> : null}
          {results.data.items.map((n) => (
            <li key={n.id}>
              <button
                type="button"
                className="text-left text-riss-cyan underline"
                onClick={() => onSelect(n.id)}
              >
                {n.title}
              </button>{' '}
              <span className="text-xs text-riss-muted">{n.id}</span>
            </li>
          ))}
        </ul>
      ) : null}
    </div>
  )
}

function Legend({ graph }: { graph: Graph | undefined }) {
  return (
    <section aria-labelledby="legend-title" className="flex flex-col gap-2 text-xs">
      <h2 id="legend-title" className="text-sm font-medium text-riss-cyan">
        Légende
      </h2>
      <ul className="grid grid-cols-2 gap-1">
        {Object.entries(EPISTEMIC).map(([code, { label, color }]) => (
          <li key={code} className="flex items-center gap-1.5">
            <span aria-hidden="true" className="h-2 w-2 rounded-full" style={{ background: color }} />
            {label}
          </li>
        ))}
      </ul>
      <p className="text-riss-muted">
        {graph?.metric.explanation ??
          'Taille = nombre de relations visibles ; aucune importance morale ni causale.'}
      </p>
      <p className="text-riss-muted">
        Filament clair : relation à prétention causale ; filament sombre : association.
      </p>
      {graph ? (
        <p className="text-riss-muted">
          {graph.nodes.length} nœud(s), {graph.links.length} lien(s) affichés.
        </p>
      ) : null}
    </section>
  )
}

function TextGraph({
  graph,
  selected,
  onSelectNode,
  onSelectLink,
}: {
  graph: Graph
  selected: string | null
  onSelectNode: (id: string) => void
  onSelectLink: (link: GraphLink) => void
}) {
  const sorted = [...graph.nodes].sort((a, b) => b.degree - a.degree || a.id.localeCompare(b.id))
  const titles = new Map(graph.nodes.map((n) => [n.id, n.title]))
  return (
    <div className="h-full overflow-y-auto p-4">
      <h2 className="text-sm font-medium text-riss-cyan">Nœuds ({graph.nodes.length})</h2>
      <ul aria-label="Nœuds du graphe" className="mt-2 flex flex-col gap-1 text-sm">
        {sorted.map((n) => (
          <li key={n.id}>
            <button
              type="button"
              aria-current={n.id === selected ? 'true' : undefined}
              onClick={() => onSelectNode(n.id)}
              className="text-left underline aria-[current=true]:text-riss-cyan"
            >
              {n.title}
            </button>{' '}
            <span className="text-xs text-riss-muted">
              {n.id} · {epistemicLabel(n.epistemicStatus)} · {n.degree} relation(s)
              {n.depth !== undefined && n.depth !== null ? ` · distance ${n.depth}` : ''}
            </span>
          </li>
        ))}
      </ul>
      <h2 className="mt-6 text-sm font-medium text-riss-cyan">Liens ({graph.links.length})</h2>
      <ul aria-label="Liens du graphe" className="mt-2 flex flex-col gap-1 text-sm">
        {graph.links.map((l) => (
          <li key={l.id}>
            <button type="button" className="text-left underline" onClick={() => onSelectLink(l)}>
              {titles.get(l.source) ?? l.source} — {l.type} — {titles.get(l.target) ?? l.target}
            </button>{' '}
            <span className="text-xs text-riss-muted">{epistemicLabel(l.epistemicStatus)}</span>
          </li>
        ))}
      </ul>
    </div>
  )
}
