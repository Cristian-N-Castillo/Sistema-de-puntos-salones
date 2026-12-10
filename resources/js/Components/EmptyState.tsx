import type { LucideIcon } from 'lucide-react'

export default function EmptyState({ icon: Icon, title, message }: {
  icon: LucideIcon
  title: string
  message: string
}) {
  return (
    <div className="empty-state">
      <span className="empty-icon"><Icon size={21} aria-hidden="true" /></span>
      <strong>{title}</strong>
      <p>{message}</p>
    </div>
  )
}
