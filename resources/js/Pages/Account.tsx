import { Head, useForm } from '@inertiajs/react'
import { AlertCircle, Check, Eye, EyeOff, LoaderCircle, Lock } from 'lucide-react'
import { useRef, useState, type FormEvent, type KeyboardEvent, type RefObject } from 'react'

type Account = {
  name: string
  email: string
  run: string
  role: string
  grantedAt: string | null
}

const MAX_LENGTH = 255

// Las mismas reglas que valida el servidor; aquí solo guían mientras se escribe.
const requirements = [
  { id: 'largo', label: 'Al menos 10 caracteres', test: (value: string) => value.length >= 10 },
  { id: 'mayusculas', label: 'Mayúsculas y minúsculas', test: (value: string) => /\p{Lu}/u.test(value) && /\p{Ll}/u.test(value) },
  { id: 'numero', label: 'Al menos un número', test: (value: string) => /\d/.test(value) },
]

const formatDate = (iso: string) => new Intl.DateTimeFormat('es-CL', { dateStyle: 'long' }).format(new Date(iso))

function PasswordField({ id, label, value, error, autoComplete, inputRef, describedBy, onChange }: {
  id: string
  label: string
  value: string
  error?: string
  autoComplete: 'current-password' | 'new-password'
  inputRef?: RefObject<HTMLInputElement | null>
  describedBy?: string
  onChange: (value: string) => void
}) {
  const [visible, setVisible] = useState(false)
  const [capsLock, setCapsLock] = useState(false)
  const trackCapsLock = (event: KeyboardEvent<HTMLInputElement>) => setCapsLock(event.getModifierState('CapsLock'))
  const describedIds = [error && `${id}-error`, capsLock && `${id}-caps`, describedBy].filter(Boolean).join(' ')

  return (
    <div className="account-field">
      <label htmlFor={id}>{label}</label>
      <div className="account-password">
        <Lock size={16} aria-hidden="true" className="account-input-icon" />
        <input ref={inputRef} id={id} name={id} type={visible ? 'text' : 'password'} value={value}
          autoComplete={autoComplete} autoCapitalize="none" spellCheck={false} required maxLength={MAX_LENGTH}
          onChange={(event) => onChange(event.target.value)}
          onKeyDown={trackCapsLock} onKeyUp={trackCapsLock} onBlur={() => setCapsLock(false)}
          aria-invalid={error ? true : undefined} aria-describedby={describedIds || undefined} />
        <button type="button" className="account-reveal" onClick={() => setVisible((current) => !current)}
          aria-controls={id} aria-pressed={visible} aria-label={`Mostrar ${label.toLowerCase()}`}
          title={visible ? 'Ocultar' : 'Mostrar'}>
          {visible ? <EyeOff size={17} aria-hidden="true" /> : <Eye size={17} aria-hidden="true" />}
        </button>
      </div>
      {capsLock && <p id={`${id}-caps`} className="account-hint" role="status">Bloq Mayús está activado.</p>}
      {error && <p id={`${id}-error`} className="account-error"><AlertCircle size={15} aria-hidden="true" />{error}</p>}
    </div>
  )
}

function SubmitButton({ processing, label, busyLabel, tone = 'primary' }: {
  processing: boolean
  label: string
  busyLabel: string
  tone?: 'primary' | 'secondary'
}) {
  return (
    <button type="submit" className={`account-button account-button-${tone}`} disabled={processing} aria-busy={processing}>
      {processing ? <><LoaderCircle size={17} aria-hidden="true" className="account-spinner" />{busyLabel}</> : label}
    </button>
  )
}

