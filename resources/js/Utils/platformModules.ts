export const platformModules = {
  negocios: {
    title: 'Negocios',
    description: 'Establecimientos registrados y su proceso de incorporación.',
    sections: [
      { title: 'Listado de establecimientos', message: 'Los registros, las fichas y sus suscripciones requieren fuentes verificadas.' },
      { title: 'Incorporación', message: 'Las altas del mes, los estados y los pendientes de configuración requieren un registro de incorporación.' },
    ],
  },
  usuarios: {
    title: 'Usuarios',
    description: 'Cuentas, clientes y profesionales registrados en Kora.',
    sections: [
      { title: 'Listado de cuentas', message: 'El listado y los filtros por tipo de usuario estarán disponibles al verificar las cuentas y su clasificación.' },
      { title: 'Altas y actividad', message: 'Las métricas requieren fechas de alta y una fuente de actividad de cuentas.' },
    ],
  },
  reservas: {
    title: 'Reservas globales',
    description: 'Volumen y evolución de las reservas en toda la plataforma.',
    sections: [
      { title: 'Actividad de reservas', message: 'La serie histórica y los filtros por período, negocio y estado requieren un registro de reservas verificable.' },
    ],
  },
  suscripciones: {
    title: 'Planes y suscripciones',
    description: 'Planes que ofrece Kora y la suscripción de cada negocio.',
    sections: [
      { title: 'Catálogo de planes', message: 'El catálogo, los precios y los límites de cada plan requieren un registro de planes verificable.' },
      { title: 'Suscripciones de negocios', message: 'El plan vigente, las renovaciones y los cambios de plan requieren un registro de suscripciones.' },
    ],
  },
  facturacion: {
    title: 'Facturación',
    description: 'Cobros de Kora a los negocios. No incluye las ventas de cada negocio.',
    sections: [
      { title: 'Facturas emitidas', message: 'El listado de facturas, sus montos y estados requieren las tablas de facturación de la plataforma, que aún no existen.' },
      { title: 'Pagos recibidos', message: 'Los pagos conciliados y los ingresos de Kora se mostrarán cuando exista un registro de cobros a negocios.' },
      { title: 'Cobros fallidos', message: 'Los intentos rechazados y sus reintentos requieren el registro de cobros y la integración con el medio de pago.' },
      { title: 'Morosidad', message: 'Los negocios con pagos vencidos y sus días de atraso se calcularán a partir de las facturas y los pagos.' },
    ],
  },
}

export const systemViews = {
  estado: {
    label: 'Estado', href: '/sistema',
    sections: [],
  },
  incidencias: {
    label: 'Incidencias', href: '/sistema/incidencias',
    sections: [{ title: 'Incidencias abiertas', message: 'El recuento, las prioridades y el detalle requieren un registro de incidencias verificable.' }],
  },
  configuracion: {
    label: 'Configuración global', href: '/sistema/configuracion',
    sections: [{ title: 'Ajustes de la plataforma', message: 'La edición de ajustes requiere configuración persistente y permisos administrativos.' }],
  },
}

export type PlatformModuleId = keyof typeof platformModules | 'sistema'
export type SystemViewId = keyof typeof systemViews
