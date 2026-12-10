import { Activity, Building2, CalendarDays, CreditCard, LayoutDashboard, UsersRound } from 'lucide-react'

export const sections = [
  { id: 'resumen', href: '/', label: 'Resumen', icon: LayoutDashboard },
  { id: 'negocios', href: '/negocios', label: 'Negocios', icon: Building2 },
  { id: 'usuarios', href: '/usuarios', label: 'Usuarios', icon: UsersRound },
  { id: 'reservas', href: '/reservas', label: 'Reservas globales', icon: CalendarDays },
  { id: 'suscripciones', href: '/suscripciones', label: 'Planes y suscripciones', icon: CreditCard },
  { id: 'sistema', href: '/sistema', label: 'Sistema', icon: Activity },
] as const

export function normalizeSearch(value: string) {
  return value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('es-CL').trim()
}
