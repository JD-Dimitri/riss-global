import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Link, Navigate, useLocation, useNavigate, useParams, useSearchParams } from 'react-router'
import { isEditor } from '../../api/auth'
import { editor, type ArticleInput, type EditorArticle } from '../../api/editor'
import type { ArticleSection } from '../../api/knowledge'
import { SiteHeader } from '../../components/SiteHeader'
import { useSession } from '../auth/useSession'
import { ArticleBody } from '../encyclopedia/ArticlePage'

const SECTION_TYPES: { value: string; label: string }[] = [
  { value: 'notice', label: 'Avertissement' },
  { value: 'summary', label: 'Résumé' },
  { value: 'definition', label: 'Définition' },
  { value: 'text', label: 'Texte' },
  { value: 'mechanisms', label: 'Mécanismes' },
  { value: 'hypotheses', label: 'Hypothèses' },
  { value: 'controversies', label: 'Controverses' },
  { value: 'proposals', label: 'Propositions à auditer' },
  { value: 'investigations', label: 'Investigations' },
  { value: 'sources', label: 'Sources' },
  { value: 'bibliography', label: 'Bibliographie' },
]

type Draft = { type: string; title: string; text: string; items: string }

function toDraft(s: ArticleSection): Draft {
  return { type: s.type, title: s.title ?? '', text: s.text ?? '', items: (s.items ?? []).join('\n') }
}

function fromDraft(d: Draft): ArticleSection {
  const section: ArticleSection = { type: d.type }
  if (d.title.trim()) section.title = d.title.trim()
  if (d.text.trim()) section.text = d.text.trim()
  const items = d.items
    .split('\n')
    .map((i) => i.trim())
    .filter(Boolean)
  if (items.length > 0 || d.type === 'bibliography' || d.type === 'sources') section.items = items
  return section
}

/** Garde : seuls les comptes de rédaction accèdent à l'éditeur. */
export function ArticleEditorPage() {
  const session = useSession()
  const location = useLocation()
  if (session.isPending) return <p className="p-8 text-sm text-riss-muted">Vérification de la session…</p>
  if (!session.data?.authenticated) {
    return <Navigate to={`/login?next=${encodeURIComponent(location.pathname + location.search)}`} replace />
  }
  if (!isEditor(session.data)) {
    return (
      <div className="min-h-screen">
        <SiteHeader title="Rédaction" />
        <main>
          <p role="alert" className="p-8 text-sm text-riss-muted">
            Votre compte n’a pas le rôle de rédaction.
          </p>
        </main>
      </div>
    )
  }
  return <EditorLoader csrf={session.data.csrfToken} />
}

function EditorLoader({ csrf }: { csrf: string | null }) {
  const { articleId } = useParams()
  const [params] = useSearchParams()
  const existing = useQuery({
    queryKey: ['editor-article', articleId],
    queryFn: () => editor.article(articleId ?? ''),
    enabled: Boolean(articleId),
  })
  if (articleId && existing.isPending) return <p className="p-8 text-sm text-riss-muted">Chargement…</p>
  if (articleId && existing.isError) {
    return (
      <div className="min-h-screen">
        <SiteHeader title="Rédaction" />
        <p role="alert" className="p-8 text-sm text-riss-muted">
          Article introuvable.
        </p>
      </div>
    )
  }
  return (
    <EditorForm
      key={existing.data?.id ?? 'new'}
      article={existing.data}
      nodeParam={params.get('node') ?? ''}
      csrf={csrf}
    />
  )
}

