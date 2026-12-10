import type { LucideIcon } from 'lucide-react'
import type { ReactNode } from 'react'

type Props = {
  id: string
  title: string
  subtitle: string
  icon: LucideIcon
  children: ReactNode
}

export default function DashboardCard({ id, title, subtitle, icon: Icon, children }: Props) {
  return (
    <section className="dashboard-card" id={id} aria-labelledby={`${id}-title`}>
      <div className="card-header">
        <div><h2 id={`${id}-title`}>{title}</h2><p>{subtitle}</p></div>
        <span className="card-icon"><Icon size={19} aria-hidden="true" /></span>
      </div>
      {children}
    </section>
  )
}
