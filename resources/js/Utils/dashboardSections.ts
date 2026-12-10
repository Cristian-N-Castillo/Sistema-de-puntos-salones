import { Activity, Building2, CalendarDays, CreditCard, LayoutDashboard, ReceiptText, UserRoundCog, UsersRound } from 'lucide-react'

export const sections = [
  { id: 'resumen', href: '/', label: 'Resumen', icon: LayoutDashboard },
  { id: 'negocios', href: '/negocios', label: 'Negocios', icon: Building2 },
  { id: 'usuarios', href: '/usuarios', label: 'Usuarios', icon: UsersRound },
  { id: 'reservas', href: '/reservas', label: 'Reservas globales', icon: CalendarDays },
  { id: 'suscripciones', href: '/suscripciones', label: 'Planes y suscripciones', icon: CreditCard },
  { id: 'facturacion', href: '/facturacion', label: 'Facturación', icon: ReceiptText },
  { id: 'sistema', href: '/sistema', label: 'Sistema', icon: Activity },
] as const

/** Destinos del buscador: las secciones del menú lateral y Mi cuenta, que vive en el menú de perfil. */
export const searchableSections = [
  ...sections,
  { id: 'cuenta', href: '/cuenta', label: 'Mi cuenta y seguridad', icon: UserRoundCog },
] as const

export function normalizeSearch(value: string) {
  return value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('es-CL').trim()
}
