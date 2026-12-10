import type { BusinessFilters } from '../Types/Business'

export const defaultFilters: BusinessFilters = { q: '', estado: 'todos', orden: 'recientes', vista: 'lista', pagina: 1 }

/** Parámetros de URL sin los valores predeterminados, para enlaces cortos y compartibles. */
export function filterQuery(filters: BusinessFilters, changes: Partial<BusinessFilters> = {}) {
  const next = { ...filters, ...changes }
  return Object.fromEntries(
    (Object.keys(defaultFilters) as (keyof BusinessFilters)[])
      .filter((key) => next[key] !== defaultFilters[key] && next[key] !== '')
      .map((key) => [key, String(next[key])]),
  )
}

export function businessUrl(path: string, filters: BusinessFilters) {
  const query = new URLSearchParams(filterQuery(filters)).toString()
  return query ? `${path}?${query}` : path
}

export function initials(name: string) {
  const words = name.normalize('NFC').split(/\s+/).filter((word) => /\p{L}|\p{N}/u.test(word))
  return (words.length > 1 ? words[0][0] + words[1][0] : (words[0] ?? '?').slice(0, 2)).toLocaleUpperCase('es-CL')
}

const relative = new Intl.RelativeTimeFormat('es-CL', { numeric: 'auto' })
const steps: [Intl.RelativeTimeFormatUnit, number][] = [['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60]]

export function timeAgo(iso: string, now = Date.now()) {
  const seconds = Math.round((new Date(iso).getTime() - now) / 1000)
  const [unit, size] = steps.find(([, size]) => Math.abs(seconds) >= size) ?? ['second', 1]
  return relative.format(Math.round(seconds / size), unit)
}

export const longDate = new Intl.DateTimeFormat('es-CL', { dateStyle: 'long', timeStyle: 'short', timeZone: 'America/Santiago' })
export const shortDate = new Intl.DateTimeFormat('es-CL', { dateStyle: 'medium', timeZone: 'America/Santiago' })
export const count = new Intl.NumberFormat('es-CL')
