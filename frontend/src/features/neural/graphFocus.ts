import type { Graph, GraphNode } from '../../api/knowledge'
import { epistemicLabel, NODE_TYPE_LABELS } from './legend'

/** Au-delà de ce nombre de nœuds, seules la sélection et ses voisins directs portent une étiquette. */
export const LABEL_ALL_MAX = 60
/** Jusqu'à ce nombre de nœuds (un domaine, par exemple), chaque étiquette porte aussi ses informations. */
export const LABEL_INFO_MAX = 12

/** Ligne d'informations d'une étiquette : type, domaine, statut épistémique. */
export function nodeInfo(node: GraphNode): string {
  const type = NODE_TYPE_LABELS[node.type] ?? node.type
  const domain = node.primaryDomain ? `domaine ${node.primaryDomain}` : 'sans domaine'
  return `${type} · ${domain} · ${epistemicLabel(node.epistemicStatus)}`
}

/** Voisins directs du nœud sélectionné dans le graphe affiché. */
export function directNeighbors(graph: Graph, selected: string | null): Set<string> {
  const set = new Set<string>()
  if (!selected) return set
  for (const l of graph.links) {
    if (l.source === selected) set.add(l.target)
    if (l.target === selected) set.add(l.source)
  }
  return set
}

/** Écart entre deux sphères étalées, en unités de la scène. */
export const SPREAD_STEP = 34

export type SpreadBox = { code: string; x: number; y: number; width: number; height: number; count: number }
export type SpreadLayout = { positions: Map<string, { x: number; y: number; z: number }>; boxes: SpreadBox[] }

/**
 * Disposition « étalée » : une boîte par domaine principal (grille de boîtes), et dans chaque boîte les sphères
 * en grille régulière, triées par degré puis par titre. Les positions ne se chevauchent jamais ; elles ne disent
 * rien de l'importance ni de la causalité.
 */
export function spreadLayout(nodes: readonly GraphNode[], step = SPREAD_STEP, aspect = 1): SpreadLayout {
  const groups = new Map<string, GraphNode[]>()
  for (const n of nodes) {
    const code = n.primaryDomain ?? ''
    groups.set(code, [...(groups.get(code) ?? []), n])
  }
  const codes = [...groups.keys()].sort((a, b) => (a === '' ? 1 : b === '' ? -1 : a.localeCompare(b)))
  const maxCount = Math.max(1, ...[...groups.values()].map((g) => g.length))
  // Au moins 4 colonnes par boîte, pour que le titre du domaine reste lisible ; une bande d'en-tête
  // (deux pas : le titre, puis la place des noms des sphères de la première rangée).
  const innerCols = Math.max(4, Math.ceil(Math.sqrt(maxCount)))
  const innerRows = Math.ceil(maxCount / innerCols)
  const boxW = (innerCols + 1) * step
  const boxH = (innerRows + 3) * step
  const gap = step
  // Grille de boîtes ajustée au format de l'écran (aspect = largeur / hauteur) : plus de rangées en portrait.
  const columns = Math.max(
    1,
    Math.min(codes.length, Math.round(Math.sqrt((aspect * codes.length * boxH) / boxW))),
  )
  const rows = Math.ceil(codes.length / columns)
  const totalW = columns * boxW + (columns - 1) * gap
  const totalH = rows * boxH + (rows - 1) * gap
  const positions = new Map<string, { x: number; y: number; z: number }>()
  const boxes: SpreadBox[] = []
  codes.forEach((code, i) => {
    const col = i % columns
    const row = Math.floor(i / columns)
    const left = -totalW / 2 + col * (boxW + gap)
    const top = totalH / 2 - row * (boxH + gap)
    const members = [...(groups.get(code) ?? [])].sort(
      (a, b) => b.degree - a.degree || a.title.localeCompare(b.title, 'fr'),
    )
    members.forEach((n, k) => {
      positions.set(n.id, {
        x: left + step + (k % innerCols) * step,
        y: top - 3 * step - Math.floor(k / innerCols) * step,
        z: 0,
      })
    })
    boxes.push({
      code,
      x: left + boxW / 2,
      y: top - boxH / 2,
      width: boxW,
      height: boxH,
      count: members.length,
    })
  })
  return { positions, boxes }
}

const fold = (text: string): string => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()

/** Thèmes (domaines) dont le code ou le libellé contient la requête, sans tenir compte des accents. */
export function matchDomains(labels: ReadonlyMap<string, string>, query: string): [string, string][] {
  const q = fold(query.trim())
  if (q.length < 2) return []
  return [...labels]
    .filter(([code, label]) => fold(code) === q || fold(label).includes(q))
    .sort(([a], [b]) => a.localeCompare(b, 'fr', { numeric: true }))
}
