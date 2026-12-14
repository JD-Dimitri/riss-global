import { Link } from 'react-router'
import { ApiStatus } from '../components/ApiStatus'

const entries = [
  {
    to: '/encyclopedia',
    title: 'Encyclopédie',
    text: 'Lire, rechercher et rédiger les articles du corpus.',
  },
  {
    to: '/neural',
    title: 'Réseau neuronal',
    text: 'Explorer les interdépendances du corpus en 3D.',
  },
]

export function HomePage() {
  return (
    <main className="mx-auto flex max-w-5xl flex-col gap-10 px-4 py-12 sm:px-8">
      <header className="flex flex-col gap-3">
        <p className="text-xs tracking-[0.3em] text-riss-cyan uppercase">RISS GLOBAL</p>
        <h1 className="text-3xl font-semibold sm:text-4xl">Encyclopédie systémique de la société humaine</h1>
        <p className="max-w-2xl text-riss-muted">
          Comprendre les interdépendances du monde pour repenser son organisation.
        </p>
        <ApiStatus />
      </header>
      <nav aria-label="Entrées principales" className="grid gap-4 sm:grid-cols-2">
        {entries.map((entry) => (
          <Link
            key={entry.to}
            to={entry.to}
            className="rounded-xl border border-riss-line bg-riss-panel p-6 transition-colors hover:border-riss-cyan focus-visible:outline-2 focus-visible:outline-riss-cyan"
          >
            <h2 className="text-xl font-medium text-riss-cyan">{entry.title}</h2>
            <p className="mt-2 text-sm text-riss-muted">{entry.text}</p>
          </Link>
        ))}
      </nav>
      <footer className="text-xs text-riss-muted">
        Version de développement MVP01 : seul un jeu de démonstration fictif est publié.
      </footer>
    </main>
  )
}
