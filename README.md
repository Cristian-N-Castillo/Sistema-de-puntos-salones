# Kora

Panel administrativo para una plataforma SaaS de reservas y fidelización. La aplicación se ejecuta desde esta carpeta. `index.html` conserva el prototipo de puntos.

## Entorno local

| Herramienta | Versión |
| --- | --- |
| PHP de Laragon | 8.4.12 |
| Composer | 2.10.2 |
| Laravel | 13.45.0 |
| Adaptador Inertia para Laravel | 2.0.28 |
| Inertia.js para React | 2.3.29 |
| React y React DOM | 19.3.1 |
| TypeScript | 5.9.3 |
| Vite | 7.3.8 |
| Node.js local | 24.23.0 LTS |
| npm | 11.11.1 |
| PostgreSQL | 18.4 |
| PHPUnit | 12.5.45 |

Laravel 13 requiere PHP 8.3 o posterior. Kora usa PHP 8.4 de Laragon y carga los controladores de PostgreSQL desde `.kora/php`. VS Code aplica los ajustes al abrir una terminal integrada nueva. Si usas otra terminal de PowerShell y la política local permite scripts, ejecuta `. .\scripts\entorno.ps1` en la raíz.

En una instalación nueva, copia `.env.example` a `.env`, instala dependencias con `composer install` y `npm.cmd ci`, y genera la clave local una sola vez con `php artisan key:generate`.

Abre dos terminales integradas y ejecuta un comando en cada una.

- `php artisan serve --host=127.0.0.1 --port=8000`
- `npm.cmd run dev`

Abre [Kora en el navegador](http://127.0.0.1:8000).

## Base de datos existente

Completa `DB_USERNAME` y `DB_PASSWORD` en tu `.env` local para acceder a `bdsalon`. El comando `php artisan kora:esquema` lee los metadatos en una transacción de solo lectura. Las sesiones y la caché locales se almacenan en archivos.

La ruta principal muestra una vista preliminar de superadministración con indicadores globales pendientes. Antes de servir datos consolidados, el backend deberá autenticar al usuario y verificar un permiso de plataforma. La búsqueda actual recorre las secciones visibles del panel. Para una futura vista de negocio, cada consulta deberá validar la membresía y los permisos sobre el establecimiento correspondiente.

## Indicadores de plataforma

El Resumen muestra negocios registrados, usuarios registrados y los negocios más recientes, leídos de `bdsalon` en una transacción de solo lectura (`PostgreSqlPlatformMetrics`). Solo se consultan y se envían cuando el usuario supera el permiso `view-platform`. Como `bdsalon` todavía no registra superadministradores, ese permiso hoy deniega a todos y la vista sigue vacía. Negocios activos (habilitación por parte de Kora) e ingresos de Kora (facturación de la plataforma) quedan sin fuente hasta que existan sus tablas: `null` significa dato desconocido y `0` es un cero confirmado.

## Validación

- `composer test` comprueba la vista preliminar, los seis destinos y las pestañas de Sistema, que los parámetros de URL no habilitan datos administrativos, la página 404, las cabeceras de seguridad y los mensajes de `kora:esquema`.
- `npm.cmd run build` comprueba TypeScript y genera los recursos de producción.
- `php artisan kora:esquema` comprueba el acceso de lectura y consulta relaciones, columnas, restricciones, índices, funciones, disparadores y políticas. Si falla, indica la causa (credenciales, base inexistente, permisos o conexión) sin mostrar datos de conexión.

## Errores y seguridad

Con `APP_DEBUG=false`, los errores 403, 404, 419, 429, 500 y 503 se muestran con la página `ErrorPage` de Kora y quedan registrados en `storage/logs`. Todas las respuestas incluyen cabeceras de seguridad básicas (`SecurityHeaders`). La política de contenido (CSP) queda pendiente hasta definir el despliegue, porque Vite en desarrollo inyecta scripts en línea.

[Requisitos de Laravel 13](https://laravel.com/php/docs/13.x/deployment) · [Calendario de Node.js](https://nodejs.org/en/about/previous-releases) · [Requisitos de Vite](https://vite.dev/guide/)
