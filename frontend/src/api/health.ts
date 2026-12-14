export type Health = {
  status: 'ok' | 'degraded'
  service: string
  apiVersion: string
  database: 'up' | 'down'
}

export async function fetchHealth(signal?: AbortSignal): Promise<Health> {
  const response = await fetch('/api/v1/health', {
    signal,
    headers: { Accept: 'application/json' },
    credentials: 'same-origin',
  })
  if (!response.ok && response.status !== 503) {
    throw new Error(`API indisponible (HTTP ${response.status})`)
  }
  return (await response.json()) as Health
}
