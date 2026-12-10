import { Head, Link } from '@inertiajs/react'
import WebAvailability from '../Components/WebAvailability'
import { platformModules, systemViews, type PlatformModuleId, type SystemViewId } from '../Utils/platformModules'

export default function PlatformModule({ module, tab = 'estado' }: { module: PlatformModuleId; tab?: SystemViewId }) {
  const { title, description, sections } = module === 'sistema'
    ? { title: 'Sistema', description: 'Disponibilidad, incidencias y configuración de Kora.', sections: systemViews[tab].sections }
    : platformModules[module]

  return (
    <>
      <Head title={title} />
      <header className="overview-header">
        <h1>{title}</h1>
        <p>{description}</p>
      </header>
      {module === 'sistema' && (
        <nav className="system-tabs" aria-label="Vistas de Sistema">
          {Object.entries(systemViews).map(([id, { href, label }]) => (
            <Link key={id} href={href} aria-current={tab === id ? 'page' : undefined}>{label}</Link>
          ))}
        </nav>
      )}
      <div className="module-sections">
        {module === 'sistema' && tab === 'estado' && <WebAvailability />}
        {sections.map(({ title, message }) => (
          <section key={title} className="overview-section">
            <h2>{title}</h2>
            <p>{message}</p>
          </section>
        ))}
      </div>
    </>
  )
}