function PasswordForm({ email }: { email: string }) {
  const form = useForm({ contrasena_actual: '', contrasena: '', contrasena_confirmation: '' })
  const [clientErrors, setClientErrors] = useState<Partial<Record<keyof typeof form.data, string>>>({})
  const currentInput = useRef<HTMLInputElement>(null)
  const newInput = useRef<HTMLInputElement>(null)
  const confirmInput = useRef<HTMLInputElement>(null)
  const inputs = { contrasena_actual: currentInput, contrasena: newInput, contrasena_confirmation: confirmInput }

  const errorFor = (field: keyof typeof form.data) => form.errors[field] ?? clientErrors[field]
  const update = (field: keyof typeof form.data, value: string) => {
    form.setData(field, value)
    form.clearErrors(field)
    setClientErrors((current) => ({ ...current, [field]: undefined }))
  }

  const submit = (event: FormEvent) => {
    event.preventDefault()
    const { contrasena_actual: current, contrasena: next, contrasena_confirmation: confirmation } = form.data
    const errors: typeof clientErrors = {}
    if (!current) errors.contrasena_actual = 'Ingresa tu contraseña actual.'
    if (!next) errors.contrasena = 'Ingresa la nueva contraseña.'
    else if (!requirements.every(({ test }) => test(next))) errors.contrasena = 'La nueva contraseña no cumple los requisitos.'
    else if (next === current) errors.contrasena = 'La nueva contraseña debe ser distinta de la actual.'
    if (next && confirmation !== next) errors.contrasena_confirmation = 'Las contraseñas nuevas no coinciden.'
    setClientErrors(errors)

    const firstInvalid = (Object.keys(inputs) as (keyof typeof inputs)[]).find((field) => errors[field])
    if (firstInvalid) return inputs[firstInvalid].current?.focus()

    form.put('/cuenta/contrasena', {
      preserveScroll: true,
      onSuccess: () => form.reset(),
      onError: (serverErrors) => {
        const field = (Object.keys(inputs) as (keyof typeof inputs)[]).find((name) => serverErrors[name])
        if (field) inputs[field].current?.focus()
      },
    })
  }

  return (
    <form className="account-form" onSubmit={submit} noValidate>
      {/* Campo oculto para que los gestores de contraseñas asocien la nueva clave a esta cuenta. */}
      <input type="text" name="username" autoComplete="username" value={email} readOnly hidden />
      <PasswordField id="contrasena_actual" label="Contraseña actual" autoComplete="current-password"
        inputRef={currentInput} value={form.data.contrasena_actual} error={errorFor('contrasena_actual')}
        onChange={(value) => update('contrasena_actual', value)} />
      <PasswordField id="contrasena" label="Nueva contraseña" autoComplete="new-password"
        inputRef={newInput} value={form.data.contrasena} error={errorFor('contrasena')} describedBy="contrasena-requisitos"
        onChange={(value) => update('contrasena', value)} />
      <ul id="contrasena-requisitos" className="account-requirements" aria-label="Requisitos de la contraseña">
        {requirements.map(({ id, label, test }) => {
          const met = test(form.data.contrasena)
          return (
            <li key={id} data-met={met}>
              {met ? <Check size={14} aria-hidden="true" /> : <span className="account-dot" aria-hidden="true" />}
              {label}<span className="visually-hidden">{met ? ': cumplido' : ': pendiente'}</span>
            </li>
          )
        })}
      </ul>
      <PasswordField id="contrasena_confirmation" label="Repite la nueva contraseña" autoComplete="new-password"
        inputRef={confirmInput} value={form.data.contrasena_confirmation} error={errorFor('contrasena_confirmation')}
        onChange={(value) => update('contrasena_confirmation', value)} />
      <p className="account-note">Al cambiarla se cerrarán las sesiones abiertas en otros equipos.</p>
      <SubmitButton processing={form.processing} label="Actualizar contraseña" busyLabel="Actualizando…" />
    </form>
  )
}

function OtherSessionsForm() {
  const form = useForm({ contrasena_confirmar: '' })
  const input = useRef<HTMLInputElement>(null)
  const [clientError, setClientError] = useState<string>()

  const submit = (event: FormEvent) => {
    event.preventDefault()
    if (!form.data.contrasena_confirmar) {
      setClientError('Ingresa tu contraseña para confirmar.')
      return input.current?.focus()
    }
    form.delete('/cuenta/otras-sesiones', {
      preserveScroll: true,
      onSuccess: () => form.reset(),
      onError: () => input.current?.focus(),
    })
  }

  return (
    <form className="account-form" onSubmit={submit} noValidate>
      <PasswordField id="contrasena_confirmar" label="Confirma con tu contraseña" autoComplete="current-password"
        inputRef={input} value={form.data.contrasena_confirmar} error={form.errors.contrasena_confirmar ?? clientError}
        onChange={(value) => {
          form.setData('contrasena_confirmar', value)
          form.clearErrors('contrasena_confirmar')
          setClientError(undefined)
        }} />
      <SubmitButton processing={form.processing} label="Cerrar las demás sesiones" busyLabel="Cerrando…" tone="secondary" />
    </form>
  )
}

export default function AccountPage({ account, status }: { account: Account; status?: string | null }) {
  return (
    <>
      <Head title="Mi cuenta y seguridad" />
      <header className="overview-header">
        <h1>Mi cuenta y seguridad</h1>
        <p>Tus datos de acceso y las sesiones de tu cuenta de superadministración.</p>
      </header>

      {status && <p className="account-status" role="status">{status}</p>}

      <div className="account-sections">
        <section className="account-section" aria-labelledby="perfil-titulo">
          <div className="account-section-intro">
            <h2 id="perfil-titulo">Perfil</h2>
            <p>Estos datos se administran desde el servidor de Kora.</p>
          </div>
          <dl className="account-profile">
            <div><dt>Nombre</dt><dd>{account.name}</dd></div>
            <div><dt>Correo</dt><dd>{account.email}</dd></div>
            <div><dt>RUN</dt><dd>{account.run}</dd></div>
            <div><dt>Rol</dt><dd>{account.role}</dd></div>
            <div><dt>Acceso otorgado</dt><dd>{account.grantedAt ? formatDate(account.grantedAt) : 'Sin registro'}</dd></div>
          </dl>
        </section>

        <section className="account-section" aria-labelledby="contrasena-titulo">
          <div className="account-section-intro">
            <h2 id="contrasena-titulo">Contraseña</h2>
            <p>Usa una contraseña única que no ocupes en otros servicios.</p>
          </div>
          <PasswordForm email={account.email} />
        </section>

        <section className="account-section" aria-labelledby="sesiones-titulo">
          <div className="account-section-intro">
            <h2 id="sesiones-titulo">Sesiones</h2>
            <p>Las sesiones se guardan en archivos del servidor, por lo que no es posible listar cada equipo. Puedes cerrar todas las demás y mantener solo esta.</p>
          </div>
          <OtherSessionsForm />
        </section>

        <section className="account-section" aria-labelledby="dos-pasos-titulo">
          <div className="account-section-intro">
            <h2 id="dos-pasos-titulo">Verificación en dos pasos <span className="account-soon">Próximamente</span></h2>
            <p>Pedirá un código de una aplicación de autenticación además de tu contraseña.</p>
          </div>
          <p className="account-pending">Aún no está disponible.</p>
        </section>
      </div>
    </>
  )
}
