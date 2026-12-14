import { useEffect, useRef, useState } from 'react'
import type { ForceGraph3DInstance, NodeObject } from '3d-force-graph'
import type { Graph, GraphLink, GraphNode } from '../../api/knowledge'
import type { PerspectiveCamera, Sprite } from 'three'
import type { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'
import {
  directNeighbors,
  LABEL_ALL_MAX,
  LABEL_INFO_MAX,
  nodeInfo,
  SPREAD_STEP,
  spreadLayout,
  type SpreadBox,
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
  const schedule = useRef<() => void>(() => {})
  const titleRefs = useRef(new Map<string, HTMLElement>())
  const anchorsRef = useRef(new Map<string, { x: number; y: number }>())
  const [spreadBoxes, setSpreadBoxes] = useState<SpreadBox[]>([])
  const [infoCode, setInfoCode] = useState<string | null>(null)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    handlers.current = { onSelectNode, onSelectLink }
  }, [onSelectNode, onSelectLink])

  useEffect(() => {
    const el = container.current
    if (!el) return
    let disposed = false
    let observer: ResizeObserver | null = null
    Promise.all([import('3d-force-graph'), import('./nodeLabel')])
      .then(([{ default: ForceGraph3D }, { makeNodeLabel, emptyLabel, declutterLabels }]) => {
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
            placeThemeTitles(fg, titleRefs.current, anchorsRef.current, el.clientWidth, el.clientHeight)
          })
        }
        schedule.current = scheduleDeclutter
        const styleOf = (node: SimNode): LabelStyle | null => {
          const sel = selectedRef.current
          if (node.id === sel) return 'selected'
          // Vue étalée : seuls les titres des thèmes sont affichés (et le nom de la sphère sélectionnée).
          if (spreadRef.current) return null
          if (neighborsRef.current.has(node.id)) return 'normal'
          if (latestGraph.current.nodes.length > LABEL_ALL_MAX) return null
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
            // Filaments clairs et bien visibles sur le fond noir (demande du 14/12).
            const color = link.causalClaim ? '#c4f8fd' : '#7ccad6'
            const sel = selectedRef.current
            if (!sel) return color
            return endId(link.source) === sel || endId(link.target) === sel ? '#5ee7f2' : dim(color)
          })
          .linkOpacity(0.8)
          .linkWidth(0.6)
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
        // Vue étalée : positions fixées par domaine, sans cadre dessiné ; les titres des thèmes sont en HTML
        // par-dessus la scène (lisibles, avec un bouton d'information). Sinon simulation libre.
        applySpread.current = () => {
          const nodes = fg.graphData().nodes as SimNode[]
          if (spreadRef.current) {
            const layout = spreadLayout(nodes, SPREAD_STEP, el.clientWidth / Math.max(1, el.clientHeight))
            for (const n of nodes) {
              const p = layout.positions.get(n.id)
              if (!p) continue
              n.fx = n.x = p.x
              n.fy = n.y = p.y
              n.fz = n.z = p.z
            }
            anchorsRef.current = new Map(
              layout.boxes.map((b) => [b.code, { x: b.x, y: b.y + b.height / 2 - SPREAD_STEP / 2 }]),
            )
            setSpreadBoxes(layout.boxes)
          } else {
            for (const n of nodes) {
              delete n.fx
              delete n.fy
              delete n.fz
            }
            anchorsRef.current = new Map()
            setSpreadBoxes([])
            setInfoCode(null)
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

  // Les titres viennent d'être (re)créés : on les place dès l'image suivante.
  useEffect(() => schedule.current(), [spreadBoxes])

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
  const infoBox = spreadBoxes.find((b) => b.code === infoCode)
  const infoNodes = infoBox
    ? graph.nodes
        .filter((n) => (n.primaryDomain ?? '') === infoBox.code)
        .sort((a, b) => b.degree - a.degree || a.title.localeCompare(b.title, 'fr'))
    : []
  const themeName = (code: string) =>
    code ? `${code} · ${domainLabels?.get(code) ?? 'thème sans libellé'}` : 'Sans domaine'

  return (
    <div className="relative h-full w-full overflow-hidden">
      <div ref={container} className="h-full w-full" aria-hidden="true" data-testid="graph-canvas" />
      {spreadBoxes.length > 0 ? (
        <ul aria-label="Thèmes" className="pointer-events-none absolute inset-0">
          {spreadBoxes.map((box) => (
            <li
              key={box.code}
              ref={(node) => {
                if (node) titleRefs.current.set(box.code, node)
                else titleRefs.current.delete(box.code)
              }}
              data-count={box.count}
              className="pointer-events-auto absolute top-0 left-0 flex w-max max-w-28 items-center sm:max-w-40 gap-1 rounded border border-riss-cyan/60 bg-riss-bg/85 py-0.5 pr-0.5 pl-1.5 text-[11px] leading-tight text-riss-cyan"
              style={{ visibility: 'hidden' }}
            >
              <span className="line-clamp-2">{themeName(box.code)}</span>
              <button
                type="button"
                aria-label={`Informations sur le thème ${themeName(box.code)}`}
                aria-expanded={infoCode === box.code}
                onClick={() => setInfoCode((c) => (c === box.code ? null : box.code))}
                className="grid size-6 shrink-0 place-items-center rounded-full border border-riss-cyan/60 font-semibold"
              >
                i
              </button>
            </li>
          ))}
        </ul>
      ) : null}
      {infoBox ? (
        <section
          role="dialog"
          aria-label={`Thème ${themeName(infoBox.code)}`}
          className="absolute top-2 left-2 z-10 flex max-h-[calc(100%-1rem)] w-80 max-w-[calc(100%-1rem)] flex-col gap-2 rounded border border-riss-cyan bg-riss-panel p-3 text-sm shadow-lg"
        >
          <div className="flex items-start justify-between gap-2">
            <h3 className="font-semibold text-riss-cyan">{themeName(infoBox.code)}</h3>
            <button
              type="button"
              aria-label="Fermer la boîte informative"
              onClick={() => setInfoCode(null)}
              className="rounded border border-riss-line px-2"
            >
              ×
            </button>
          </div>
          <p className="text-xs text-riss-muted">
            {infoBox.count} sphère(s) rattachée(s) dans cette vue. Touchez-en une pour ouvrir sa fiche.
          </p>
          <ul className="flex flex-col gap-1 overflow-y-auto">
            {infoNodes.map((n) => (
              <li key={n.id}>
                <button
                  type="button"
                  className="text-left text-riss-cyan underline"
                  onClick={() => onSelectNode(n.id)}
                >
                  {n.title}
                </button>
                <span className="block text-xs text-riss-muted">{nodeInfo(n)}</span>
              </li>
            ))}
          </ul>
        </section>
      ) : null}
    </div>
  )
}

const TITLE_MARGIN = 2

/**
 * Place chaque titre de thème au-dessus de sa colonne de sphères (projection à l'écran) et masque ceux qui en
 * recouvriraient un autre déjà placé ; les thèmes les plus fournis passent en premier. Zoomer fait réapparaître
 * les titres masqués.
 */
function placeThemeTitles(
  fg: ForceGraph3DInstance,
  titles: Map<string, HTMLElement>,
  anchors: Map<string, { x: number; y: number }>,
  width: number,
  height: number,
) {
  if (titles.size === 0) return
  const placed: { l: number; r: number; t: number; b: number }[] = []
  const entries = [...titles].sort(
    ([, a], [, b]) => Number(b.dataset.count ?? 0) - Number(a.dataset.count ?? 0),
  )
  for (const [code, el] of entries) {
    const anchor = anchors.get(code)
    if (!anchor) {
      el.style.visibility = 'hidden'
      continue
    }
    const p = fg.graph2ScreenCoords(anchor.x, anchor.y, 0)
    const w = el.offsetWidth
    const h = el.offsetHeight
    const rect = { l: p.x - w / 2, r: p.x + w / 2, t: p.y - h, b: p.y }
    const outside = rect.r < 0 || rect.l > width || rect.b < 0 || rect.t > height
    const overlaps = placed.some(
      (o) =>
        rect.l < o.r + TITLE_MARGIN &&
        rect.r > o.l - TITLE_MARGIN &&
        rect.t < o.b + TITLE_MARGIN &&
        rect.b > o.t - TITLE_MARGIN,
    )
    if (outside || overlaps) {
      el.style.visibility = 'hidden'
      continue
    }
    placed.push(rect)
    el.style.transform = `translate(${Math.round(rect.l)}px, ${Math.round(rect.t)}px)`
    el.style.visibility = 'visible'
  }
}
