import { useQuery } from '@tanstack/react-query'
import { useCallback, useMemo, useState, type FormEvent } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { isEditor } from '../../api/auth'
import { api, ApiError, type Graph, type GraphLink } from '../../api/knowledge'
import { useSession } from '../auth/useSession'
import { InboxForm } from '../editor/InboxForm'
import { GraphCanvas } from './GraphCanvas'
import { matchDomains } from './graphFocus'
import { domainColor, EPISTEMIC, epistemicLabel, NODE_TYPE_LABELS } from './legend'
import { LinkPanel, NodePanel, SphereList } from './NodePanel'
import { hasWebGL } from './webgl'

type View = '3d' | 'text'
type Tab = 'filters' | 'domains' | 'types'
export type ColorMode = 'epistemic' | 'domain'

const TABS: { id: Tab; label: string }[] = [
  { id: 'filters', label: 'Filtres' },
  { id: 'domains', label: 'Domaines' },
  { id: 'types', label: 'Types' },
]

/** Masque les types de nœuds décochés ; un lien n'est gardé que si ses deux extrémités restent visibles. */
function filterByType(graph: Graph, hidden: ReadonlySet<string>): Graph {
  if (hidden.size === 0) return graph
  const kept = graph.nodes.filter((n) => !hidden.has(n.type))
  const keep = new Set(kept.map((n) => n.id))
  const links = graph.links.filter((l) => keep.has(l.source) && keep.has(l.target))
  // Taille = degré parmi les relations visibles : recalculé après filtrage.
  const degree = new Map<string, number>()
  for (const l of links) {
    degree.set(l.source, (degree.get(l.source) ?? 0) + 1)
    degree.set(l.target, (degree.get(l.target) ?? 0) + 1)
  }
  return { ...graph, nodes: kept.map((n) => ({ ...n, degree: degree.get(n.id) ?? 0 })), links }
}

function countBy<T>(items: T[], key: (item: T) => string): [string, number][] {
  const map = new Map<string, number>()
  for (const item of items) map.set(key(item), (map.get(key(item)) ?? 0) + 1)
  return [...map.entries()].sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0]))
}

/**
 * RISS NEURAL, espace de travail (atlas, planche 03) :
 * panneau gauche à onglets (filtres, domaines, types), graphe central, fiche du nœud à droite.
 * Une vue texte équivalente est toujours disponible (accessibilité, absence de WebGL).
 * Sur mobile, les deux panneaux sont repliables.
 */
