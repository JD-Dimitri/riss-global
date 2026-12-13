import { useMutation } from '@tanstack/react-query'
import { useId, useState, type FormEvent } from 'react'
import { editorInbox, type InboxInput, type InboxTarget } from '../../api/editor'
import { ApiError } from '../../api/knowledge'

/** Nature de l'entrée (V2.0 §29, INB-DEC-04). */
const KINDS = [
  ['IDEA', 'Idée'],
  ['GENERIC_SITUATION', 'Situation générique'],
  ['IDENTIFIABLE_EVENT', 'Événement identifiable'],
  ['SOURCE', 'Source'],
] as const
/** Jamais IA : le verbatim est humain, la reformulation IA est distincte (§29.1). */
const ORIGINS = [
  ['ORI', 'ORI — texte du fondateur'],
  ['COLLABORATIVE', 'Collaborative'],
  ['SOURCE', 'Issue d’une source'],
] as const
const TARGET_NAMES: Record<InboxTarget, string> = { INBOX: 'INBOX', DOMAIN: 'le domaine', NODE: 'le nœud' }

/**
 * « Ajouter un item » (INBOX minimale privée, accord du 13/12/2026), réservé à la rédaction.
 * Choix de la référence RISS où l'information doit être prise en compte : INBOX, un domaine ou un nœud.
 * L'entrée reste un brouillon privé ; elle n'est ni publiée ni rattachée automatiquement au corpus.
 */
export function InboxForm({
  csrf,
  domains,
  currentNode,
}: {
  csrf: string | null
  domains: Map<string, string>
  currentNode: string | null
}) {
  const uid = useId()
  const [open, setOpen] = useState(false)
  const [target, setTarget] = useState<InboxTarget>('INBOX')
  const [domain, setDomain] = useState('')
  const [node, setNode] = useState('')
  const [kind, setKind] = useState<string>('IDEA')
  const [origin, setOrigin] = useState<string>('ORI')
  const [verbatim, setVerbatim] = useState('')

  const create = useMutation({
    mutationFn: (input: InboxInput) => editorInbox.create(input, csrf),
    onSuccess: () => setVerbatim(''),
  })

  if (!open) {
    return (
      <button
        type="button"
        className="self-start rounded border border-riss-cyan px-3 py-1 text-sm text-riss-cyan"
        onClick={() => {
          setNode(currentNode ?? '')
          setOpen(true)
        }}
      >
        Ajouter un item
      </button>
    )
  }

  const targetRef = target === 'DOMAIN' ? domain : target === 'NODE' ? node.trim() : null
  const submit = (e: FormEvent) => {
    e.preventDefault()
    // Le verbatim est envoyé tel quel : aucune reformulation ni suppression d'espaces (INB-DEC-02).
    create.mutate({ verbatim, kind, target, targetRef, origin })
  }
  const field = 'rounded border border-riss-line bg-riss-panel px-2 py-1 text-sm'
  const done = create.data

  return (
    <form
      onSubmit={submit}
      className="flex flex-col gap-2 rounded border border-riss-line p-2"
      aria-label="Ajouter un item"
    >
      <p className="text-xs text-riss-muted">
        Brouillon privé : le texte est conservé tel quel, avec son origine et sa date. Il n’est ni publié ni
        rattaché automatiquement au corpus ; le tri se fait ensuite.
      </p>
      <label htmlFor={`${uid}-target`} className="text-xs">
        Prendre en compte dans
      </label>
      <select
        id={`${uid}-target`}
        className={field}
        value={target}
        onChange={(e) => setTarget(e.target.value as InboxTarget)}
      >
        <option value="INBOX">INBOX</option>
        <option value="DOMAIN">Un domaine</option>
        <option value="NODE">Un nœud existant</option>
      </select>
      {target === 'DOMAIN' ? (
        <>
          <label htmlFor={`${uid}-domain`} className="text-xs">
            Domaine
          </label>
          <select
            id={`${uid}-domain`}
            className={field}
            required
            value={domain}
            onChange={(e) => setDomain(e.target.value)}
          >
            <option value="">Choisir…</option>
            {[...domains].map(([code, label]) => (
              <option key={code} value={code}>
                {code} · {label}
              </option>
            ))}
          </select>
        </>
      ) : null}
      {target === 'NODE' ? (
        <>
          <label htmlFor={`${uid}-node`} className="text-xs">
            Identifiant du nœud
          </label>
          <input
            id={`${uid}-node`}
            className={field}
            required
            maxLength={64}
            value={node}
            onChange={(e) => setNode(e.target.value)}
          />
        </>
      ) : null}
      <label htmlFor={`${uid}-kind`} className="text-xs">
        Nature
      </label>
      <select id={`${uid}-kind`} className={field} value={kind} onChange={(e) => setKind(e.target.value)}>
        {KINDS.map(([value, label]) => (
          <option key={value} value={value}>
            {label}
          </option>
        ))}
      </select>
      <label htmlFor={`${uid}-origin`} className="text-xs">
        Origine
      </label>
      <select
        id={`${uid}-origin`}
        className={field}
        value={origin}
        onChange={(e) => setOrigin(e.target.value)}
      >
        {ORIGINS.map(([value, label]) => (
          <option key={value} value={value}>
            {label}
          </option>
        ))}
      </select>
      <label htmlFor={`${uid}-text`} className="text-xs">
        Information (verbatim)
      </label>
      <textarea
        id={`${uid}-text`}
        className={`${field} min-h-24`}
        required
        maxLength={10000}
        value={verbatim}
        onChange={(e) => setVerbatim(e.target.value)}
      />
      <div className="flex gap-2">
        <button
          type="submit"
          disabled={create.isPending || verbatim.trim() === ''}
          className="rounded border border-riss-cyan px-3 py-1 text-sm text-riss-cyan disabled:opacity-50"
        >
          Valider
        </button>
        <button type="button" className="text-sm underline" onClick={() => setOpen(false)}>
          Fermer
        </button>
      </div>
      <p role="status" className="text-sm">
        {done
          ? `Pris en compte dans ${TARGET_NAMES[done.target]}${done.targetRef ? ` ${done.targetRef}` : ''} : brouillon privé ${done.id}, à trier.`
          : ''}
        {create.isError
          ? `Refusé : ${create.error instanceof ApiError ? create.error.message : 'erreur inattendue'}`
          : ''}
      </p>
    </form>
  )
}
