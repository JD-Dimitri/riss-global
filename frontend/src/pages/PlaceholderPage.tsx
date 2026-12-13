import { Link } from 'react-router'

type Props = { title: string; phase: string }

export function PlaceholderPage({ title, phase }: Props) {
  return (
    <main className="mx-auto max-w-3xl px-4 py-12 sm:px-8">
      <h1 className="text-2xl font-semibold">{title}</h1>
      <p className="mt-3 text-riss-muted">Module prévu à l’étape {phase} du MVP01 : pas encore implémenté.</p>
      <Link to="/" className="mt-6 inline-block text-riss-cyan underline">
        Retour à l’accueil
      </Link>
    </main>
  )
}
