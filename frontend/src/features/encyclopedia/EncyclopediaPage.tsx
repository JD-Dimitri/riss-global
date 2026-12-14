import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router'
import { api } from '../../api/knowledge'
import { SiteHeader } from '../../components/SiteHeader'

/** Accueil de l'encyclopédie : liste des articles publics (F4, lecture). */
export function EncyclopediaPage() {
  const [page, setPage] = useState(1)
  const articles = useQuery({
    queryKey: ['articles', page],
    queryFn: ({ signal }) => api.articles(page, signal),
  })

  return (
    <div className="min-h-screen">
      <SiteHeader title="Encyclopédie" />
      <main className="mx-auto flex max-w-4xl flex-col gap-6 px-4 py-8 sm:px-8">
        <p className="text-sm text-riss-muted">
          Articles publics. Chaque article est relié à un nœud du réseau RISS NEURAL et conserve l’historique
          complet de ses révisions. Les statuts éditorial et scientifique sont affichés pour chaque article.
        </p>
        {articles.isPending ? <p className="text-sm text-riss-muted">Chargement des articles…</p> : null}
        {articles.isError ? (
          <p role="alert" className="text-sm text-riss-muted">
            Les articles n’ont pas pu être chargés.
          </p>
        ) : null}
        {articles.data && articles.data.items.length === 0 ? (
          <p className="text-sm text-riss-muted">Aucun article public pour l’instant.</p>
        ) : null}
        <ul aria-label="Articles" className="flex flex-col gap-3">
          {articles.data?.items.map((a) => (
            <li key={a.id} className="rounded-xl border border-riss-line bg-riss-panel p-4">
              <Link
                to={`/encyclopedia/${encodeURIComponent(a.id)}`}
                className="text-lg font-medium text-riss-cyan underline"
              >
                {a.title}
              </Link>
              {a.subtitle ? <p className="text-sm text-riss-muted">{a.subtitle}</p> : null}
              <p className="mt-2 text-xs text-riss-muted">
                {a.id} · révision {a.revision} · éditorial {a.editorialStatus} · scientifique{' '}
                {a.scientificStatus}
              </p>
            </li>
          ))}
        </ul>
        {articles.data && articles.data.pages > 1 ? (
          <nav aria-label="Pagination" className="flex items-center gap-3 text-sm">
            <button
              type="button"
              disabled={page <= 1}
              onClick={() => setPage((p) => p - 1)}
              className="underline disabled:opacity-40"
            >
              Précédent
            </button>
            <span>
              Page {articles.data.page} sur {articles.data.pages}
            </span>
            <button
              type="button"
              disabled={page >= articles.data.pages}
              onClick={() => setPage((p) => p + 1)}
              className="underline disabled:opacity-40"
            >
              Suivant
            </button>
          </nav>
        ) : null}
      </main>
    </div>
  )
}
