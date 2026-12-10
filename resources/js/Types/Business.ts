/** plan y enabled son null mientras Kora no tenga registros de planes ni de habilitación. */
export type BusinessSummary = {
  id: number
  name: string
  slug: string
  published: boolean
  createdAt: string
  professionals: number
  services: number
  plan: string | null
  enabled: boolean | null
}

export type BusinessDetail = BusinessSummary & {
  description: string | null
  timezone: string
  updatedAt: string
  members: number
  owners: { name: string; email: string }[]
}

export type BusinessFilters = {
  q: string
  estado: 'todos' | 'publicados' | 'borradores'
  orden: 'recientes' | 'nombre'
  vista: 'lista' | 'galeria' | 'compacta'
  pagina: number
}

export type BusinessDirectory = {
  items: BusinessSummary[]
  total: number
  page: number
  pages: number
  counts: { all: number; published: number; draft: number }
}
