import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { api, ApiError, type Graph, type GraphLink, type GraphNode, type Relation } from '../../api/knowledge'
import { nodeInfo } from './graphFocus'
import { PermalinkQr } from '../permalink/PermalinkQr'
import { isEditor } from '../../api/auth'
import { useSession } from '../auth/useSession'
import { RelationForm } from '../editor/RelationForm'
import { epistemicColor, epistemicLabel } from './legend'

function Badge({ status }: { status: string }) {
  return (
    <span className="inline-flex items-center gap-1.5 rounded border border-riss-line px-2 py-0.5 text-xs">
      <span
        aria-hidden="true"
        className="h-2 w-2 rounded-full"
        style={{ background: epistemicColor(status) }}
      />
      {epistemicLabel(status)} ({status})
    </span>
  )
}

/** Liste de sphères avec leur nom et leurs informations ; chaque nom ouvre la sphère. */
export function SphereList({
  nodes,
  onSelectNode,
  relationOf,
}: {
  nodes: GraphNode[]
  onSelectNode: (id: string) => void
  relationOf?: (id: string) => string | undefined
}) {
  return (
    <ul className="mt-2 flex flex-col gap-1.5">
      {nodes.map((m) => (
        <li key={m.id} className="rounded border border-riss-line p-2 text-sm">
          <button
            type="button"
            className="text-left text-riss-cyan underline"
            onClick={() => onSelectNode(m.id)}
          >
            {m.title}
          </button>
          <p className="mt-0.5 text-xs text-riss-muted">
            {relationOf?.(m.id) ? `${relationOf(m.id)} · ` : ''}
            {nodeInfo(m)}
          </p>
        </li>
      ))}
    </ul>
  )
}

function AttachedSpheres({
  id,
  graph,
  onSelectNode,
}: {
  id: string
  graph: Graph
  onSelectNode: (id: string) => void
}) {
  const types = new Map<string, string>()
  for (const l of graph.links) {
    if (l.source === id) types.set(l.target, `→ ${l.type}`)
    else if (l.target === id) types.set(l.source, `← ${l.type}`)
  }
  const attached = graph.nodes
    .filter((m) => types.has(m.id))
    .sort((a, b) => a.title.localeCompare(b.title, 'fr'))
  if (attached.length === 0) return null
  return (
    <section aria-labelledby="attached-title">
      <h3 id="attached-title" className="text-sm font-medium text-riss-cyan">
        Sphères rattachées ({attached.length})
      </h3>
      <SphereList nodes={attached} onSelectNode={onSelectNode} relationOf={(m) => types.get(m)} />
    </section>
  )
}

