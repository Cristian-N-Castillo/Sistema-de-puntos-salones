import { ChartNoAxesCombined } from 'lucide-react'
import EmptyState from './EmptyState'

export default function RevenueChart() {
  return (
    <div className="revenue-chart">
      <div className="chart-grid" aria-hidden="true" />
      <EmptyState icon={ChartNoAxesCombined} title="Ingresos no disponibles"
        message="El gráfico necesita una fuente de ingresos validada para el negocio activo." />
    </div>
  )
}
