import { useQuery } from '@tanstack/react-query'
import { auth } from '../../api/auth'

export const SESSION_KEY = ['session'] as const

export function useSession() {
  return useQuery({ queryKey: SESSION_KEY, queryFn: auth.session, staleTime: 60_000, retry: false })
}
