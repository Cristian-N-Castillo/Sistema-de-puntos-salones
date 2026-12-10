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
    description: 'Oferta comercial y facturación propia de Kora.',
    sections: [
      { title: 'Catálogo de planes', message: 'El catálogo y los estados de suscripción están pendientes de una fuente verificable.' },
      { title: 'Ingresos de Kora', message: 'El cálculo requiere registros de facturación de la plataforma.' },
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
