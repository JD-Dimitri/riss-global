import type { EpistemicStatus } from '../../api/knowledge'

// Couleurs par statut épistémique. Le cyan reste la couleur de la direction graphique (planche 01).
// Le statut est toujours affiché en texte : la couleur ne porte jamais seule l'information.
export const EPISTEMIC: Record<EpistemicStatus, { label: string; color: string }> = {
  FE: { label: 'Fait établi', color: '#5ee7f2' },
  FR: { label: 'Fait rapporté', color: '#7fb8ff' },
  HYP: { label: 'Hypothèse', color: '#c69cff' },
  CTR: { label: 'Controverse', color: '#ff9f6e' },
  INV: { label: 'À investiguer', color: '#f2d45e' },
  PL: { label: 'Proposition à auditer', color: '#ff6eb4' },
  INC: { label: 'Inconnue', color: '#8aa0ad' },
  REF: { label: 'Référence', color: '#9be29b' },
}

export function epistemicLabel(status: string): string {
  return EPISTEMIC[status as EpistemicStatus]?.label ?? status
}

export function epistemicColor(status: string): string {
  return EPISTEMIC[status as EpistemicStatus]?.color ?? '#8aa0ad'
}

/** Rayon visuel d'un nœud : fonction du degré (connectivité), jamais d'une importance morale. */
export function nodeSize(degree: number): number {
  return 2 + Math.sqrt(Math.max(0, degree)) * 2
}
