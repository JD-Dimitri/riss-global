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
