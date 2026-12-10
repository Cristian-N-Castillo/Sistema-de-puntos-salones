import { Link, usePage } from '@inertiajs/react'
import { useEffect, useRef } from 'react'
import { Menu, Sparkles } from 'lucide-react'
import { sections } from '../Utils/dashboardSections'

type Props = {
  mobile?: boolean
  collapsed?: boolean
  onToggle: () => void
  open?: boolean
}

export default function Sidebar({ mobile, collapsed, onToggle, open }: Props) {
  const dialog = useRef<HTMLDialogElement>(null)
  const toggle = useRef<HTMLButtonElement>(null)
  const path = usePage().url.split(/[?#]/, 1)[0]

  useEffect(() => {
    if (open && dialog.current && !dialog.current.open) {
      dialog.current.showModal()
      toggle.current?.focus()
    }
    if (!open && dialog.current?.open) dialog.current.close()
  }, [open])

  const content = (
    <>
      <div className="brand-row">
        {!collapsed && <Link href="/" className="brand" aria-label="Kora, resumen" onClick={mobile ? onToggle : undefined}>
          <span className="brand-mark"><Sparkles size={22} aria-hidden="true" /></span>
          <span>Kora</span>
        </Link>}
        <button type="button" ref={toggle} className="icon-button sidebar-toggle" onClick={onToggle}
          aria-controls={mobile ? 'mobile-navigation' : 'desktop-navigation'}
          aria-expanded={mobile ? open : !collapsed}
          aria-label={mobile ? 'Cerrar menú' : collapsed ? 'Expandir menú' : 'Contraer menú'}>
          <Menu size={21} aria-hidden="true" />
        </button>
      </div>
      <nav className="sidebar-nav" aria-label="Secciones de Kora">
        {sections.map(({ href, label, icon: Icon }) => (
          <Link href={href} key={href} aria-current={path === href || path.startsWith(href + '/') ? 'page' : undefined}
            onClick={mobile ? onToggle : undefined} aria-label={label} title={collapsed ? label : undefined}>
            <Icon size={19} aria-hidden="true" />{!collapsed && label}
          </Link>
        ))}
      </nav>
    </>
  )

  if (mobile) return (
    <dialog ref={dialog} id="mobile-navigation" className="sidebar mobile-sidebar"
      aria-label="Menú de Kora" onCancel={onToggle} onClick={(event) => {
        if (event.target === event.currentTarget) onToggle()
      }}>
      <div className="drawer-content">{content}</div>
    </dialog>
  )

  return <aside id="desktop-navigation" className="sidebar desktop-sidebar">{content}</aside>
}
