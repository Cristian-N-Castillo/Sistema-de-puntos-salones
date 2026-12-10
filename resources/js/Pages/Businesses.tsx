import { Head, Link, router } from '@inertiajs/react'
import { Building2, ChevronLeft, ChevronRight, LayoutGrid, List, Rows3, Search, SearchX, X } from 'lucide-react'
import { useEffect, useRef, useState, type ReactNode } from 'react'
import BusinessDrawer from '../Components/BusinessDrawer'
import BusinessStatus from '../Components/BusinessStatus'
import type { BusinessDetail, BusinessDirectory, BusinessFilters, BusinessSummary } from '../Types/Business'
import { businessUrl, count, filterQuery, initials, longDate, shortDate, timeAgo } from '../Utils/businesses'

type Props = {
  directory: BusinessDirectory
  filters: BusinessFilters
  selected: BusinessDetail | null
}

const views = [
  { id: 'lista', label: 'Lista', icon: List },
  { id: 'galeria', label: 'Galería', icon: LayoutGrid },
  { id: 'compacta', label: 'Compacta', icon: Rows3 },
] as const

const plural = (value: number, one: string, many: string) => `${count.format(value)} ${value === 1 ? one : many}`

export default function Businesses({ directory, filters, selected }: Props) {
  const [search, setSearch] = useState(filters.q)
  const [dismissed, setDismissed] = useState(false)
  const firstRender = useRef(true)

  useEffect(() => setDismissed(false), [selected?.id])
  useEffect(() => setSearch(filters.q), [filters.q])

  const visit = (changes: Partial<BusinessFilters>) => router.get('/negocios', filterQuery(filters, { pagina: 1, ...changes }), {
    preserveState: true, preserveScroll: true, replace: true, only: ['directory', 'filters', 'selected'],
  })

  // La búsqueda se envía al servidor cuando se deja de escribir.
  useEffect(() => {
    if (firstRender.current) {
      firstRender.current = false
      return
    }
    if (search.trim() === filters.q) return
    const timer = window.setTimeout(() => visit({ q: search.trim() }), 300)
    return () => window.clearTimeout(timer)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [search])

  const closeDrawer = () => {
    setDismissed(true)
    router.get('/negocios', filterQuery(filters), { preserveState: true, preserveScroll: true, only: ['selected'] })
  }

  const filtered = filters.q !== '' || filters.estado !== 'todos'
  const { items, counts } = directory
  const chips = [
    { id: 'todos', label: 'Todos', value: counts.all },
    { id: 'publicados', label: 'Publicados', value: counts.published },
    { id: 'borradores', label: 'Borradores', value: counts.draft },
  ] as const

  return (
    <>
      <Head title={selected ? `${selected.name} · Negocios` : 'Negocios'} />
      <header className="overview-header">
        <h1>Negocios</h1>
        <div className="view-switch" role="group" aria-label="Forma de mostrar los negocios">
          {views.map(({ id, label, icon: Icon }) => (
            <button key={id} type="button" aria-pressed={filters.vista === id} title={label}
              onClick={() => visit({ vista: id, pagina: filters.pagina })}>
              <Icon size={16} aria-hidden="true" /><span>{label}</span>
            </button>
          ))}
        </div>
        <p>Establecimientos registrados en Kora, con su estado de publicación y su oferta.</p>
      </header>

      <div className="directory-toolbar">
        <label className="directory-search">
          <Search size={16} aria-hidden="true" />
          <span className="visually-hidden">Buscar negocios por nombre o identificador</span>
          <input type="search" value={search} maxLength={100} placeholder="Buscar por nombre o identificador"
            onChange={(event) => setSearch(event.target.value)}
            onKeyDown={(event) => {
              if (event.key === 'Enter') visit({ q: search.trim() })
            }} />
          {search && (
            <button type="button" className="directory-search-clear" aria-label="Borrar búsqueda" onClick={() => {
              setSearch('')
              visit({ q: '' })
            }}><X size={15} aria-hidden="true" /></button>
          )}
        </label>
        <div className="filter-chips" role="group" aria-label="Filtrar por estado de publicación">
          {chips.map(({ id, label, value }) => (
            <button key={id} type="button" className="filter-chip" aria-pressed={filters.estado === id}
              onClick={() => visit({ estado: id })}>
              {label}<span>{count.format(value)}</span>
            </button>
          ))}
        </div>
        <label className="directory-sort">
          <span>Ordenar</span>
          <select value={filters.orden} onChange={(event) => visit({ orden: event.target.value as BusinessFilters['orden'] })}>
            <option value="recientes">Más recientes</option>
            <option value="nombre">Nombre (A–Z)</option>
          </select>
        </label>
      </div>

      <p className="directory-note">El plan contratado y la habilitación por Kora se mostrarán cuando existan sus registros.</p>

      <p className="visually-hidden" role="status">{plural(directory.total, 'negocio encontrado', 'negocios encontrados')}</p>

      {items.length === 0
        ? <DirectoryEmpty filtered={filtered} onReset={() => {
            setSearch('')
            visit({ q: '', estado: 'todos' })
          }} />
        : <DirectoryItems items={items} filters={filters} />}

      {directory.pages > 1 && (
        <nav className="directory-pagination" aria-label="Páginas de negocios">
          <PageLink filters={filters} page={directory.page - 1} disabled={directory.page <= 1}>
            <ChevronLeft size={16} aria-hidden="true" />Anterior
          </PageLink>
          <span>Página {directory.page} de {directory.pages}</span>
          <PageLink filters={filters} page={directory.page + 1} disabled={directory.page >= directory.pages}>
            Siguiente<ChevronRight size={16} aria-hidden="true" />
          </PageLink>
        </nav>
      )}

      <BusinessDrawer business={dismissed ? null : selected} onClose={closeDrawer} />
    </>
  )
}

function PageLink({ filters, page, disabled, children }: { filters: BusinessFilters; page: number; disabled: boolean; children: ReactNode }) {
  if (disabled) return <span className="directory-page-link" aria-disabled="true">{children}</span>
  return (
    <Link className="directory-page-link" href="/negocios" data={filterQuery(filters, { pagina: page })}
      preserveState only={['directory', 'filters']}>{children}</Link>
  )
}

function DirectoryEmpty({ filtered, onReset }: { filtered: boolean; onReset: () => void }) {
  return (
    <div className="directory-empty">
      <span className="directory-empty-icon" aria-hidden="true">{filtered ? <SearchX size={22} /> : <Building2 size={22} />}</span>
      {filtered ? (
        <>
          <h2>Ningún negocio coincide</h2>
          <p>Prueba con otro nombre o quita los filtros.</p>
          <button type="button" className="directory-reset" onClick={onReset}>Quitar filtros</button>
        </>
      ) : (
        <>
          <h2>Aún no hay negocios registrados</h2>
          <p>Cuando un negocio se registre en Kora aparecerá aquí, con su estado y su oferta.</p>
        </>
      )}
    </div>
  )
}

function BusinessLink({ business, filters, className, children }: { business: BusinessSummary; filters: BusinessFilters; className: string; children: ReactNode }) {
  // Abre la ficha sin salir de la lista: solo se pide el negocio seleccionado.
  return (
    <Link href={businessUrl(`/negocios/${business.id}`, filters)} className={className}
      preserveState preserveScroll only={['selected']} aria-label={`Ver ficha de ${business.name}`}>
      {children}
    </Link>
  )
}

function DirectoryItems({ items, filters }: { items: BusinessSummary[]; filters: BusinessFilters }) {
  if (filters.vista === 'galeria') {
    return (
      <ul className="business-gallery">
        {items.map((business) => (
          <li key={business.id}>
            <BusinessLink business={business} filters={filters} className="business-card">
              <span className="business-avatar business-avatar-lg" aria-hidden="true">{initials(business.name)}</span>
              <span className="business-card-name">{business.name}</span>
              <span className="business-slug">{business.slug}</span>
              <BusinessStatus published={business.published} />
              <span className="business-meta">
                {plural(business.professionals, 'profesional', 'profesionales')} · {plural(business.services, 'servicio', 'servicios')}
              </span>
              <time className="business-time" dateTime={business.createdAt} title={longDate.format(new Date(business.createdAt))}>
                Creado {timeAgo(business.createdAt)}
              </time>
            </BusinessLink>
          </li>
        ))}
      </ul>
    )
  }

  if (filters.vista === 'compacta') {
    return (
      <div className="business-table-wrap">
        <table className="business-table">
          <thead>
            <tr>
              <th scope="col">Negocio</th>
              <th scope="col">Estado</th>
              <th scope="col" className="numeric">Profesionales</th>
              <th scope="col" className="numeric">Servicios</th>
              <th scope="col">Plan</th>
              <th scope="col">Creado</th>
            </tr>
          </thead>
          <tbody>
            {items.map((business) => (
              <tr key={business.id}>
                <th scope="row">
                  <BusinessLink business={business} filters={filters} className="business-table-link">{business.name}</BusinessLink>
                </th>
                <td><BusinessStatus published={business.published} /></td>
                <td className="numeric">{count.format(business.professionals)}</td>
                <td className="numeric">{count.format(business.services)}</td>
                <td className="business-pending">{business.plan ?? 'Sin fuente'}</td>
                <td><time dateTime={business.createdAt} title={longDate.format(new Date(business.createdAt))}>{shortDate.format(new Date(business.createdAt))}</time></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    )
  }

  return (
    <ul className="business-list">
      {items.map((business) => (
        <li key={business.id}>
          <BusinessLink business={business} filters={filters} className="business-row">
            <span className="business-avatar" aria-hidden="true">{initials(business.name)}</span>
            <span className="business-row-main">
              <span className="business-row-name">{business.name}</span>
              <span className="business-slug">{business.slug}</span>
            </span>
            <span className="business-meta">
              {plural(business.professionals, 'profesional', 'profesionales')} · {plural(business.services, 'servicio', 'servicios')}
            </span>
            <BusinessStatus published={business.published} />
            <time className="business-time" dateTime={business.createdAt} title={longDate.format(new Date(business.createdAt))}>
              {timeAgo(business.createdAt)}
            </time>
          </BusinessLink>
        </li>
      ))}
    </ul>
  )
}
