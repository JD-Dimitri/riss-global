import { CanvasTexture, Group, LinearFilter, SRGBColorSpace, Sprite, SpriteMaterial } from 'three'

export type LabelStyle = 'selected' | 'normal' | 'dimmed'

const PADDING = 14
const TITLE_FONT = '600 30px system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'
const INFO_FONT = '24px system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'
/**
 * Taille à l'écran constante (indépendante du zoom) : un pixel du canvas vaut cette fraction de la
 * distance à la caméra, soit environ 16 px de texte pour un graphe de 520 px de haut.
 */
const SCREEN_PER_PX = 0.0007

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
  const scale = style === 'selected' ? 1.15 : 1
  sprite.scale.set(width * SCREEN_PER_PX * scale, height * SCREEN_PER_PX * scale, 1)
  // Étiquette posée juste au-dessus de la sphère, quel que soit le zoom.
  sprite.center.set(0.5, info ? -0.35 : -0.6)
  sprite.renderOrder = style === 'selected' ? 20 : 10
  return sprite
}

/** Objet vide : la sphère par défaut est dessinée seule, sans étiquette. */
export function emptyLabel(): Group {
  return new Group()
}
