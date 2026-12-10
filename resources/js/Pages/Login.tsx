import { Head, useForm, usePage } from '@inertiajs/react'
import { AlertCircle, ArrowRight, Eye, EyeOff, LoaderCircle, Lock, Sparkles } from 'lucide-react'
import { useRef, useState, type FormEvent, type KeyboardEvent } from 'react'

type Field = 'correo' | 'contrasena'
type FieldErrors = Partial<Record<Field, string>>

const MAX_LENGTH = 255
const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

// Validación en el navegador para responder rápido; el servidor vuelve a validar todo.
function validate(correo: string, contrasena: string): FieldErrors {
  const errors: FieldErrors = {}
  const email = correo.trim()

  if (!email) errors.correo = 'Ingresa tu correo.'
  else if (email.length > MAX_LENGTH || !emailPattern.test(email)) errors.correo = 'Ingresa un correo válido, por ejemplo nombre@empresa.cl.'

  if (!contrasena) errors.contrasena = 'Ingresa tu contraseña.'
  else if (contrasena.length > MAX_LENGTH) errors.contrasena = `La contraseña admite hasta ${MAX_LENGTH} caracteres.`

  return errors
}

export default function Login() {
  const { status } = usePage<{ status?: string | null }>().props
  const form = useForm({ correo: '', contrasena: '', recordar: false })
  const [clientErrors, setClientErrors] = useState<FieldErrors>({})
  const [touched, setTouched] = useState<Partial<Record<Field, boolean>>>({})
  const [showPassword, setShowPassword] = useState(false)
  const [capsLock, setCapsLock] = useState(false)
  const emailInput = useRef<HTMLInputElement>(null)
  const passwordInput = useRef<HTMLInputElement>(null)

  const errorFor = (field: Field) => form.errors[field] ?? (touched[field] ? clientErrors[field] : undefined)
  const emailError = errorFor('correo')
  const passwordError = errorFor('contrasena')

  const revalidate = (correo: string, contrasena: string) => setClientErrors(validate(correo, contrasena))

  const update = (field: Field, value: string) => {
    form.setData(field, value)
    form.clearErrors(field)
    revalidate(field === 'correo' ? value : form.data.correo, field === 'contrasena' ? value : form.data.contrasena)
  }

  const trackCapsLock = (event: KeyboardEvent<HTMLInputElement>) => setCapsLock(event.getModifierState('CapsLock'))

  const submit = (event: FormEvent) => {
    event.preventDefault()
    const errors = validate(form.data.correo, form.data.contrasena)
    setClientErrors(errors)
    setTouched({ correo: true, contrasena: true })

    if (errors.correo) return emailInput.current?.focus()
    if (errors.contrasena) return passwordInput.current?.focus()

    form.transform((data) => ({ ...data, correo: data.correo.trim().toLowerCase() }))
    form.post('/login', {
      preserveScroll: true,
      onError: (serverErrors) => (serverErrors.correo ? emailInput : passwordInput).current?.focus(),
      onFinish: () => form.reset('contrasena'),
    })
  }

  return (
    <div className="auth-page">
      <Head title="Iniciar sesión">
        <meta name="robots" content="noindex, nofollow" />
      </Head>

      <aside className="auth-aside" aria-hidden="true">
        <span className="auth-logo"><span className="brand-mark"><Sparkles size={22} /></span>Kora</span>
        <div className="auth-aside-copy">
          <p className="auth-aside-title">Reservas y fidelización para negocios de belleza y bienestar.</p>
          <p>Supervisa los negocios, las cuentas y la salud de toda la plataforma desde un solo lugar.</p>
        </div>
        <p className="auth-aside-foot">© {new Date().getFullYear()} Kora</p>
      </aside>

      <main className="auth-main">
        <form className="auth-form" onSubmit={submit} noValidate aria-labelledby="auth-title">
          <span className="auth-logo auth-logo-compact"><span className="brand-mark"><Sparkles size={20} aria-hidden="true" /></span>Kora</span>
          <h1 id="auth-title">Inicia sesión</h1>
          <p className="auth-subtitle">Acceso exclusivo para la administración de la plataforma.</p>

          {status && <p className="auth-status" role="status">{status}</p>}

          <div className="auth-field">
            <label htmlFor="correo">Correo</label>
            <input ref={emailInput} id="correo" name="correo" type="email" inputMode="email"
              autoComplete="username" autoCapitalize="none" spellCheck={false} autoFocus required
              maxLength={MAX_LENGTH} placeholder="nombre@empresa.cl"
              value={form.data.correo}
              onChange={(event) => update('correo', event.target.value)}
              onBlur={() => setTouched((value) => ({ ...value, correo: true }))}
              aria-invalid={emailError ? true : undefined}
              aria-describedby={emailError ? 'correo-error' : undefined} />
            {emailError && <p id="correo-error" className="auth-error"><AlertCircle size={15} aria-hidden="true" />{emailError}</p>}
          </div>

          <div className="auth-field">
            <div className="auth-label-row">
              <label htmlFor="contrasena">Contraseña</label>
              {/* La recuperación de contraseña se implementará más adelante; aquí no hay un flujo falso. */}
              <span className="auth-soon" title="Disponible próximamente">¿Olvidaste tu contraseña? <small>Próximamente</small></span>
            </div>
            <div className="auth-password">
              <Lock size={17} aria-hidden="true" className="auth-input-icon" />
              <input ref={passwordInput} id="contrasena" name="contrasena" type={showPassword ? 'text' : 'password'}
                autoComplete="current-password" autoCapitalize="none" spellCheck={false} required
                maxLength={MAX_LENGTH}
                value={form.data.contrasena}
                onChange={(event) => update('contrasena', event.target.value)}
                onKeyDown={trackCapsLock} onKeyUp={trackCapsLock}
                onBlur={() => { setTouched((value) => ({ ...value, contrasena: true })); setCapsLock(false) }}
                aria-invalid={passwordError ? true : undefined}
                aria-describedby={[passwordError && 'contrasena-error', capsLock && 'caps-lock'].filter(Boolean).join(' ') || undefined} />
              <button type="button" className="auth-reveal" onClick={() => setShowPassword((value) => !value)}
                aria-controls="contrasena" aria-pressed={showPassword} aria-label="Mostrar contraseña"
                title={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}>
                {showPassword ? <EyeOff size={18} aria-hidden="true" /> : <Eye size={18} aria-hidden="true" />}
              </button>
            </div>
            {capsLock && <p id="caps-lock" className="auth-hint" role="status">Bloq Mayús está activado.</p>}
            {passwordError && <p id="contrasena-error" className="auth-error"><AlertCircle size={15} aria-hidden="true" />{passwordError}</p>}
          </div>

          <label className="auth-remember">
            <input type="checkbox" name="recordar" checked={form.data.recordar}
              onChange={(event) => form.setData('recordar', event.target.checked)} />
            Mantener la sesión iniciada en este equipo
          </label>

          <button type="submit" className="auth-submit" disabled={form.processing} aria-busy={form.processing}>
            {form.processing
              ? <><LoaderCircle size={18} aria-hidden="true" className="auth-spinner" />Verificando…</>
              : <>Ingresar<ArrowRight size={18} aria-hidden="true" /></>}
          </button>

          <p className="auth-footnote">Por seguridad, el acceso se bloquea temporalmente tras varios intentos fallidos.</p>
        </form>
      </main>
    </div>
  )
}
