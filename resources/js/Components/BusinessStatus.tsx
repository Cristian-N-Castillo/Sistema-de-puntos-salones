/** Estado de publicación real de la tabla negocios. No equivale a «activo» en Kora. */
export default function BusinessStatus({ published }: { published: boolean }) {
  return (
    <span className={`status-badge ${published ? 'status-published' : 'status-draft'}`}>
      <span className="status-dot" aria-hidden="true" />{published ? 'Publicado' : 'Borrador'}
    </span>
  )
}
