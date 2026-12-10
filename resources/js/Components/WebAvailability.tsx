import { useCallback, useEffect, useRef, useState } from 'react'

const messages = {
  checking: 'Comprobando…',
  available: 'Responde',
  failed: 'No se pudo comprobar',
}

const checkTimeoutMs = 5000
const checkTime = new Intl.DateTimeFormat('es-CL', {
  hour: '2-digit',
  minute: '2-digit',
  second: '2-digit',
  timeZone: 'America/Santiago',
})

export default function WebAvailability() {
  const [status, setStatus] = useState<keyof typeof messages>('checking')
  const [lastChecked, setLastChecked] = useState<Date>()
  const pending = useRef<AbortController | null>(null)

  const check = useCallback(async () => {
    if (pending.current) return

    const controller = new AbortController()
    pending.current = controller
    setStatus('checking')
    const timeout = window.setTimeout(() => controller.abort(), checkTimeoutMs)

    let result: 'available' | 'failed' = 'failed'
    try {
      const response = await fetch('/up', { cache: 'no-store', signal: controller.signal })
      if (response.ok) result = 'available'
    } catch {
      // A connection failure or timeout leaves the check failed.
    } finally {
      window.clearTimeout(timeout)
    }

    if (pending.current === controller) {
      pending.current = null
      setLastChecked(new Date())
      setStatus(result)
    }
  }, [])

  useEffect(() => {
    void check()
    return () => {
      pending.current?.abort()
      pending.current = null
    }
  }, [check])

  return (
    <section className="overview-section" aria-labelledby="availability-heading">
      <h2 id="availability-heading">Disponibilidad</h2>
      <div className="availability-row">
        <h3 id="web-availability-label">Aplicación web</h3>
        <div className="availability-result">
          <strong role="status" aria-labelledby="web-availability-label">{messages[status]}</strong>
          <span className="availability-time">
            Última comprobación:{' '}
            {lastChecked
              ? <time dateTime={lastChecked.toISOString()}>{checkTime.format(lastChecked)}</time>
              : '—'}
          </span>
        </div>
        <button type="button" onClick={check} disabled={status === 'checking'}>
          Volver a comprobar
        </button>
      </div>
    </section>
  )
}
