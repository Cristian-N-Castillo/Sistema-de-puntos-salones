import '../css/app.css'
import { createInertiaApp } from '@inertiajs/react'
import { createRoot } from 'react-dom/client'
import type { ReactNode } from 'react'
import AdminLayout from './Layouts/AdminLayout'
import Dashboard from './Pages/Dashboard'
import ErrorPage from './Pages/ErrorPage'
import PlatformModule from './Pages/PlatformModule'

const adminPages = { Dashboard, PlatformModule }

void createInertiaApp({
  title: (title) => `${title} · Kora`,
  resolve: (name) => {
    // Las páginas de error se muestran sin el layout porque no reciben los datos compartidos.
    if (name === 'ErrorPage') return ErrorPage
    if (name in adminPages) {
      const page = adminPages[name as keyof typeof adminPages]
      return Object.assign(page, { layout: (content: ReactNode) => <AdminLayout>{content}</AdminLayout> })
    }
    throw new Error(`Página desconocida: ${name}`)
  },
  setup: ({ el, App, props }) => createRoot(el).render(<App {...props} />),
})
