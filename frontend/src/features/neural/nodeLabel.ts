import {
  CanvasTexture,
  Group,
  PerspectiveCamera,
  Vector3,
  LinearFilter,
  SRGBColorSpace,
  Sprite,
  SpriteMaterial,
} from 'three'

export type LabelStyle = 'selected' | 'normal' | 'dimmed'

const PADDING = 14
const TITLE_FONT = '600 30px system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'
const INFO_FONT = '24px system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'
/**
 * Taille à l'écran constante (indépendante du zoom) : un pixel du canvas vaut cette fraction de la
 * distance à la caméra, soit environ 16 px de texte pour un graphe de 520 px de haut.
 */
const SCREEN_PER_PX = 0.0007
/** Rapport entre la taille dessinée dans le canvas et la taille affichée (titre de 30 px affiché à 15 px). */
const CSS_PER_CANVAS_PX = 0.5

/**
 * Étiquette « nom : informations » toujours tournée vers la caméra, dessinée dans un canvas.
 * Elle reste lisible au-dessus des filaments (pas de test de profondeur).
 */
export function makeNodeLabel(title: string, info: string | null, style: LabelStyle): Sprite {
  const ratio = 2
  const canvas = document.createElement('canvas')
  const ctx = canvas.getContext('2d')
  if (!ctx) return new Sprite()
  ctx.font = TITLE_FONT
  const titleWidth = ctx.measureText(title).width
  ctx.font = INFO_FONT
  const infoWidth = info ? ctx.measureText(info).width : 0
  const width = Math.ceil(Math.max(titleWidth, infoWidth) + PADDING * 2)
  const height = info ? 30 + 24 + PADDING * 2 + 8 : 30 + PADDING * 2
  canvas.width = width * ratio
  canvas.height = height * ratio
  ctx.scale(ratio, ratio)

  ctx.fillStyle = style === 'selected' ? 'rgba(4, 30, 38, 0.92)' : 'rgba(2, 6, 10, 0.78)'
  ctx.strokeStyle = style === 'selected' ? '#5ee7f2' : 'rgba(94, 231, 242, 0.35)'
  ctx.lineWidth = style === 'selected' ? 2.5 : 1.5
  ctx.beginPath()
  ctx.roundRect(1, 1, width - 2, height - 2, 10)
  ctx.fill()
  ctx.stroke()

  ctx.textBaseline = 'top'
  ctx.font = TITLE_FONT
  ctx.fillStyle = style === 'selected' ? '#5ee7f2' : '#ffffff'
  ctx.fillText(title, PADDING, PADDING)
  if (info) {
    ctx.font = INFO_FONT
    ctx.fillStyle = '#a7bcc4'
    ctx.fillText(info, PADDING, PADDING + 30 + 8)
  }

  const texture = new CanvasTexture(canvas)
  texture.colorSpace = SRGBColorSpace
  texture.minFilter = LinearFilter
  const material = new SpriteMaterial({
    map: texture,
    transparent: true,
    opacity: style === 'dimmed' ? 0.3 : 1,
    depthTest: false,
    sizeAttenuation: false,
    depthWrite: false,
  })
  const sprite = new Sprite(material)
  // Taille voulue à l'écran, en pixels CSS : environ 15 px de titre, quelle que soit la taille de la vue.
  const scale = (style === 'selected' ? 1.15 : 1) * CSS_PER_CANVAS_PX
  sprite.userData.cssWidth = width * scale
  sprite.userData.cssHeight = height * scale
  sprite.scale.set(width * SCREEN_PER_PX, height * SCREEN_PER_PX, 1)
  // Étiquette posée juste au-dessus de la sphère, quel que soit le zoom.
  sprite.center.set(0.5, info ? -0.35 : -0.6)
  sprite.renderOrder = style === 'selected' ? 20 : 10
  sprite.userData.labelPriority = style === 'selected' ? 3 : style === 'normal' ? 2 : 1
  return sprite
}

/** Objet vide : la sphère par défaut est dessinée seule, sans étiquette. */
export function emptyLabel(): Group {
  return new Group()
}

type Placed = { left: number; top: number; right: number; bottom: number }
const MARGIN = 3
const scratch = new Vector3()

/**
 * Évite toute superposition des étiquettes : elles sont projetées à l'écran, triées par priorité
 * (sélection, voisins directs, puis sphères les plus reliées) et une étiquette qui en recouvrirait une
 * autre déjà placée est masquée. Zoomer écarte les sphères et fait réapparaître les étiquettes masquées.
 */
export function declutterLabels(
  labels: { sprite: Sprite; degree: number }[],
  camera: PerspectiveCamera,
  viewWidth: number,
  viewHeight: number,
): number {
  const visibleHeight = 2 * Math.tan((camera.fov * Math.PI) / 180 / 2)
  const candidates = labels
    .map(({ sprite, degree }) => {
      const cssW = sprite.userData.cssWidth as number | undefined
      const cssH = sprite.userData.cssHeight as number | undefined
      if (cssW && cssH && viewHeight > 0) {
        // Taille constante en pixels, sur PC comme sur téléphone.
        sprite.scale.set((cssW / viewHeight) * visibleHeight, (cssH / viewHeight) * visibleHeight, 1)
      }
      sprite.getWorldPosition(scratch)
      scratch.project(camera)
      const behind = scratch.z > 1 || scratch.z < -1
      const x = ((scratch.x + 1) / 2) * viewWidth
      const y = ((1 - scratch.y) / 2) * viewHeight
      const h = (sprite.scale.y / visibleHeight) * viewHeight
      const w = (sprite.scale.x / visibleHeight) * viewHeight
      // Le centre (0,5 ; c) place l'étiquette de (−c)·h à (1−c)·h au-dessus du point d'ancrage.
      const c = sprite.center.y
      const rect: Placed = { left: x - w / 2, right: x + w / 2, top: y - (1 - c) * h, bottom: y + c * h }
      const priority = (sprite.userData.labelPriority as number | undefined) ?? 1
      return { sprite, rect, behind, score: priority * 1000 + degree }
    })
    .sort((a, b) => b.score - a.score)
  const placed: Placed[] = []
  let hidden = 0
  for (const { sprite, rect, behind } of candidates) {
    const overlaps = placed.some(
      (p) =>
        rect.left < p.right + MARGIN &&
        rect.right + MARGIN > p.left &&
        rect.top < p.bottom + MARGIN &&
        rect.bottom + MARGIN > p.top,
    )
    sprite.visible = !behind && !overlaps
    if (sprite.visible) placed.push(rect)
    else hidden++
  }
  return hidden
}
