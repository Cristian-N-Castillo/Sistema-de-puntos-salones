import { Head, Link } from '@inertiajs/react'
import type { PlatformMetrics } from '../Types/Dashboard'

const timeZone = 'America/Santiago'
const dateFormat = new Intl.DateTimeFormat('es-CL', { dateStyle: 'full', timeZone })
const isoDate = new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone })
const shortDate = new Intl.DateTimeFormat('es-CL', { dateStyle: 'medium', timeZone })
const count = new Intl.NumberFormat('es-CL')
const clp = new Intl.NumberFormat('es-CL', { style: 'currency', currency: 'CLP', maximumFractionDigits: 0 })

export default function Dashboard({ metrics }: { metrics?: PlatformMetrics }) {
  const today = new Date()
  const indicators = metrics && [
    { label: 'Negocios registrados', value: count.format(metrics.businesses) },
    { label: 'Negocios activos', value: metrics.activeBusinesses === null ? null : count.format(metrics.activeBusinesses),
      pending: 'Falta un registro de habilitación de Kora.' },
    { label: 'Usuarios registrados', value: count.format(metrics.users) },
    { label: 'Ingresos de Kora', value: metrics.revenue === null ? null : clp.format(metrics.revenue),
      pending: 'Falta la facturación de la plataforma.' },
  ]

  return (
    <>
      <Head title="Resumen general" />
      <header className="overview-header">
        <h1>Resumen general</h1>
        <time dateTime={isoDate.format(today)}>{dateFormat.format(today)}</time>
        <p>Supervisa el crecimiento y la disponibilidad de Kora.</p>
      </header>
      {indicators ? (
        <dl className="overview-metrics">
          {indicators.map(({ label, value, pending }) => (
            <div key={label}>
              <dt>{label}</dt>
              {value === null
                ? <dd className="metric-pending">Sin fuente<span>{pending}</span></dd>
                : <dd>{value}</dd>}
            </div>
          ))}
        </dl>
      ) : (
        <p className="overview-notice">Los indicadores globales aparecerán cuando se verifiquen sus fuentes de datos y se habilite el acceso de superadministración.</p>
      )}
      <div className="overview-grid">
        <section className="overview-section" aria-labelledby="growth-title">
          <h2 id="growth-title">Crecimiento de la plataforma</h2>
          <p>Negocios registrados a lo largo del tiempo.</p>
          <div className="overview-empty">Serie histórica pendiente de verificar.</div>
        </section>
        <section className="overview-section" aria-labelledby="status-title">
          <div className="overview-section-heading">
            <h2 id="status-title">Estado de la plataforma</h2>
            <Link href="/sistema">Ver Sistema</Link>
          </div>
          <p>Disponibilidad e incidencias abiertas pendientes de una fuente verificable.</p>
        </section>
      </div>
      <section className="overview-section overview-recent" aria-labelledby="recent-title">
        <div className="overview-section-heading">
          <h2 id="recent-title">Negocios recientes</h2>
          <Link href="/negocios">Ver negocios</Link>
        </div>
        <table className="overview-table">
          <thead><tr><th scope="col">Nombre</th><th scope="col">Publicación</th><th scope="col">Fecha de registro</th></tr></thead>
          <tbody>
            {!metrics && <tr><td colSpan={3}>Listado pendiente de una fuente verificable.</td></tr>}
            {metrics?.recentBusinesses.length === 0 && <tr><td colSpan={3}>Todavía no hay negocios registrados.</td></tr>}
            {metrics?.recentBusinesses.map(({ id, name, published, createdAt }) => (
              <tr key={id}>
                <td><Link href={`/negocios/${id}`} className="overview-table-link">{name}</Link></td>
                <td>{published ? 'Publicado' : 'Borrador'}</td>
                <td><time dateTime={createdAt}>{shortDate.format(new Date(createdAt))}</time></td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    </>
  )
}
