import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useId, useState, type FormEvent } from 'react'
import { editorRelations, type RelationInput } from '../../api/editor'
import { ApiError } from '../../api/knowledge'

/** Types proposés à la création ; les types causaux exigent une justification (contrôlée aussi par l'API). */
const RELATION_TYPES = [
  'RELATED_TO',
  'BELONGS_TO',
  'PART_OF',
  'DEPENDS_ON',
  'REGULATED_BY',
  'DOCUMENTED_BY',
  'CORRELATES_WITH',
  'MAY_CAUSE',
  'CAUSES',
  'AGGRAVATES',
  'REDUCES',
  'PREVENTS',
  'IMPACTS',
  'SUPPORTS',
  'REFUTES',
  'CONTRADICTS',
  'DERIVED_FROM',
  'PRECEDES',
  'FOLLOWS',
  'REQUIRES_INVESTIGATION',
] as const
const CAUSAL_TYPES = new Set(['CAUSES', 'AGGRAVATES', 'REDUCES', 'PREVENTS', 'IMPACTS'])
/** Jamais FE à la création : l'établissement d'un fait relève de la relecture. */
const CREATION_STATUSES = [
  ['HYP', 'Hypothèse'],
  ['INV', 'À investiguer'],
  ['FR', 'Fait rapporté'],
  ['CTR', 'Controverse'],
  ['INC', 'Inconnue'],
] as const

/** Formulaire de création de relation (CA09), réservé à la rédaction. La relation créée reste DRAFT. */
export function RelationForm({ source, csrf }: { source: string; csrf: string | null }) {
  const uid = useId()
  const queryClient = useQueryClient()
  const [open, setOpen] = useState(false)
  const [target, setTarget] = useState('')
  const [targetKind, setTargetKind] = useState<'entry' | 'domain'>('entry')
  const [type, setType] = useState<string>('RELATED_TO')
  const [status, setStatus] = useState<string>('HYP')
  const [description, setDescription] = useState('')
  const [justification, setJustification] = useState('')
  const causal = CAUSAL_TYPES.has(type)

  const create = useMutation({
    mutationFn: (input: RelationInput) => editorRelations.create(input, csrf),
    onSuccess: () => {
      setTarget('')
      setDescription('')
      setJustification('')
      void queryClient.invalidateQueries({ queryKey: ['node-relations', source] })
      void queryClient.invalidateQueries({ queryKey: ['graph'] })
      void queryClient.invalidateQueries({ queryKey: ['neighborhood'] })
    },
  })

  if (!open) {
    return (
      <button
        type="button"
        className="self-start text-sm text-riss-cyan underline"
        onClick={() => setOpen(true)}
      >
        Ajouter une relation
      </button>
    )
  }

  const submit = (e: FormEvent) => {
    e.preventDefault()
    create.mutate({
      source,
      target: target.trim(),
      targetKind,
      type,
      epistemicStatus: status,
      description: description.trim() || null,
      justification: justification.trim() || null,
    })
  }
  const field = 'rounded border border-riss-line bg-riss-panel px-2 py-1 text-sm'

  return (
    <form
      onSubmit={submit}
      className="flex flex-col gap-2 rounded border border-riss-line p-2"
      aria-label="Nouvelle relation"
    >
      <p className="text-xs text-riss-muted">
        La relation sera créée en brouillon (DRAFT), d’origine collaborative. Aucun fait établi à la création.
      </p>
      <label htmlFor={`${uid}-kind`} className="text-xs">
        Cible
      </label>
      <select
        id={`${uid}-kind`}
        className={field}
        value={targetKind}
        onChange={(e) => setTargetKind(e.target.value === 'domain' ? 'domain' : 'entry')}
      >
        <option value="entry">Entrée (identifiant)</option>
        <option value="domain">Domaine (code)</option>
      </select>
      <label htmlFor={`${uid}-target`} className="text-xs">
        {targetKind === 'domain' ? 'Code du domaine' : 'Identifiant de l’entrée cible'}
      </label>
      <input
        id={`${uid}-target`}
        className={field}
        required
        maxLength={64}
        value={target}
        onChange={(e) => setTarget(e.target.value)}
      />
      <label htmlFor={`${uid}-type`} className="text-xs">
        Type de relation
      </label>
      <select id={`${uid}-type`} className={field} value={type} onChange={(e) => setType(e.target.value)}>
        {RELATION_TYPES.map((t) => (
          <option key={t} value={t}>
            {t}
            {CAUSAL_TYPES.has(t) ? ' (causale)' : ''}
          </option>
        ))}
      </select>
      <label htmlFor={`${uid}-status`} className="text-xs">
        Statut épistémique
      </label>
      <select
        id={`${uid}-status`}
        className={field}
        value={status}
        onChange={(e) => setStatus(e.target.value)}
      >
        {CREATION_STATUSES.map(([value, label]) => (
          <option key={value} value={value}>
            {value} — {label}
          </option>
        ))}
      </select>
      <label htmlFor={`${uid}-desc`} className="text-xs">
        Description
      </label>
      <textarea
        id={`${uid}-desc`}
        className={field}
        maxLength={2000}
        value={description}
        onChange={(e) => setDescription(e.target.value)}
      />
      <label htmlFor={`${uid}-just`} className="text-xs">
        Justification{causal ? ' (obligatoire pour une relation causale)' : ''}
      </label>
      <textarea
        id={`${uid}-just`}
        className={field}
        required={causal}
        maxLength={4000}
        value={justification}
        onChange={(e) => setJustification(e.target.value)}
      />
      <div className="flex gap-2">
        <button
          type="submit"
          disabled={create.isPending}
          className="rounded border border-riss-cyan px-3 py-1 text-sm text-riss-cyan disabled:opacity-50"
        >
          Créer la relation
        </button>
        <button type="button" className="text-sm underline" onClick={() => setOpen(false)}>
          Fermer
        </button>
      </div>
      <p role="status" className="text-sm">
        {create.isSuccess ? 'Relation créée en brouillon.' : ''}
        {create.isError
          ? `Refusée : ${create.error instanceof ApiError ? create.error.message : 'erreur inattendue'}`
          : ''}
      </p>
    </form>
  )
}
