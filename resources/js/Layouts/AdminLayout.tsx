import { usePage } from '@inertiajs/react'
import { useEffect, useState, type ReactNode } from 'react'
import Sidebar from '../Components/Sidebar'
import AdminNavbar from '../Components/AdminNavbar'
import type { DashboardProps } from '../Types/Dashboard'

export default function AdminLayout({ children }: { children: ReactNode }) {
  const { user, notifications } = usePage<DashboardProps>().props
  const [collapsed, setCollapsed] = useState(false)
  const [mobileOpen, setMobileOpen] = useState(false)

  useEffect(() => {
    const desktop = window.matchMedia('(width > 800px)')
    const closeOnDesktop = () => {
      if (desktop.matches) setMobileOpen(false)
    }
    desktop.addEventListener('change', closeOnDesktop)
    return () => desktop.removeEventListener('change', closeOnDesktop)
  }, [])

  return (
    <div className={`app-shell${collapsed ? ' sidebar-collapsed' : ''}`}>
      <a className="skip-link" href="#contenido">Ir al contenido</a>
      <Sidebar collapsed={collapsed} onToggle={() => setCollapsed((value) => !value)} />
      <Sidebar mobile open={mobileOpen} onToggle={() => setMobileOpen(false)} />
      <div className="workspace">
        <AdminNavbar user={user} notifications={notifications} mobileOpen={mobileOpen}
          openMenu={() => setMobileOpen(true)} />
        <main id="contenido" className="main-content" tabIndex={-1}>{children}</main>
      </div>
    </div>
  )
}
