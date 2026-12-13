/** Vrai dans la version autonome (fichier HTML unique, navigation par #). */
export const IS_STANDALONE = import.meta.env.VITE_STANDALONE === '1'

/** Adresse absolue d'une page de l'application, utilisable dans un QR code. */
export function absoluteAppUrl(path: string): string {
  return IS_STANDALONE ? `${window.location.href.split('#')[0]}#${path}` : `${window.location.origin}${path}`
}

/** Valeur href d'un lien brut (hors composant Link) vers une page de l'application. */
export function appHref(path: string): string {
  return IS_STANDALONE ? `#${path}` : path
}
