import { Link } from '@inertiajs/react'
import { Bell, LogOut, Menu, UserRound, UserRoundCog } from 'lucide-react'
import CommandPalette from './CommandPalette'
import ThemeToggle from './ThemeToggle'
import type { DashboardProps } from '../Types/Dashboard'

type Props = Pick<DashboardProps, 'user' | 'notifications'> & {
  mobileOpen: boolean
  openMenu: () => void
}

export default function AdminNavbar({ user, notifications, mobileOpen, openMenu }: Props) {
  return (
    <header className="topbar">
      <button type="button" className="icon-button mobile-toggle" aria-label="Abrir menú"
        aria-controls="mobile-navigation" aria-expanded={mobileOpen} onClick={(event) => {
          event.currentTarget.focus()
          openMenu()
        }}>
        <Menu size={21} aria-hidden="true" />
      </button>
      <span className="topbar-label">Superadministración</span>
      <CommandPalette />
      <ThemeToggle />
      <details className="topbar-menu">
        <summary className="icon-button" aria-label="Notificaciones"><Bell size={20} /></summary>
        <div className="popover"><strong>Notificaciones</strong>
          {notifications.length > 0
            ? <ul>{notifications.map(({ id, message }) => <li key={id}>{message}</li>)}</ul>
            : <p>No hay notificaciones disponibles.</p>}
        </div>
      </details>
      <details className="topbar-menu">
        <summary className="avatar" aria-label="Perfil de usuario"><UserRound size={19} /></summary>
        <div className="popover">
          <strong>{user?.name ?? 'Sin sesión iniciada'}</strong>
          {user && <p>{user.email}</p>}
          {user && (
            <Link href="/cuenta" className="popover-action"
              onClick={(event) => event.currentTarget.closest('details')?.removeAttribute('open')}>
              <UserRoundCog size={16} aria-hidden="true" />Mi cuenta y seguridad
            </Link>
          )}
          {user && (
            <Link href="/logout" method="post" as="button" className="popover-action">
              <LogOut size={16} aria-hidden="true" />Cerrar sesión
            </Link>
          )}
        </div>
      </details>
    </header>
  )
}
