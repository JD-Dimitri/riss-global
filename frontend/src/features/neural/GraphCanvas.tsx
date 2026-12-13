import { useEffect, useRef, useState } from 'react'
import type { ForceGraph3DInstance, NodeObject } from '3d-force-graph'
import type { Graph, GraphLink, GraphNode } from '../../api/knowledge'
import { domainColor, epistemicColor, epistemicLabel, nodeSize } from './legend'
import { prefersReducedMotion } from './webgl'

type Props = {
  graph: Graph
  selected: string | null
  onSelectNode: (id: string) => void
  onSelectLink: (link: GraphLink) => void
  /** Couleur des nœuds : statut épistémique (défaut) ou domaine principal. */
  colorMode?: 'epistemic' | 'domain'
  /** Attire les nœuds d'un même domaine vers un centre commun. */
  groupByDomain?: boolean
}

type GroupForce = ((alpha: number) => void) & { initialize: (nodes: NodeObject[]) => void }

/** Force de regroupement : chaque domaine reçoit un centre réparti sur une sphère (spirale de Fibonacci). */
function domainGroupForce(strength: number): GroupForce {
  let nodes: SimNode[] = []
  let centers = new Map<string, { x: number; y: number; z: number }>()
  const force = ((alpha: number) => {
    for (const n of nodes) {
      const c = centers.get(n.primaryDomain ?? '')
      if (!c || n.x === undefined || n.y === undefined || n.z === undefined) continue
      const node = n as SimNode & { vx?: number; vy?: number; vz?: number }
      node.vx = (node.vx ?? 0) + (c.x - n.x) * strength * alpha
      node.vy = (node.vy ?? 0) + (c.y - n.y) * strength * alpha
      node.vz = (node.vz ?? 0) + (c.z - n.z) * strength * alpha
    }
  }) as GroupForce
  force.initialize = (list) => {
    nodes = list as SimNode[]
    const codes = [...new Set(nodes.map((n) => n.primaryDomain ?? ''))].sort()
    const radius = 40 + 18 * Math.sqrt(codes.length)
    centers = new Map(
      codes.map((code, i) => {
        const y = codes.length === 1 ? 0 : 1 - (2 * i) / (codes.length - 1)
        const r = Math.sqrt(1 - y * y)
        const theta = i * Math.PI * (3 - Math.sqrt(5))
        return [code, { x: Math.cos(theta) * r * radius, y: y * radius, z: Math.sin(theta) * r * radius }]
      }),
    )
  }
  return force
}

type SimNode = GraphNode & { x?: number; y?: number; z?: number }
type SimLink = Omit<GraphLink, 'source' | 'target'> & { source: string | SimNode; target: string | SimNode }

function copy(graph: Graph) {
  // 3d-force-graph modifie les objets reçus : on lui passe des copies.
  return { nodes: graph.nodes.map((n) => ({ ...n })), links: graph.links.map((l) => ({ ...l })) }
}

function endId(end: string | SimNode): string {
  return typeof end === 'string' ? end : end.id
}

/**
 * Rendu WebGL du graphe (3d-force-graph, chargé à la demande pour alléger la page).
 * Fond noir, filaments cyan atténués, taille des nœuds = degré.
 */
