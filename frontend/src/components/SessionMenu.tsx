import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router'
import { auth } from '../api/auth'
import { SESSION_KEY, useSession } from '../features/auth/useSession'

export function SessionMenu() {
  const session = useSession()
  const client = useQueryClient()
  const location = useLocation()
  const logout = useMutation({
    mutationFn: () => auth.logout(session.data?.csrfToken ?? null),
    onSettled: () => client.invalidateQueries({ queryKey: SESSION_KEY }),
  })
  if (!session.data) return null
  if (!session.data.authenticated || !session.data.user) {
    if (location.pathname === '/login') return null
    return (
      <Link to={`/login?next=${encodeURIComponent(location.pathname)}`} className="hover:text-riss-cyan">
        Connexion
      </Link>
    )
  }
  return (
    <span className="flex items-center gap-3">
      <span className="text-riss-muted">{session.data.user.displayName}</span>
      <button type="button" onClick={() => logout.mutate()} className="underline hover:text-riss-cyan">
        Déconnexion
      </button>
    </span>
  )
}
