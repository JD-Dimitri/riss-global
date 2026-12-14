import { useQuery } from '@tanstack/react-query'
import { Navigate, useParams } from 'react-router'
import { api } from '../../api/knowledge'
import { NotFoundPage } from '../../pages/NotFoundPage'

/** /n/:id : identifiant stable d'un nœud (alias et anciens identifiants résolus par l'API). */
export function NodePermalink() {
  const { id = '' } = useParams()
  const node = useQuery({ queryKey: ['node', id], queryFn: ({ signal }) => api.node(id, signal) })
  if (node.isPending) return <p className="p-8 text-sm text-riss-muted">Résolution du lien…</p>
  if (node.isError) return <NotFoundPage />
  return <Navigate to={`/neural/${encodeURIComponent(node.data.id)}`} replace />
}

/** /a/:id : identifiant stable d'un article. */
export function ArticlePermalink() {
  const { id = '' } = useParams()
  return <Navigate to={`/encyclopedia/${encodeURIComponent(id)}`} replace />
}
