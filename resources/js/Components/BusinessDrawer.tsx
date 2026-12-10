import { CalendarClock, Globe2, UserRound, X } from 'lucide-react'
import { useEffect, useRef } from 'react'
import type { BusinessDetail } from '../Types/Business'
import { count, initials, longDate } from '../Utils/businesses'
import BusinessStatus from './BusinessStatus'

/**
 * Ficha de un negocio en un panel lateral. Usa <dialog> modal: el foco queda dentro,
 * Escape lo cierra y, al cerrar, el foco vuelve al elemento que lo abrió.
 */
export default function BusinessDrawer({ business, onClose }: { business: BusinessDetail | null; onClose: () => void }) {
  const dialog = useRef<HTMLDialogElement>(null)
  const opener = useRef<Element | null>(null)

  useEffect(() => {
    const element = dialog.current
    if (!element) return
    if (business && !element.open) {
      opener.current = document.activeElement
      element.showModal()
    }
    if (!business && element.open) {
      element.close()
      if (opener.current instanceof HTMLElement && opener.current.isConnected) opener.current.focus()
    }
  }, [business])

  return (
    <dialog ref={dialog} className="business-drawer" aria-labelledby="business-drawer-title"
      onCancel={(event) => {
        event.preventDefault()
        onClose()
      }}
      onClick={(event) => {
        if (event.target === event.currentTarget) onClose()
      }}>
      {business && (
        <div className="business-drawer-content">
          <header className="business-drawer-header">
            <span className="business-avatar business-avatar-lg" aria-hidden="true">{initials(business.name)}</span>
            <div>
              <h2 id="business-drawer-title">{business.name}</h2>
              <p className="business-slug">{business.slug}</p>
            </div>
            <button type="button" className="icon-button business-drawer-close" onClick={onClose} aria-label="Cerrar ficha" autoFocus>
              <X size={18} aria-hidden="true" />
            </button>
          </header>

          <div className="business-badges">
            <BusinessStatus published={business.published} />
          </div>

          {business.description && <p className="business-description">{business.description}</p>}

          <section aria-labelledby="ficha-estado">
            <h3 id="ficha-estado">Estado en Kora</h3>
            <dl className="business-facts">
              <div><dt>Publicación</dt><dd>{business.published ? 'Visible para clientes' : 'No visible para clientes'}</dd></div>
              <div><dt>Habilitación</dt><dd className="business-pending">{business.enabled === null ? 'Sin fuente · falta el registro de habilitación' : business.enabled ? 'Habilitado' : 'No habilitado'}</dd></div>
              <div><dt>Plan</dt><dd className="business-pending">{business.plan ?? 'Sin fuente · faltan las tablas de planes'}</dd></div>
            </dl>
          </section>

          <section aria-labelledby="ficha-equipo">
            <h3 id="ficha-equipo">Equipo y oferta</h3>
            <dl className="business-stats">
              <div><dt>Profesionales activos</dt><dd>{count.format(business.professionals)}</dd></div>
              <div><dt>Servicios activos</dt><dd>{count.format(business.services)}</dd></div>
              <div><dt>Miembros activos</dt><dd>{count.format(business.members)}</dd></div>
            </dl>
          </section>

          <section aria-labelledby="ficha-propietarios">
            <h3 id="ficha-propietarios">Propietarios</h3>
            {business.owners.length > 0 ? (
              <ul className="business-owners">
                {business.owners.map(({ name, email }) => (
                  <li key={email}>
                    <span className="business-owner-icon" aria-hidden="true"><UserRound size={15} /></span>
                    <span><strong>{name}</strong><small>{email}</small></span>
                  </li>
                ))}
              </ul>
            ) : <p className="business-muted">Sin propietario registrado.</p>}
          </section>

          <section aria-labelledby="ficha-registro">
            <h3 id="ficha-registro">Registro</h3>
            <dl className="business-facts">
              <div><dt><CalendarClock size={15} aria-hidden="true" />Creado</dt><dd><time dateTime={business.createdAt}>{longDate.format(new Date(business.createdAt))}</time></dd></div>
              <div><dt><CalendarClock size={15} aria-hidden="true" />Actualizado</dt><dd><time dateTime={business.updatedAt}>{longDate.format(new Date(business.updatedAt))}</time></dd></div>
              <div><dt><Globe2 size={15} aria-hidden="true" />Zona horaria</dt><dd>{business.timezone}</dd></div>
            </dl>
          </section>
        </div>
      )}
    </dialog>
  )
}
