import { useEffect, useState } from 'react'
import { absoluteAppUrl, appHref } from '../../lib/appUrl'

/**
 * Lien permanent et QR code (F7). Réservé aux contenus publics ; jamais pour une reconstruction (L6).
 * Le QR est produit localement en SVG, sans service externe.
 */
export function PermalinkQr({
  path,
  label,
  restitution,
}: {
  path: string
  label: string
  restitution?: string
}) {
  const [svg, setSvg] = useState<string | null>(null)
  const url = absoluteAppUrl(path)
  const allowed = restitution !== 'REC'

  useEffect(() => {
    if (!allowed) return
    let cancelled = false
    // Bibliothèque QR chargée à la demande.
    import('qrcode')
      .then(({ default: QRCode }) =>
        QRCode.toString(url, {
          type: 'svg',
          errorCorrectionLevel: 'M',
          margin: 2,
          color: { dark: '#02060a', light: '#ffffff' },
        }),
      )
      .then((result) => {
        if (!cancelled) setSvg(result)
      })
      .catch(() => {
        if (!cancelled) setSvg(null)
      })
    return () => {
      cancelled = true
    }
  }, [url, allowed])

  if (!allowed) {
    return <p className="text-xs text-riss-muted">Reconstruction : pas de lien public ni de QR code (L6).</p>
  }
  const src = svg ? `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}` : null
  return (
    <section aria-label="Lien permanent" className="flex flex-col gap-2 text-xs">
      <p className="text-riss-muted">Lien permanent</p>
      <a href={appHref(path)} className="break-all text-riss-cyan underline">
        {url}
      </a>
      {src ? (
        <>
          <img
            src={src}
            alt={`QR code du lien permanent : ${label}`}
            width={128}
            height={128}
            className="rounded bg-white"
          />
          <a href={src} download={`${label}.svg`} className="underline">
            Télécharger le QR code (SVG)
          </a>
        </>
      ) : null}
    </section>
  )
}
