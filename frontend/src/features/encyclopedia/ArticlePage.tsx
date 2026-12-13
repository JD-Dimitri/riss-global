import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { api, ApiError, type ArticleContent } from '../../api/knowledge'
import { isEditor } from '../../api/auth'
import { SiteHeader } from '../../components/SiteHeader'
import { useSession } from '../auth/useSession'
import { PermalinkQr } from '../permalink/PermalinkQr'

const dateFormat = new Intl.DateTimeFormat('fr-FR', {
  dateStyle: 'long',
  timeStyle: 'short',
  timeZone: 'Europe/Paris',
})

function formatDate(iso: string): string {
  const d = new Date(iso)
  return Number.isNaN(d.getTime()) ? iso : dateFormat.format(d)
}

/** Rendu d'un contenu structuré en sections (format « standard » des articles RISS). */
export function ArticleBody({ content }: { content: ArticleContent | null | undefined }) {
  const sections = content?.sections ?? []
  if (sections.length === 0)
    return <p className="text-sm text-riss-muted">Cet article n’a pas encore de contenu.</p>
  return (
    <div className="flex flex-col gap-6">
      {sections.map((s, i) =>
        s.type === 'notice' ? (
          <p key={i} role="note" className="rounded border border-amber-400/60 bg-amber-400/10 p-3 text-sm">
            {s.text}
          </p>
        ) : (
          <section key={i} aria-label={s.title ?? s.type}>
            {s.title ? <h2 className="text-lg font-medium text-riss-cyan">{s.title}</h2> : null}
            {s.text ? <p className="mt-2 leading-relaxed">{s.text}</p> : null}
            {s.items ? (
              s.items.length > 0 ? (
                <ul className="mt-2 list-disc pl-6">
                  {s.items.map((item) => (
                    <li key={item}>{item}</li>
                  ))}
                </ul>
              ) : (
                <p className="mt-2 text-sm text-riss-muted">Aucun élément pour l’instant.</p>
              )
            ) : null}
          </section>
        ),
      )}
    </div>
  )
}

/** Lecture d'un article et de ses révisions ; lien bidirectionnel vers le nœud RISS NEURAL. */
export function ArticlePage() {
  const { articleId = '', revision } = useParams()
  const revisionNumber = revision ? Number(revision) : null
  const session = useSession()
  const article = useQuery({
    queryKey: ['article', articleId],
    queryFn: ({ signal }) => api.article(articleId, signal),
  })
  const revisions = useQuery({
    queryKey: ['revisions', articleId],
    queryFn: ({ signal }) => api.revisions(articleId, signal),
  })
  const oldRevision = useQuery({
    queryKey: ['revision', articleId, revisionNumber],
    queryFn: ({ signal }) => api.revision(articleId, revisionNumber ?? 0, signal),
    enabled: revisionNumber !== null && Number.isInteger(revisionNumber),
  })

  if (article.isPending) {
    return (
      <div className="min-h-screen">
        <SiteHeader title="Encyclopédie" />
        <p className="p-8 text-sm text-riss-muted">Chargement de l’article…</p>
      </div>
    )
  }
  if (article.isError) {
    const notFound = article.error instanceof ApiError && article.error.status === 404
    return (
      <div className="min-h-screen">
        <SiteHeader title="Encyclopédie" />
        <main className="p-8">
          <p role="alert" className="text-sm text-riss-muted">
            {notFound ? 'Cet article est introuvable ou non public.' : 'L’article n’a pas pu être chargé.'}
          </p>
          <Link to="/encyclopedia" className="text-sm text-riss-cyan underline">
            Retour à la liste des articles
          </Link>
        </main>
      </div>
    )
  }

  const a = article.data
  const showingOld = revisionNumber !== null && revisionNumber !== a.revision
  const content = showingOld ? oldRevision.data?.content : a.content

  return (
    <div className="min-h-screen">
      <SiteHeader title="Encyclopédie" />
      <div className="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-8 lg:grid-cols-[1fr_18rem]">
        <main>
          <article aria-labelledby="article-title" className="flex flex-col gap-6">
            <header>
              <p className="text-xs tracking-widest text-riss-muted uppercase">{a.id}</p>
              <h1 id="article-title" className="text-3xl font-semibold">
                {a.title}
              </h1>
              {a.subtitle ? <p className="mt-1 text-riss-muted">{a.subtitle}</p> : null}
            </header>
            {showingOld ? (
              <p role="status" className="rounded border border-riss-line p-3 text-sm">
                Vous consultez la révision {revisionNumber}, qui n’est pas la version courante ({a.revision}).{' '}
                <Link to={`/encyclopedia/${encodeURIComponent(a.id)}`} className="text-riss-cyan underline">
                  Lire la version courante
                </Link>
              </p>
            ) : null}
            {showingOld && oldRevision.isError ? (
              <p role="alert" className="text-sm text-riss-muted">
                Cette révision est introuvable.
              </p>
            ) : (
              <ArticleBody content={content} />
            )}
          </article>
        </main>
        <aside aria-label="Informations sur l’article" className="flex flex-col gap-5 text-sm">
          <Link
            to={`/neural/${encodeURIComponent(a.node)}`}
            className="rounded border border-riss-cyan px-3 py-2 text-center text-riss-cyan"
          >
            Voir dans RISS NEURAL
          </Link>
          {isEditor(session.data) ? (
            <Link
              to={`/encyclopedia/${encodeURIComponent(a.id)}/edit`}
              className="rounded border border-riss-line px-3 py-2 text-center"
            >
              Modifier l’article
            </Link>
          ) : null}
          <dl className="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
            <dt className="text-riss-muted">Nœud</dt>
            <dd>{a.node}</dd>
            <dt className="text-riss-muted">Statut éditorial</dt>
            <dd>{a.editorialStatus}</dd>
            <dt className="text-riss-muted">Statut scientifique</dt>
            <dd>{a.scientificStatus}</dd>
            <dt className="text-riss-muted">Mise à jour</dt>
            <dd>{formatDate(a.updatedAt)}</dd>
          </dl>
          <PermalinkQr path={`/a/${encodeURIComponent(a.id)}`} label={a.id} />
          <section aria-labelledby="revisions-title">
            <h2 id="revisions-title" className="font-medium text-riss-cyan">
              Historique des révisions
            </h2>
            <ol className="mt-2 flex flex-col gap-2">
              {revisions.data?.items.map((r) => (
                <li key={r.number}>
                  <Link
                    to={`/encyclopedia/${encodeURIComponent(a.id)}/revisions/${r.number}`}
                    aria-current={(revisionNumber ?? a.revision) === r.number ? 'page' : undefined}
                    className="underline aria-[current=page]:text-riss-cyan"
                  >
                    Révision {r.number}
                  </Link>
                  <span className="block text-xs text-riss-muted">
                    {formatDate(r.createdAt)} · {r.author}
                    {r.comment ? ` · ${r.comment}` : ''}
                  </span>
                </li>
              ))}
            </ol>
          </section>
        </aside>
      </div>
    </div>
  )
}
