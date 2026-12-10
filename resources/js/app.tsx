import '../css/app.css'
import { createInertiaApp } from '@inertiajs/react'
import { createRoot } from 'react-dom/client'
import type { ReactNode } from 'react'
import AdminLayout from './Layouts/AdminLayout'
import Account from './Pages/Account'
import Businesses from './Pages/Businesses'
import Dashboard from './Pages/Dashboard'
import ErrorPage from './Pages/ErrorPage'
import Login from './Pages/Login'
import PlatformModule from './Pages/PlatformModule'

const adminPages = { Account, Businesses, Dashboard, PlatformModule }

void createInertiaApp({
  title: (title) => `${title} · Kora`,
  resolve: (name) => {
    // Estas páginas se muestran sin el layout de superadministración.
    if (name === 'ErrorPage') return ErrorPage
    if (name === 'Login') return Login
    if (name in adminPages) {
      const page = adminPages[name as keyof typeof adminPages]
      return Object.assign(page, { layout: (content: ReactNode) => <AdminLayout>{content}</AdminLayout> })
    }
    throw new Error(`Página desconocida: ${name}`)
  },
  setup: ({ el, App, props }) => createRoot(el).render(<App {...props} />),
})
