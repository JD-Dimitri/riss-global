import { useEffect, useRef, useState } from 'react'
import type { ForceGraph3DInstance, NodeObject } from '3d-force-graph'
import type { Graph, GraphLink, GraphNode } from '../../api/knowledge'
import type { Object3D, PerspectiveCamera, Sprite, SpriteMaterial } from 'three'
import type { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'
import {
  directNeighbors,
  LABEL_ALL_MAX,
  LABEL_INFO_MAX,
  nodeInfo,
  SPREAD_LABEL_MAX,
  SPREAD_STEP,
  spreadLayout,
} from './graphFocus'
import { domainColor, epistemicColor, epistemicLabel, nodeSize } from './legend'
import type { LabelStyle } from './nodeLabel'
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
  /** Vue « étalée » : sphères rangées dans une boîte par domaine, sans superposition. */
  spread?: boolean
  /** Libellés des domaines, pour le titre des boîtes. */
  domainLabels?: Map<string, string>
}

const NODE_REL_SIZE = 2.5

/** Atténue une couleur hexadécimale vers le fond (nœuds hors du voisinage de la sélection). */
function dim(hex: string): string {
  const v = parseInt(hex.slice(1), 16)
  const mix = (c: number, bg: number) => Math.round(c * 0.3 + bg * 0.7)
  const r = mix((v >> 16) & 255, 2)
  const g = mix((v >> 8) & 255, 6)
  const b = mix(v & 255, 10)
  return `#${((r << 16) | (g << 8) | b).toString(16).padStart(6, '0')}`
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

type SimNode = GraphNode & { x?: number; y?: number; z?: number; fx?: number; fy?: number; fz?: number }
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
  spread = false,
  domainLabels,
}: Props) {
  const container = useRef<HTMLDivElement>(null)
  const instance = useRef<ForceGraph3DInstance | null>(null)
  const handlers = useRef({ onSelectNode, onSelectLink })
  const latestGraph = useRef(graph)
  const selectedRef = useRef(selected)
  const colorModeRef = useRef(colorMode)
  const groupRef = useRef(groupByDomain)
  const fitPending = useRef(true)
  const neighborsRef = useRef(directNeighbors(graph, selected))
  const labelsRef = useRef(new Map<string, { sprite: Sprite; degree: number }>())
  const spreadRef = useRef(spread)
  const domainLabelsRef = useRef(domainLabels)
  const applySpread = useRef<() => void>(() => {})
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    handlers.current = { onSelectNode, onSelectLink }
  }, [onSelectNode, onSelectLink])

  useEffect(() => {
    const el = container.current
    if (!el) return
    let disposed = false
    let observer: ResizeObserver | null = null
    Promise.all([import('3d-force-graph'), import('./nodeLabel'), import('three')])
      .then(([{ default: ForceGraph3D }, { makeNodeLabel, emptyLabel, declutterLabels }, THREE]) => {
        if (disposed) return
        const fg = new ForceGraph3D(el, { controlType: 'orbit' })
        // Masquage des étiquettes qui se chevauchent, recalculé au plus une fois par image.
        let declutterFrame = 0
        const scheduleDeclutter = () => {
          if (declutterFrame) return
          declutterFrame = requestAnimationFrame(() => {
            declutterFrame = 0
            if (disposed) return
            const live = [...labelsRef.current.values()].filter((l) => l.sprite.parent)
            declutterLabels(live, fg.camera() as PerspectiveCamera, el.clientWidth, el.clientHeight)
          })
        }
        const styleOf = (node: SimNode): LabelStyle | null => {
          const sel = selectedRef.current
          if (node.id === sel) return 'selected'
          if (neighborsRef.current.has(node.id)) return 'normal'
          const max = spreadRef.current ? SPREAD_LABEL_MAX : LABEL_ALL_MAX
          if (latestGraph.current.nodes.length > max) return null
          return sel ? 'dimmed' : 'normal'
        }
        fg.backgroundColor('#02060a')
          .showNavInfo(false)
          .nodeId('id')
          .nodeRelSize(NODE_REL_SIZE)
          .nodeVal((n) => nodeSize((n as SimNode).degree))
          .nodeColor((n) => {
            const node = n as SimNode
            if (node.id === selectedRef.current) return '#ffffff'
            const color =
              colorModeRef.current === 'domain'
                ? domainColor(node.primaryDomain)
                : epistemicColor(node.epistemicStatus)
            return styleOf(node) === 'dimmed' || (selectedRef.current && styleOf(node) === null)
              ? dim(color)
              : color
          })
          // Étiquette « nom : informations » sur chaque sphère (ou sur la sélection et ses voisins si le graphe est grand).
          .nodeThreeObjectExtend(true)
          .nodeThreeObject((n) => {
            const node = n as SimNode
            const style = styleOf(node)
            if (!style) return emptyLabel()
            // Nom et informations sur la sélection et ses voisins ; nom seul ailleurs, pour rester lisible.
            const withInfo =
              style === 'selected' ||
              (style === 'normal' &&
                (selectedRef.current !== null || latestGraph.current.nodes.length <= LABEL_INFO_MAX))
            const sprite = makeNodeLabel(node.title, withInfo ? nodeInfo(node) : null, style)
            labelsRef.current.set(node.id, { sprite, degree: node.degree })
            scheduleDeclutter()
            return sprite
          })
          .nodeLabel((n) => {
            const node = n as SimNode
            return `${node.title} · ${node.id} · ${epistemicLabel(node.epistemicStatus)}`
          })
          .linkColor((l) => {
            const link = l as SimLink
            const color = link.causalClaim ? '#5ee7f2' : '#2b6f7a'
            const sel = selectedRef.current
            if (!sel) return color
            return endId(link.source) === sel || endId(link.target) === sel ? '#5ee7f2' : dim(color)
          })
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
          .onEngineTick(scheduleDeclutter)
          .onEngineStop(() => {
            // Cadrage automatique une fois la simulation stabilisée, à chaque nouveau jeu de données.
            if (fitPending.current) {
              fitPending.current = false
              fg.zoomToFit(prefersReducedMotion() ? 0 : 600, 90)
            }
          })
          .cooldownTicks(prefersReducedMotion() ? 0 : 200)
          .width(el.clientWidth)
          .height(el.clientHeight)
        // Manipulation plus douce : rotation ralentie et amortie, zoom progressif (souris, tactile, pincement).
        const controls = fg.controls() as OrbitControls
        controls.rotateSpeed = 0.35
        controls.zoomSpeed = 0.6
        controls.panSpeed = 0.5
        controls.enableDamping = !prefersReducedMotion()
        controls.dampingFactor = 0.12
        controls.minDistance = 15
        controls.maxDistance = 2500
        controls.addEventListener('change', scheduleDeclutter)
        fg.d3Force('domainGroup', groupRef.current ? domainGroupForce(0.08) : null)
        // Vue étalée : positions fixées par domaine et boîtes dessinées dans la scène ; sinon simulation libre.
        let boxes: Object3D | null = null
        applySpread.current = () => {
          if (boxes) {
            fg.scene().remove(boxes)
            boxes.traverse((o) => {
              const m = o as Object3D & { geometry?: { dispose(): void }; material?: { dispose(): void } }
              m.geometry?.dispose()
              m.material?.dispose()
            })
            boxes = null
          }
          const nodes = fg.graphData().nodes as SimNode[]
          if (spreadRef.current) {
            const layout = spreadLayout(nodes)
            for (const n of nodes) {
              const p = layout.positions.get(n.id)
              if (!p) continue
              n.fx = n.x = p.x
              n.fy = n.y = p.y
              n.fz = n.z = p.z
            }
            const group = new THREE.Group()
            for (const box of layout.boxes) {
              const frame = new THREE.LineSegments(
                new THREE.EdgesGeometry(new THREE.BoxGeometry(box.width - 6, box.height - 6, 8)),
                new THREE.LineBasicMaterial({ color: '#1f6f7d', transparent: true, opacity: 0.85 }),
              )
              frame.position.set(box.x, box.y, 0)
              group.add(frame)
              const label = domainLabelsRef.current?.get(box.code)
              const title = makeNodeLabel(
                box.code ? `${box.code}${label ? ` · ${label}` : ''}` : 'Sans domaine',
                `${box.count} sphère(s)`,
                'selected',
              )
              // Titre à l'échelle de la scène, dans la bande d'en-tête de sa boîte (largeur et hauteur bornées),
              // donc deux titres de boîtes voisines ne se chevauchent jamais, quel que soit le zoom.
              const aspect = title.scale.y / title.scale.x
              const titleWidth = Math.min(box.width - 8, (SPREAD_STEP - 6) / aspect)
              ;(title.material as SpriteMaterial).sizeAttenuation = true
              title.scale.set(titleWidth, titleWidth * aspect, 1)
              title.center.set(0.5, 0.5)
              title.position.set(box.x, box.y + box.height / 2 - SPREAD_STEP / 2 - 2, 0)
              group.add(title)
            }
            boxes = group
            fg.scene().add(group)
          } else {
            for (const n of nodes) {
              delete n.fx
              delete n.fy
              delete n.fz
            }
          }
          fitPending.current = true
          fg.d3ReheatSimulation()
          if (spreadRef.current) fg.zoomToFit(prefersReducedMotion() ? 0 : 500, 40)
        }
        fg.graphData(copy(latestGraph.current))
        if (spreadRef.current) applySpread.current()
        instance.current = fg
        observer = new ResizeObserver(() => {
          fg.width(el.clientWidth).height(el.clientHeight)
          scheduleDeclutter()
        })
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
    neighborsRef.current = directNeighbors(graph, selectedRef.current)
    labelsRef.current.clear()
    fitPending.current = true
    instance.current?.graphData(copy(graph))
    if (instance.current && spreadRef.current) applySpread.current()
  }, [graph])

  useEffect(() => {
    domainLabelsRef.current = domainLabels
  }, [domainLabels])

  useEffect(() => {
    if (spreadRef.current === spread) return
    spreadRef.current = spread
    const fg = instance.current
    if (!fg) return
    labelsRef.current.clear()
    fg.nodeThreeObject(fg.nodeThreeObject())
    applySpread.current()
  }, [spread])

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
    neighborsRef.current = directNeighbors(latestGraph.current, selected)
    const fg = instance.current
    if (fg) {
      fg.nodeColor(fg.nodeColor())
      fg.linkColor(fg.linkColor())
      labelsRef.current.clear()
      fg.nodeThreeObject(fg.nodeThreeObject())
    }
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