export function GraphCanvas({
  graph,
  selected,
  onSelectNode,
  onSelectLink,
  colorMode = 'epistemic',
  groupByDomain = false,
}: Props) {
  const container = useRef<HTMLDivElement>(null)
  const instance = useRef<ForceGraph3DInstance | null>(null)
  const handlers = useRef({ onSelectNode, onSelectLink })
  const latestGraph = useRef(graph)
  const selectedRef = useRef(selected)
  const colorModeRef = useRef(colorMode)
  const groupRef = useRef(groupByDomain)
  const fitPending = useRef(true)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    handlers.current = { onSelectNode, onSelectLink }
  }, [onSelectNode, onSelectLink])

  useEffect(() => {
    const el = container.current
    if (!el) return
    let disposed = false
    let observer: ResizeObserver | null = null
    import('3d-force-graph')
      .then(({ default: ForceGraph3D }) => {
        if (disposed) return
        const fg = new ForceGraph3D(el, { controlType: 'orbit' })
        fg.backgroundColor('#02060a')
          .showNavInfo(false)
          .nodeId('id')
          .nodeRelSize(2.5)
          .nodeVal((n) => nodeSize((n as SimNode).degree))
          .nodeColor((n) => {
            const node = n as SimNode
            if (node.id === selectedRef.current) return '#ffffff'
            return colorModeRef.current === 'domain'
              ? domainColor(node.primaryDomain)
              : epistemicColor(node.epistemicStatus)
          })
          .nodeLabel((n) => {
            const node = n as SimNode
            return `${node.title} · ${node.id} · ${epistemicLabel(node.epistemicStatus)}`
          })
          .linkColor((l) => ((l as SimLink).causalClaim ? '#5ee7f2' : '#2b6f7a'))
          .linkOpacity(0.45)
          .linkWidth(0.4)
          .linkDirectionalArrowLength((l) => ((l as SimLink).direction === 'DIRECTED' ? 3 : 0))
          .linkDirectionalArrowRelPos(1)
          .linkLabel((l) => {
            const link = l as SimLink
            return `${link.type} · ${epistemicLabel(link.epistemicStatus)}`
          })
          .onNodeClick((n) => handlers.current.onSelectNode((n as SimNode).id))
          .onLinkClick((l) => {
            const link = l as SimLink
            handlers.current.onSelectLink({ ...link, source: endId(link.source), target: endId(link.target) })
          })
          .onEngineStop(() => {
            // Cadrage automatique une fois la simulation stabilisée, à chaque nouveau jeu de données.
            if (fitPending.current) {
              fitPending.current = false
              fg.zoomToFit(prefersReducedMotion() ? 0 : 600, 40)
            }
          })
          .cooldownTicks(prefersReducedMotion() ? 0 : 200)
          .width(el.clientWidth)
          .height(el.clientHeight)
        fg.d3Force('domainGroup', groupRef.current ? domainGroupForce(0.08) : null)
        fg.graphData(copy(latestGraph.current))
        instance.current = fg
        observer = new ResizeObserver(() => fg.width(el.clientWidth).height(el.clientHeight))
        observer.observe(el)
      })
      .catch(() => setError('Le moteur 3D n’a pas pu être chargé. Utilisez la vue texte.'))
    return () => {
      disposed = true
      observer?.disconnect()
      instance.current?._destructor()
      instance.current = null
    }
  }, [])

  useEffect(() => {
    latestGraph.current = graph
    fitPending.current = true
    instance.current?.graphData(copy(graph))
  }, [graph])

  useEffect(() => {
    colorModeRef.current = colorMode
    const fg = instance.current
    if (fg) fg.nodeColor(fg.nodeColor())
  }, [colorMode])

  useEffect(() => {
    groupRef.current = groupByDomain
    const fg = instance.current
    if (!fg) return
    fg.d3Force('domainGroup', groupByDomain ? domainGroupForce(0.08) : null)
    fitPending.current = true
    fg.d3ReheatSimulation()
  }, [groupByDomain])

  useEffect(() => {
    // Le nœud sélectionné est mis en évidence (blanc) ; l'accesseur est réappliqué pour rafraîchir le rendu.
    selectedRef.current = selected
    const fg = instance.current
    if (fg) fg.nodeColor(fg.nodeColor())
  }, [selected])

  if (error) {
    return (
      <p role="alert" className="p-6 text-sm text-riss-muted">
        {error}
      </p>
    )
  }
  return <div ref={container} className="h-full w-full" aria-hidden="true" data-testid="graph-canvas" />
}
