export type DashboardProps = {
  user: { name: string; email: string } | null
  notifications: { id: string; message: string }[]
}

/** null indica que no existe una fuente verificable; 0 es un cero confirmado. */
export type PlatformMetrics = {
  businesses: number
  activeBusinesses: number | null
  users: number
  revenue: number | null
  recentBusinesses: { id: number; name: string; published: boolean; createdAt: string }[]
}
