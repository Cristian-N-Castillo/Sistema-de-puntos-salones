import { Link, router } from '@inertiajs/react'
import { Search } from 'lucide-react'
import { useState } from 'react'
import { normalizeSearch, searchableSections } from '../Utils/dashboardSections'

export default function SectionSearch() {
  const [query, setQuery] = useState('')
  const [open, setOpen] = useState(false)
  const matches = searchableSections.filter(({ label }) => normalizeSearch(label).includes(normalizeSearch(query)))
  const close = () => {
    setOpen(false)
    setQuery('')
  }

  return (
    <form className="section-search" role="search" onSubmit={(event) => {
      event.preventDefault()
      if (matches.length) {
        router.visit(matches[0].href)
        close()
      }
    }} onBlur={(event) => {
      if (!event.currentTarget.contains(event.relatedTarget)) setOpen(false)
    }}>
      <button className="search-submit" type="submit" aria-label="Buscar">
        <Search size={17} aria-hidden="true" />
      </button>
      <input type="search" aria-label="Buscar en Kora" placeholder="Buscar en Kora…"
        value={query} onFocus={() => setOpen(true)} onChange={(event) => {
          setQuery(event.target.value)
          setOpen(true)
        }} onKeyDown={(event) => {
          if (event.key === 'Escape') setOpen(false)
        }} />
      {open && (
        <div className="popover search-results">
          {matches.length === 0 && <p>No se encontraron secciones.</p>}
          {matches.map(({ href, label }) => (
            <Link key={href} href={href} onClick={close}>{label}</Link>
          ))}
        </div>
      )}
    </form>
  )
}
