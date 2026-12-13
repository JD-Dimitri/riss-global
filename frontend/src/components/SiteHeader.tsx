import { Link, NavLink } from 'react-router'
import { SessionMenu } from './SessionMenu'

const navClass = ({ isActive }: { isActive: boolean }) =>
  isActive ? 'text-riss-cyan underline' : 'hover:text-riss-cyan'

export function SiteHeader({ title }: { title: string }) {
  return (
    <header className="flex flex-wrap items-center gap-4 border-b border-riss-line px-4 py-3">
      <Link to="/" className="text-xs tracking-[0.3em] text-riss-cyan uppercase">
        RISS GLOBAL
      </Link>
      <h1 className="text-lg font-semibold">{title}</h1>
      <nav aria-label="Navigation principale" className="ml-auto flex gap-4 text-sm">
        <NavLink to="/encyclopedia" className={navClass}>
          Encyclopédie
        </NavLink>
        <NavLink to="/neural" className={navClass}>
          RISS NEURAL
        </NavLink>
        <SessionMenu />
      </nav>
    </header>
  )
}
