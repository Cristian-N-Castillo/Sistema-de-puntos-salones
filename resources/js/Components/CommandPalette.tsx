import { router } from '@inertiajs/react'
import { Building2, CornerDownLeft, LogOut, Search, type LucideIcon } from 'lucide-react'
import { useEffect, useId, useMemo, useRef, useState } from 'react'
import { normalizeSearch, searchableSections } from '../Utils/dashboardSections'

type Command = { id: string; group: string; label: string; icon: LucideIcon; run: () => void }

const isMac = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform)

/**
 * Paleta de comandos global (Ctrl+K o ⌘K): navegar, buscar negocios y acciones de cuenta.
 * Combobox accesible: el foco queda en el campo y las flechas mueven la opción activa.
 */
export default function CommandPalette() {
  const dialog = useRef<HTMLDialogElement>(null)
  const input = useRef<HTMLInputElement>(null)
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [active, setActive] = useState(0)
  const listId = useId()

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault()
        setOpen((current) => !current)
      }
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [])

  useEffect(() => {
    const element = dialog.current
    if (!element) return
    if (open && !element.open) {
      element.showModal()
      input.current?.focus()
    }
    if (!open && element.open) element.close()
    if (!open) {
      setQuery('')
      setActive(0)
    }
  }, [open])

  const commands = useMemo<Command[]>(() => {
    const term = query.trim()
    const go = (href: string) => () => router.visit(href)
    const list: Command[] = searchableSections.map(({ id, href, label, icon }) => ({ id, group: 'Ir a', label, icon, run: go(href) }))
    const matches = list.filter(({ label }) => normalizeSearch(label).includes(normalizeSearch(term)))

    if (term) {
      matches.push({
        id: 'buscar-negocios', group: 'Negocios', label: `Buscar negocios con «${term}»`, icon: Building2,
        run: go(`/negocios?${new URLSearchParams({ q: term.slice(0, 100) })}`),
      })
    }
    if (!term || normalizeSearch('cerrar sesion salir').includes(normalizeSearch(term))) {
      matches.push({ id: 'salir', group: 'Cuenta', label: 'Cerrar sesión', icon: LogOut, run: () => router.post('/logout') })
    }
    return matches
  }, [query])

  const run = (command?: Command) => {
    if (!command) return
    setOpen(false)
    command.run()
  }

  const optionId = (index: number) => `${listId}-opcion-${index}`
  let lastGroup = ''

  return (
    <>
      <button type="button" className="palette-trigger" onClick={() => setOpen(true)} aria-haspopup="dialog"
        aria-keyshortcuts={isMac ? 'Meta+K' : 'Control+K'}>
        <Search size={17} aria-hidden="true" />
        <span className="palette-trigger-label">Buscar en Kora…</span>
        <kbd>{isMac ? '⌘' : 'Ctrl'} K</kbd>
      </button>

      <dialog ref={dialog} className="command-palette" aria-label="Paleta de comandos"
        onClose={() => setOpen(false)}
        onClick={(event) => {
          if (event.target === event.currentTarget) setOpen(false)
        }}>
        <div className="palette-search">
          <Search size={18} aria-hidden="true" />
          <input ref={input} type="text" role="combobox" aria-expanded="true" aria-controls={listId}
            aria-activedescendant={commands[active] ? optionId(active) : undefined} aria-autocomplete="list"
            aria-label="Buscar secciones o acciones" placeholder="Busca una sección, un negocio o una acción…"
            value={query} maxLength={100} autoComplete="off" spellCheck={false}
            onChange={(event) => {
              setQuery(event.target.value)
              setActive(0)
            }}
            onKeyDown={(event) => {
              if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault()
                const step = event.key === 'ArrowDown' ? 1 : -1
                setActive((current) => (current + step + commands.length) % Math.max(commands.length, 1))
              }
              if (event.key === 'Enter') {
                event.preventDefault()
                run(commands[active])
              }
            }} />
        </div>
        <ul id={listId} role="listbox" className="palette-list" aria-label="Resultados">
          {commands.length === 0 && <li className="palette-empty" role="presentation">Sin resultados.</li>}
          {commands.map((command, index) => {
            const heading = command.group !== lastGroup ? command.group : null
            lastGroup = command.group
            const Icon = command.icon
            return [
              heading && <li key={`g-${heading}`} className="palette-group" role="presentation">{heading}</li>,
              <li key={command.id} id={optionId(index)} role="option" aria-selected={index === active}
                className="palette-option" onMouseMove={() => setActive(index)} onClick={() => run(command)}>
                <Icon size={17} aria-hidden="true" />
                <span>{command.label}</span>
                {index === active && <CornerDownLeft size={15} aria-hidden="true" className="palette-enter" />}
              </li>,
            ]
          })}
        </ul>
        <p className="palette-footer"><kbd>↑</kbd><kbd>↓</kbd> moverse <kbd>Enter</kbd> abrir <kbd>Esc</kbd> cerrar</p>
      </dialog>
    </>
  )
}
