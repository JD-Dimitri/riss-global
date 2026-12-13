import { Link } from 'react-router'

export function NotFoundPage() {
  return (
    <main className="mx-auto max-w-3xl px-4 py-12 sm:px-8">
      <h1 className="text-2xl font-semibold">Page introuvable</h1>
      <p className="mt-3 text-riss-muted">Cette adresse ne correspond à aucune page de RISS GLOBAL.</p>
      <Link to="/" className="mt-6 inline-block text-riss-cyan underline">
        Retour à l’accueil
      </Link>
    </main>
  )
}
