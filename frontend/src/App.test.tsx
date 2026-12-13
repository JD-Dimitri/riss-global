import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { App } from './App'

function renderAt(path: string) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[path]}>
        <App />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

afterEach(() => vi.unstubAllGlobals())

describe('App', () => {
  it('affiche les deux entrées principales', () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(() => new Promise(() => {})),
    )
    renderAt('/')
    expect(screen.getByRole('link', { name: /Encyclopédie/ })).toHaveAttribute('href', '/encyclopedia')
    expect(screen.getByRole('link', { name: /Réseau neuronal/ })).toHaveAttribute('href', '/neural')
  })

  it('signale une API et une base disponibles', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(
        async () =>
          new Response(JSON.stringify({ status: 'ok', service: 'x', apiVersion: 'v1', database: 'up' }), {
            status: 200,
          }),
      ),
    )
    renderAt('/')
    expect(await screen.findByText('API et base de données disponibles')).toBeInTheDocument()
  })

  it('signale une base indisponible (HTTP 503)', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(
        async () =>
          new Response(
            JSON.stringify({ status: 'degraded', service: 'x', apiVersion: 'v1', database: 'down' }),
            {
              status: 503,
            },
          ),
      ),
    )
    renderAt('/')
    expect(await screen.findByText('API disponible, base de données indisponible')).toBeInTheDocument()
  })

  it('signale une API injoignable', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => new Response('', { status: 502 })),
    )
    renderAt('/')
    expect(await screen.findByText('API injoignable')).toBeInTheDocument()
  })

  it('indique que l’encyclopédie n’est pas encore implémentée', () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(() => new Promise(() => {})),
    )
    renderAt('/encyclopedia')
    expect(screen.getByRole('heading', { name: 'Encyclopédie' })).toBeInTheDocument()
    expect(screen.getByText(/pas encore implémenté/)).toBeInTheDocument()
  })
})