export function NeuralPage() {
  const { nodeId } = useParams()
  const navigate = useNavigate()
  const [webgl] = useState(hasWebGL)
  const [view, setView] = useState<View>(webgl ? '3d' : 'text')
  const [domain, setDomain] = useState<string>('')
  const [depth, setDepth] = useState(2)
  const [selectedLink, setSelectedLink] = useState<GraphLink | null>(null)
  const [tab, setTab] = useState<Tab>('filters')
  const [colorMode, setColorMode] = useState<ColorMode>('epistemic')
  const [groupByDomain, setGroupByDomain] = useState(false)
  const [hiddenTypes, setHiddenTypes] = useState<ReadonlySet<string>>(new Set())
  const [filtersOpen, setFiltersOpen] = useState(false)
  const [sheetOpen, setSheetOpen] = useState(true)
  const [spread, setSpread] = useState(false)
  const session = useSession()

  const domains = useQuery({ queryKey: ['domains'], queryFn: ({ signal }) => api.domains(signal) })
  const graph = useQuery({
    queryKey: nodeId ? ['neighborhood', nodeId, depth] : ['graph', domain],
    queryFn: ({ signal }) =>
      nodeId ? api.neighborhood(nodeId, depth, signal) : api.graph(domain || null, signal),
  })
  const visible = useMemo(
    () => (graph.data ? filterByType(graph.data, hiddenTypes) : undefined),
    [graph.data, hiddenTypes],
  )
  const labels = useMemo(
    () => new Map(domains.data?.items.map((d) => [d.code, d.label]) ?? []),
    [domains.data],
  )

  const selectNode = useCallback(
    (id: string) => {
      setSelectedLink(null)
      setSheetOpen(true)
      void navigate(`/neural/${encodeURIComponent(id)}`)
    },
    [navigate],
  )
  const toggleType = (type: string) =>
    setHiddenTypes((current) => {
      const next = new Set(current)
      if (next.has(type)) next.delete(type)
      else next.add(type)
      return next
    })
  const chooseDomain = (code: string) => {
    setDomain(code)
    setTab('filters')
    if (nodeId) void navigate('/neural')
  }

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
          <button
            type="button"
            aria-pressed={spread}
            disabled={view !== '3d' || !webgl}
            title="Range chaque sphère dans la boîte de son domaine"
            onClick={() => setSpread((v) => !v)}
            className="rounded border border-riss-line px-3 py-1 aria-pressed:border-riss-cyan disabled:opacity-40"
          >
            {spread ? 'Regrouper' : 'Étaler'}
          </button>
        </div>
      </header>

      <div className="grid flex-1 grid-cols-1 lg:min-h-0 lg:grid-cols-[17rem_1fr_22rem]">
        <aside
          aria-label="Recherche et filtres"
          className="flex flex-col gap-4 border-b border-riss-line p-4 lg:order-first lg:overflow-y-auto lg:border-r lg:border-b-0"
        >
          <button
            type="button"
            aria-expanded={filtersOpen}
            aria-controls="neural-tools"
            onClick={() => setFiltersOpen((o) => !o)}
            className="self-start rounded border border-riss-line px-3 py-1 text-sm lg:hidden"
          >
            {filtersOpen ? 'Masquer la recherche et les filtres' : 'Recherche et filtres'}
          </button>
          <div id="neural-tools" className={`${filtersOpen ? 'flex' : 'hidden'} flex-col gap-5 lg:flex`}>
            <SearchBox onSelect={selectNode} labels={labels} onSelectDomain={chooseDomain} />
            {isEditor(session.data) ? (
              <InboxForm
                csrf={session.data?.csrfToken ?? null}
                domains={labels}
                currentNode={nodeId ?? null}
              />
            ) : null}
            <div role="tablist" aria-label="Outils du graphe" className="flex gap-1 text-sm">
              {TABS.map((t) => (
                <button
                  key={t.id}
                  type="button"
                  role="tab"
                  id={`tab-${t.id}`}
                  aria-selected={tab === t.id}
                  aria-controls={`panel-${t.id}`}
                  onClick={() => setTab(t.id)}
                  className="rounded border border-riss-line px-2 py-1 aria-selected:border-riss-cyan aria-selected:text-riss-cyan"
                >
                  {t.label}
                </button>
              ))}
            </div>
            <div
              role="tabpanel"
              id={`panel-${tab}`}
              aria-labelledby={`tab-${tab}`}
              className="flex flex-col gap-5"
            >
              {tab === 'filters' ? (
                <>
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
                  <fieldset className="flex flex-col gap-2 text-sm">
                    <legend className="mb-1">Couleur des nœuds</legend>
                    <label className="flex items-center gap-2">
                      <input
                        type="radio"
                        name="color-mode"
                        checked={colorMode === 'epistemic'}
                        onChange={() => setColorMode('epistemic')}
                      />
                      Statut épistémique
                    </label>
                    <label className="flex items-center gap-2">
                      <input
                        type="radio"
                        name="color-mode"
                        checked={colorMode === 'domain'}
                        onChange={() => setColorMode('domain')}
                      />
                      Domaine principal
                    </label>
                  </fieldset>
                  <label className="flex items-center gap-2 text-sm">
                    <input
                      type="checkbox"
                      checked={groupByDomain}
                      onChange={(e) => setGroupByDomain(e.target.checked)}
                    />
                    Regrouper par domaine
                  </label>
                  <Legend graph={visible} colorMode={colorMode} labels={labels} />
                </>
              ) : null}
              {tab === 'domains' ? (
                <section aria-label="Domaines du graphe" className="flex flex-col gap-2 text-sm">
                  <p className="text-xs text-riss-muted">
                    Domaines principaux des nœuds affichés ; choisir un domaine filtre la vue globale.
                  </p>
                  <ul className="flex flex-col gap-1">
                    {countBy(graph.data?.nodes ?? [], (n) => n.primaryDomain ?? '—').map(([code, count]) => (
                      <li key={code}>
                        <button
                          type="button"
                          disabled={code === '—'}
                          onClick={() => chooseDomain(code)}
                          className="text-left underline disabled:no-underline"
                        >
                          {code} · {labels.get(code) ?? 'sans domaine'}
                        </button>{' '}
                        <span className="text-xs text-riss-muted">{count} nœud(s)</span>
                      </li>
                    ))}
                  </ul>
                  {domain ? (
                    <button
                      type="button"
                      onClick={() => setDomain('')}
                      className="self-start text-riss-cyan underline"
                    >
                      Afficher tous les domaines
                    </button>
                  ) : null}
                </section>
              ) : null}
              {tab === 'types' ? (
                <fieldset className="flex flex-col gap-1 text-sm">
                  <legend className="mb-1 text-xs text-riss-muted">
                    Types de nœuds affichés (événements, investigations, principes, propositions…)
                  </legend>
                  {countBy(graph.data?.nodes ?? [], (n) => n.type).map(([type, count]) => (
                    <label key={type} className="flex items-center gap-2">
                      <input
                        type="checkbox"
                        checked={!hiddenTypes.has(type)}
                        onChange={() => toggleType(type)}
                      />
                      {NODE_TYPE_LABELS[type] ?? type}
                      <span className="text-xs text-riss-muted">({count})</span>
                    </label>
                  ))}
                </fieldset>
              ) : null}
            </div>
          </div>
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
          {visible && visible.nodes.length === 0 ? (
            <p className="p-6 text-sm text-riss-muted">Aucun nœud public pour ce filtre.</p>
          ) : null}
          {visible && visible.nodes.length > 0 ? (
            view === '3d' && webgl ? (
              <GraphCanvas
                graph={visible}
                selected={nodeId ?? null}
                onSelectNode={selectNode}
                onSelectLink={setSelectedLink}
                colorMode={colorMode}
                groupByDomain={groupByDomain}
                spread={spread}
                domainLabels={labels}
              />
            ) : (
              <TextGraph
                graph={visible}
                selected={nodeId ?? null}
                onSelectNode={selectNode}
                onSelectLink={setSelectedLink}
                groupByDomain={groupByDomain}
                labels={labels}
              />
            )
          ) : null}
        </main>

        <aside
          aria-label="Fiche"
          className="flex flex-col gap-3 border-riss-line p-4 lg:overflow-y-auto lg:border-l"
        >
          <button
            type="button"
            aria-expanded={sheetOpen}
            aria-controls="neural-sheet"
            onClick={() => setSheetOpen((o) => !o)}
            className="self-start rounded border border-riss-line px-3 py-1 text-sm lg:hidden"
          >
            {sheetOpen ? 'Replier la fiche' : 'Déplier la fiche'}
          </button>
          <div id="neural-sheet" className={`${sheetOpen ? 'block' : 'hidden'} lg:block`}>
            {selectedLink ? (
              <LinkPanel link={selectedLink} onClose={() => setSelectedLink(null)} />
            ) : nodeId ? (
              <NodePanel id={nodeId} onSelectNode={selectNode} graph={visible} />
            ) : domain && visible ? (
              <section aria-labelledby="domain-spheres-title">
                <h2 id="domain-spheres-title" className="text-lg font-semibold text-riss-cyan">
                  Domaine {domain}
                  {labels.get(domain) ? ` : ${labels.get(domain)}` : ''}
                </h2>
                <p className="mt-1 text-sm text-riss-muted">
                  {visible.nodes.length} sphère(s) rattachée(s). Touchez-en une pour ouvrir sa fiche.
                </p>
                <SphereList
                  nodes={[...visible.nodes].sort((a, b) => a.title.localeCompare(b.title, 'fr'))}
                  onSelectNode={selectNode}
                />
              </section>
            ) : (
              <p className="text-sm text-riss-muted">
                Sélectionnez un nœud pour afficher sa fiche, ses relations et leurs sources.
              </p>
            )}
          </div>
        </aside>
      </div>
    </div>
  )
}