function EditorForm({
  article,
  nodeParam,
  csrf,
}: {
  article: EditorArticle | undefined
  nodeParam: string
  csrf: string | null
}) {
  const client = useQueryClient()
  const navigate = useNavigate()
  const [baseRevision, setBaseRevision] = useState(article?.revision ?? 0)
  const [node, setNode] = useState(nodeParam)
  const [title, setTitle] = useState(article?.title ?? '')
  const [subtitle, setSubtitle] = useState(article?.subtitle ?? '')
  const [comment, setComment] = useState('')
  const [sections, setSections] = useState<Draft[]>(
    article?.content?.sections?.map(toDraft) ?? [
      { type: 'notice', title: '', text: 'Contenu provisoire, non validé.', items: '' },
    ],
  )
  const [saved, setSaved] = useState<EditorArticle | null>(null)

  const save = useMutation({
    mutationFn: () => {
      const input: ArticleInput = {
        title,
        subtitle: subtitle || null,
        comment: comment || null,
        content: { sections: sections.map(fromDraft) },
      }
      return article
        ? editor.update(article.id, { ...input, baseRevision }, csrf)
        : editor.create({ ...input, node }, csrf)
    },
    onSuccess: (result) => {
      setSaved(result)
      setBaseRevision(result.revision)
      setComment('')
      client.setQueryData(['editor-article', result.id], result)
      if (!article) void navigate(`/encyclopedia/${encodeURIComponent(result.id)}/edit`, { replace: true })
      void client.invalidateQueries({ queryKey: ['article', result.id] })
      void client.invalidateQueries({ queryKey: ['revisions', result.id] })
    },
  })

  const update = (i: number, patch: Partial<Draft>) =>
    setSections((all) => all.map((s, j) => (j === i ? { ...s, ...patch } : s)))
  const move = (i: number, delta: number) =>
    setSections((all) => {
      const j = i + delta
      if (j < 0 || j >= all.length) return all
      const copy = [...all]
      const a = copy[i]
      const b = copy[j]
      if (!a || !b) return all
      copy[i] = b
      copy[j] = a
      return copy
    })
  const submit = (e: FormEvent) => {
    e.preventDefault()
    save.mutate()
  }

  return (
    <div className="min-h-screen">
      <SiteHeader title="Rédaction" />
      <main className="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-8 lg:grid-cols-2">
        <form onSubmit={submit} className="flex flex-col gap-4" aria-label="Éditeur d’article">
          <h2 className="text-xl font-semibold">
            {article ? `Modifier ${article.id} (révision ${baseRevision})` : 'Nouvel article'}
          </h2>
          {article ? (
            <p className="text-xs text-riss-muted">
              Nœud {article.node} · {article.nodeTitle} · visibilité {article.visibility}. L’enregistrement
              crée une nouvelle révision ; les révisions précédentes sont conservées.
            </p>
          ) : (
            <label className="flex flex-col gap-1 text-sm">
              Identifiant du nœud
              <input
                required
                value={node}
                onChange={(e) => setNode(e.target.value)}
                className="rounded border border-riss-line bg-riss-panel px-2 py-1"
              />
            </label>
          )}
          <label className="flex flex-col gap-1 text-sm">
            Titre
            <input
              required
              maxLength={300}
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              className="rounded border border-riss-line bg-riss-panel px-2 py-1"
            />
          </label>
          <label className="flex flex-col gap-1 text-sm">
            Sous-titre
            <input
              maxLength={300}
              value={subtitle}
              onChange={(e) => setSubtitle(e.target.value)}
              className="rounded border border-riss-line bg-riss-panel px-2 py-1"
            />
          </label>
          <ol className="flex flex-col gap-4">
            {sections.map((s, i) => (
              <li key={i} className="flex flex-col gap-2 rounded border border-riss-line p-3">
                <fieldset className="flex flex-col gap-2">
                  <legend className="text-sm font-medium text-riss-cyan">Section {i + 1}</legend>
                  <label className="flex flex-col gap-1 text-sm">
                    Type
                    <select
                      value={s.type}
                      onChange={(e) => update(i, { type: e.target.value })}
                      className="rounded border border-riss-line bg-riss-panel px-2 py-1"
                    >
                      {SECTION_TYPES.map((t) => (
                        <option key={t.value} value={t.value}>
                          {t.label}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label className="flex flex-col gap-1 text-sm">
                    Titre de section
                    <input
                      maxLength={200}
                      value={s.title}
                      onChange={(e) => update(i, { title: e.target.value })}
                      className="rounded border border-riss-line bg-riss-panel px-2 py-1"
                    />
                  </label>
                  <label className="flex flex-col gap-1 text-sm">
                    Texte
                    <textarea
                      rows={4}
                      maxLength={20000}
                      value={s.text}
                      onChange={(e) => update(i, { text: e.target.value })}
                      className="rounded border border-riss-line bg-riss-panel px-2 py-1"
                    />
                  </label>
                  <label className="flex flex-col gap-1 text-sm">
                    Éléments (un par ligne)
                    <textarea
                      rows={3}
                      value={s.items}
                      onChange={(e) => update(i, { items: e.target.value })}
                      className="rounded border border-riss-line bg-riss-panel px-2 py-1"
                    />
                  </label>
                </fieldset>
                <div className="flex gap-3 text-xs">
                  <button
                    type="button"
                    onClick={() => move(i, -1)}
                    disabled={i === 0}
                    className="underline disabled:opacity-40"
                  >
                    Monter
                  </button>
                  <button
                    type="button"
                    onClick={() => move(i, 1)}
                    disabled={i === sections.length - 1}
                    className="underline disabled:opacity-40"
                  >
                    Descendre
                  </button>
                  <button
                    type="button"
                    onClick={() => setSections((all) => all.filter((_, j) => j !== i))}
                    className="underline"
                  >
                    Supprimer la section {i + 1}
                  </button>
                </div>
              </li>
            ))}
          </ol>
          <button
            type="button"
            onClick={() => setSections((all) => [...all, { type: 'text', title: '', text: '', items: '' }])}
            className="self-start text-sm text-riss-cyan underline"
          >
            Ajouter une section
          </button>
          <label className="flex flex-col gap-1 text-sm">
            Commentaire de révision
            <input
              maxLength={500}
              value={comment}
              onChange={(e) => setComment(e.target.value)}
              className="rounded border border-riss-line bg-riss-panel px-2 py-1"
            />
          </label>
          {save.isError ? (
            <p role="alert" className="text-sm text-amber-300">
              {save.error.message}
            </p>
          ) : null}
          {saved ? (
            <p role="status" className="text-sm text-riss-cyan">
              Révision {saved.revision} enregistrée.
              {saved.visibility === 'PUBLIC' ? (
                <>
                  {' '}
                  <Link to={`/encyclopedia/${encodeURIComponent(saved.id)}`} className="underline">
                    Voir l’article
                  </Link>
                </>
              ) : (
                ' L’article reste privé : il n’apparaît pas dans l’encyclopédie publique.'
              )}
            </p>
          ) : null}
          <button
            type="submit"
            disabled={save.isPending}
            className="self-start rounded border border-riss-cyan px-4 py-2 text-riss-cyan disabled:opacity-50"
          >
            {save.isPending ? 'Enregistrement…' : 'Enregistrer'}
          </button>
        </form>
        <section
          aria-labelledby="preview-title"
          className="flex flex-col gap-4 lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)] lg:self-start lg:overflow-y-auto"
        >
          <h2 id="preview-title" className="text-xl font-semibold">
            Aperçu
          </h2>
          <h3 className="text-2xl font-semibold">{title || 'Sans titre'}</h3>
          {subtitle ? <p className="text-riss-muted">{subtitle}</p> : null}
          <ArticleBody content={{ sections: sections.map(fromDraft) }} />
        </section>
      </main>
    </div>
  )
}
