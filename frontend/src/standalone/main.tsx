import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { HashRouter } from 'react-router'
import { App } from '../App'
import { ApiError } from '../api/knowledge'
import '../index.css'
import { installMockApi } from './mockApi'

// Version autonome : aucune connexion réseau, données de démonstration FICTIVES intégrées.
installMockApi()

const queryClient = new QueryClient({
  defaultOptions: {
    queries: { retry: (count, error) => !(error instanceof ApiError && error.status < 500) && count < 2 },
  },
})
const root = document.getElementById('root')
if (!root) throw new Error('Élément #root introuvable')

createRoot(root).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <aside
        aria-label="Avertissement de démonstration"
        className="border-b border-amber-400/60 bg-amber-400/10 px-4 py-2 text-center text-xs text-amber-100"
      >
        Version de démonstration autonome, hors ligne. Données fictives (DEMO-*), sans valeur scientifique ;
        connexion et rédaction désactivées.
      </aside>
      <HashRouter>
        <App />
      </HashRouter>
    </QueryClientProvider>
  </StrictMode>,
)