function SearchBox({
  onSelect,
  labels,
  onSelectDomain,
}: {
  onSelect: (id: string) => void
  labels: Map<string, string>
  onSelectDomain: (code: string) => void
}) {
  const [input, setInput] = useState('')
  const [query, setQuery] = useState('')
  const results = useQuery({
    queryKey: ['search', query],
    queryFn: ({ signal }) => api.search(query, signal),
    enabled: query.length >= 2,
  })
  const themes = useMemo(() => matchDomains(labels, query), [labels, query])
  const submit = (e: FormEvent) => {
    e.preventDefault()
    setQuery(input.trim())
  }
  return (
    <div className="flex flex-col gap-2">
      <form role="search" onSubmit={submit} className="flex gap-2">
        <label htmlFor="neural-search" className="sr-only">
          Rechercher un nœud ou un thème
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
      {query.length >= 2 && themes.length > 0 ? (
        <ul aria-label="Thèmes trouvés" className="flex flex-col gap-1 text-sm">
          {themes.map(([code, label]) => (
            <li key={code}>
              <button
                type="button"
                className="text-left text-riss-cyan underline"
                onClick={() => onSelectDomain(code)}
              >
                Thème {code} : {label}
              </button>
            </li>
          ))}
        </ul>
      ) : null}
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

function Legend({
  graph,
  colorMode,
  labels,
}: {
  graph: Graph | undefined
  colorMode: ColorMode
  labels: Map<string, string>
}) {
  const domainsShown =
    colorMode === 'domain' ? countBy(graph?.nodes ?? [], (n) => n.primaryDomain ?? '—') : []
  return (
    <section aria-labelledby="legend-title" className="flex flex-col gap-2 text-xs">
      <h2 id="legend-title" className="text-sm font-medium text-riss-cyan">
        Légende
      </h2>
      {colorMode === 'epistemic' ? (
        <ul className="grid grid-cols-2 gap-1">
          {Object.entries(EPISTEMIC).map(([code, { label, color }]) => (
            <li key={code} className="flex items-center gap-1.5">
              <span aria-hidden="true" className="h-2 w-2 rounded-full" style={{ background: color }} />
              {label}
            </li>
          ))}
        </ul>
      ) : (
        <ul className="flex flex-col gap-1">
          {domainsShown.map(([code]) => (
            <li key={code} className="flex items-center gap-1.5">
              <span
                aria-hidden="true"
                className="h-2 w-2 shrink-0 rounded-full"
                style={{ background: domainColor(code === '—' ? null : code) }}
              />
              {code} · {labels.get(code) ?? 'sans domaine'}
            </li>
          ))}
        </ul>
      )}
      <p className="text-riss-muted">
        {graph?.metric.explanation ??
          'Taille = nombre de relations visibles ; aucune importance morale ni causale.'}
      </p>
      <p className="text-riss-muted">
        Filament clair : relation à prétention causale ; filament sombre : association.
      </p>
      <p className="text-riss-muted">
        Vue 3D : les noms qui se chevaucheraient sont masqués ; zoomez ou touchez une sphère pour les voir.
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
  groupByDomain,
  labels,
}: {
  graph: Graph
  selected: string | null
  onSelectNode: (id: string) => void
  onSelectLink: (link: GraphLink) => void
  groupByDomain: boolean
  labels: Map<string, string>
}) {
  const sorted = [...graph.nodes].sort((a, b) => b.degree - a.degree || a.id.localeCompare(b.id))
  const titles = new Map(graph.nodes.map((n) => [n.id, n.title]))
  const groups: [string, typeof sorted][] = groupByDomain
    ? countBy(sorted, (n) => n.primaryDomain ?? '—')
        .map(([code]) => code)
        .sort()
        .map((code) => [code, sorted.filter((n) => (n.primaryDomain ?? '—') === code)])
    : [['', sorted]]
  return (
    <div className="h-full overflow-y-auto p-4">
      <h2 className="text-sm font-medium text-riss-cyan">Nœuds ({graph.nodes.length})</h2>
      {groups.map(([code, nodes]) => (
        <section key={code || 'all'} aria-label={code ? `Domaine ${code}` : undefined} className="mt-2">
          {code ? (
            <h3 className="mt-3 text-xs tracking-wide text-riss-muted uppercase">
              {code} · {labels.get(code) ?? 'sans domaine'} ({nodes.length})
            </h3>
          ) : null}
          <ul
            aria-label={code ? `Nœuds du domaine ${code}` : 'Nœuds du graphe'}
            className="mt-1 flex flex-col gap-1 text-sm"
          >
            {nodes.map((n) => (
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
                  {n.id} · {NODE_TYPE_LABELS[n.type] ?? n.type} · {epistemicLabel(n.epistemicStatus)} ·{' '}
                  {n.degree} relation(s)
                  {n.depth !== undefined && n.depth !== null ? ` · distance ${n.depth}` : ''}
                </span>
              </li>
            ))}
          </ul>
        </section>
      ))}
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
