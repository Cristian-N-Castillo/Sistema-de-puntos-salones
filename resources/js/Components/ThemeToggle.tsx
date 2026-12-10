import { Moon, Sun } from 'lucide-react'
import { useState } from 'react'

type Theme = 'light' | 'dark'
const storageKey = 'kora-theme'

function currentTheme(): Theme {
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light'
}

export default function ThemeToggle() {
  const [theme, setTheme] = useState<Theme>(currentTheme)
  const dark = theme === 'dark'

  const toggle = () => {
    const next: Theme = dark ? 'light' : 'dark'
    if (next === 'dark') document.documentElement.dataset.theme = 'dark'
    else delete document.documentElement.dataset.theme
    try {
      if (next === 'dark') localStorage.setItem(storageKey, 'dark')
      else localStorage.removeItem(storageKey)
    } catch {
      // Sin almacenamiento disponible, el cambio dura solo esta visita.
    }
    setTheme(next)
  }

  return (
    <button type="button" className="icon-button" onClick={toggle} aria-pressed={dark}
      aria-label="Modo oscuro" title={dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'}>
      {dark ? <Sun size={19} aria-hidden="true" /> : <Moon size={19} aria-hidden="true" />}
    </button>
  )
}
