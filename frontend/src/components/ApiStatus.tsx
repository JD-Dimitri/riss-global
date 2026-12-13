import { useQuery } from '@tanstack/react-query'
import { fetchHealth } from '../api/health'
import { IS_STANDALONE } from '../lib/appUrl'

export function ApiStatus() {
  const { data, isPending, isError } = useQuery({
    queryKey: ['health'],
    queryFn: ({ signal }) => fetchHealth(signal),
    retry: false,
  })

  let label = 'Vérification de l’API…'
  let tone = 'text-riss-muted'
  if (isError) {
    label = 'API injoignable'
    tone = 'text-amber-300'
  } else if (data && IS_STANDALONE) {
    label = 'Démonstration autonome : données fictives intégrées, sans serveur'
    tone = 'text-amber-300'
  } else if (data) {
    label =
      data.status === 'ok'
        ? 'API et base de données disponibles'
        : 'API disponible, base de données indisponible'
    tone = data.status === 'ok' ? 'text-riss-cyan' : 'text-amber-300'
  }

  return (
    <p role="status" aria-busy={isPending} className={`text-sm ${tone}`}>
      {label}
    </p>
  )
}
