import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { useNavigate, useSearchParams } from 'react-router'
import { auth } from '../../api/auth'
import { SiteHeader } from '../../components/SiteHeader'
import { SESSION_KEY } from './useSession'

/** N'accepte qu'un retour vers une page interne (pas de redirection ouverte). */
function safeNext(next: string | null): string {
  return next && next.startsWith('/') && !next.startsWith('//') ? next : '/encyclopedia'
}

export function LoginPage() {
  const [params] = useSearchParams()
  const navigate = useNavigate()
  const client = useQueryClient()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const login = useMutation({
    mutationFn: () => auth.login(email, password),
    onSuccess: (session) => {
      client.setQueryData(SESSION_KEY, session)
      void navigate(safeNext(params.get('next')))
    },
  })
  const submit = (e: FormEvent) => {
    e.preventDefault()
    login.mutate()
  }
  return (
    <div className="min-h-screen">
      <SiteHeader title="Connexion" />
      <main className="mx-auto max-w-sm px-4 py-12">
        <h2 className="text-xl font-semibold">Espace de rédaction</h2>
        <form onSubmit={submit} className="mt-6 flex flex-col gap-4">
          <label className="flex flex-col gap-1 text-sm">
            Adresse électronique
            <input
              type="email"
              autoComplete="username"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="rounded border border-riss-line bg-riss-panel px-2 py-1"
            />
          </label>
          <label className="flex flex-col gap-1 text-sm">
            Mot de passe
            <input
              type="password"
              autoComplete="current-password"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="rounded border border-riss-line bg-riss-panel px-2 py-1"
            />
          </label>
          {login.isError ? (
            <p role="alert" className="text-sm text-amber-300">
              {login.error.message}
            </p>
          ) : null}
          <button
            type="submit"
            disabled={login.isPending}
            className="rounded border border-riss-cyan px-3 py-2 text-riss-cyan disabled:opacity-50"
          >
            {login.isPending ? 'Connexion…' : 'Se connecter'}
          </button>
        </form>
      </main>
    </div>
  )
}