export function NodePanel({
  id,
  onSelectNode,
  graph,
}: {
  id: string
  onSelectNode: (id: string) => void
  /** Graphe affiché : sert à lister les sphères rattachées avec leurs informations. */
  graph?: Graph
}) {
  const session = useSession()
  const node = useQuery({ queryKey: ['node', id], queryFn: ({ signal }) => api.node(id, signal) })
  const relations = useQuery({
    queryKey: ['node-relations', id],
    queryFn: ({ signal }) => api.nodeRelations(id, signal),
  })

  if (node.isPending) return <p className="text-sm text-riss-muted">Chargement de la fiche…</p>
  if (node.isError) {
    const notFound = node.error instanceof ApiError && node.error.status === 404
    return (
      <p role="alert" className="text-sm text-riss-muted">
        {notFound ? 'Ce nœud est introuvable ou non public.' : 'La fiche n’a pas pu être chargée.'}
      </p>
    )
  }
  const n = node.data
  return (
    <article aria-labelledby="node-title" className="flex flex-col gap-4">
      <header className="flex flex-col gap-2">
        <p className="text-xs tracking-widest text-riss-muted uppercase">
          {n.id} · {n.type}
        </p>
        <h2 id="node-title" className="text-xl font-semibold text-riss-cyan">
          {n.title}
        </h2>
        {n.resolvedFrom ? (
          <p className="text-xs text-riss-muted">Redirigé depuis l’ancien identifiant {n.resolvedFrom}.</p>
        ) : null}
        <div className="flex flex-wrap gap-2">
          <Badge status={n.epistemicStatus} />
          <span className="rounded border border-riss-line px-2 py-0.5 text-xs">
            Validation : {n.validationStatus}
          </span>
        </div>
      </header>
      <dl className="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
        <dt className="text-riss-muted">Domaine</dt>
        <dd>
          {[n.primaryDomain, ...n.domains.filter((d) => d !== n.primaryDomain)].filter(Boolean).join(', ') ||
            '—'}
        </dd>
        <dt className="text-riss-muted">Origine</dt>
        <dd>{n.origin}</dd>
        <dt className="text-riss-muted">Restitution</dt>
        <dd>{n.restitution}</dd>
      </dl>
      {n.summary ? <p className="text-sm leading-relaxed">{n.summary}</p> : null}
      {graph ? <AttachedSpheres id={n.id} graph={graph} onSelectNode={onSelectNode} /> : null}
      {n.investigations ? (
        <section>
          <h3 className="text-sm font-medium text-riss-cyan">Investigations</h3>
          <p className="mt-1 text-sm whitespace-pre-line text-riss-muted">{n.investigations}</p>
        </section>
      ) : null}
      {n.article ? (
        <Link
          className="text-sm text-riss-cyan underline"
          to={`/encyclopedia/${encodeURIComponent(n.article.id)}`}
        >
          Lire l’article : {n.article.title}
        </Link>
      ) : null}
      <section aria-labelledby="rel-title">
        <h3 id="rel-title" className="text-sm font-medium text-riss-cyan">
          Relations directes {relations.data ? `(${relations.data.items.length})` : ''}
        </h3>
        {relations.isPending ? <p className="text-sm text-riss-muted">Chargement…</p> : null}
        {relations.isError ? <p className="text-sm text-riss-muted">Relations indisponibles.</p> : null}
        <ul className="mt-2 flex flex-col gap-2">
          {relations.data?.items.map((r) => (
            <RelationItem
              key={r.id}
              relation={r}
              current={n.id}
              onSelectNode={onSelectNode}
              titleOf={(other) => graph?.nodes.find((m) => m.id === other)?.title}
            />
          ))}
        </ul>
      </section>
      {isEditor(session.data) ? <RelationForm source={n.id} csrf={session.data?.csrfToken ?? null} /> : null}
      <PermalinkQr path={`/n/${encodeURIComponent(n.id)}`} label={n.id} restitution={n.restitution} />
      <p className="text-xs text-riss-muted">
        Sources et preuves : affichées par relation. Aucune relation n’est présentée comme causale sans statut
        explicite.
      </p>
    </article>
  )
}

function RelationItem({
  relation: r,
  current,
  onSelectNode,
  titleOf,
}: {
  relation: Relation
  current: string
  onSelectNode: (id: string) => void
  titleOf?: (id: string) => string | undefined
}) {
  const other = r.source === current ? r.target : r.source
  const outgoing = r.source === current
  return (
    <li className="rounded border border-riss-line p-2 text-sm">
      <p>
        <span className="text-riss-muted">{outgoing ? '→' : '←'} </span>
        {r.type}{' '}
        {r.targetKind === 'domain' && outgoing ? (
          <span>domaine {other}</span>
        ) : (
          <button type="button" className="text-riss-cyan underline" onClick={() => onSelectNode(other)}>
            {titleOf?.(other) ?? other}
          </button>
        )}
      </p>
      <p className="mt-1 text-xs text-riss-muted">
        {r.epistemicLabel} · {r.validationStatus}
        {r.causalClaim ? ' · affirmation causale' : ''}
      </p>
      {r.justification ? <p className="mt-1 text-xs">{r.justification}</p> : null}
      {r.sources.length > 0 ? (
        <ul className="mt-1 text-xs text-riss-muted">
          {r.sources.map((s) => (
            <li key={`${s.title}-${s.year ?? ''}`}>
              {s.title}
              {s.year ? ` (${s.year})` : ''}
            </li>
          ))}
        </ul>
      ) : (
        <p className="mt-1 text-xs text-riss-muted">Aucune source rattachée.</p>
      )}
    </li>
  )
}

export function LinkPanel({ link, onClose }: { link: GraphLink; onClose: () => void }) {
  const relation = useQuery({
    queryKey: ['relation', link.id],
    queryFn: ({ signal }) => api.relation(link.id, signal),
  })
  return (
    <section aria-labelledby="link-title" className="flex flex-col gap-2 text-sm">
      <h2 id="link-title" className="text-lg font-semibold text-riss-cyan">
        Lien {link.source} → {link.target}
      </h2>
      <p>
        Type : {link.type} · <Badge status={link.epistemicStatus} />
      </p>
      {relation.data?.justification ? <p>Justification : {relation.data.justification}</p> : null}
      {relation.data && !relation.data.justification ? (
        <p className="text-riss-muted">Aucune justification enregistrée.</p>
      ) : null}
      <button type="button" className="self-start text-riss-cyan underline" onClick={onClose}>
        Fermer
      </button>
    </section>
  )
}
