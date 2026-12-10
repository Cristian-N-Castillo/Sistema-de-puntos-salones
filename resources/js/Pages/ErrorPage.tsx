import { Head, Link } from '@inertiajs/react'

const messages: Record<number, { title: string; description: string }> = {
  403: { title: 'Acceso denegado', description: 'No tienes permiso para ver esta página.' },
  404: { title: 'Página no encontrada', description: 'La dirección no corresponde a ninguna sección de Kora.' },
  419: { title: 'La sesión expiró', description: 'Recarga la página e inténtalo de nuevo.' },
  429: { title: 'Demasiadas solicitudes', description: 'Espera un momento antes de volver a intentarlo.' },
  500: { title: 'Error del servidor', description: 'Ocurrió un problema inesperado. Inténtalo más tarde.' },
  503: { title: 'Servicio no disponible', description: 'Kora está en mantenimiento. Vuelve en unos minutos.' },
}

export default function ErrorPage({ status }: { status: number }) {
  const { title, description } = messages[status] ?? messages[500]

  return (
    <main className="error-page">
      <Head title={title} />
      <p className="error-status">Error {status}</p>
      <h1>{title}</h1>
      <p>{description}</p>
      {status === 403
        ? <Link href="/logout" method="post" as="button" className="error-action">Cerrar sesión</Link>
        : <Link href="/">Volver al resumen</Link>}
    </main>
  )
}
