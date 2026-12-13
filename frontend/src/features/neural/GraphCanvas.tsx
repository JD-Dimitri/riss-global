import { useEffect, useRef, useState } from 'react'
import type { ForceGraph3DInstance } from '3d-force-graph'
import type { Graph, GraphLink, GraphNode } from '../../api/knowledge'
import { epistemicColor, epistemicLabel, nodeSize } from './legend'
import { prefersReducedMotion } from './webgl'

type Props = {
  graph: Graph
  selected: string | null
  onSelectNode: (id: string) => void
  onSelectLink: (link: GraphLink) => void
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
export function GraphCanvas({ graph, selected, onSelectNode, onSelectLink }: Props) {
  const container = useRef<HTMLDivElement>(null)
  const instance = useRef<ForceGraph3DInstance | null>(null)
  const handlers = useRef({ onSelectNode, onSelectLink })
  const latestGraph = useRef(graph)
  const selectedRef = useRef(selected)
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
          .nodeColor((n) =>
            (n as SimNode).id === selectedRef.current
              ? '#ffffff'
              : epistemicColor((n as SimNode).epistemicStatus),
          )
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
