# DataHub

![Tests](https://github.com/Skgrendel/nodnika/actions/workflows/tests.yml/badge.svg)
![Lint](https://github.com/Skgrendel/nodnika/actions/workflows/lint.yml/badge.svg)

Sistema interno de unificación de leads y gestión de perfiles para el área
comercial. Centraliza las inscripciones que hoy llegan por formularios
sueltos de webinars, cursos, membresías y afiliados, deduplica esa
información contra un perfil único por persona (por empresa), y registra
qué productos ha comprado cada perfil y cuándo — con historial de
auditoría completo de cada cambio de estado.

> Proyecto interno / privado. No es software de código abierto.

## Contenido

- [Qué resuelve](#qué-resuelve)
- [Stack](#stack)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Variables de entorno importantes](#variables-de-entorno-importantes)
- [Desarrollo](#desarrollo)
- [Calidad de código y tests](#calidad-de-código-y-tests)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Documentación](#documentación)

## Qué resuelve

- **Multi-empresa desde el día uno**: los perfiles son independientes por
  empresa — la misma persona puede tener un perfil distinto en cada una si
  aplica a ambas.
- **Deduplicación automática**: cada perfil nuevo se busca primero por
  documento de identidad y, como respaldo, por email. Si un envío entra en
  conflicto (documento y email apuntan a perfiles distintos), no se
  resuelve solo — queda en una cola de revisión manual.
- **Ingesta externa por API**: formularios de WordPress u otros sistemas
  externos envían leads vía una API con autenticación por API key propia
  de cada formulario.
- **Webhook de compras**: la plataforma de pagos de la empresa notifica
  compras aprobadas vía un webhook firmado con HMAC-SHA256, que puede
  cambiar automáticamente el estado del cliente (ej. a "Asociado").
- **Catálogos configurables**: fuentes de leads, líneas de negocio,
  productos y estados de perfil se administran desde el panel, nunca
  quedan hardcodeados.
- **Roles y permisos granulares por empresa**: además de los roles base
  (admin/comercial), un admin de empresa puede crear roles personalizados
  con una combinación específica de permisos.
- **Importación masiva desde CSV** y **exportación a Excel/CSV** de
  perfiles, ambas como pantallas permanentes del panel (no scripts de una
  sola vez).

## Stack

- **Backend**: PHP 8.3+, Laravel 13, MySQL
- **Frontend interno**: Livewire 4 + componentes standalone de Filament v5
  (Forms, Tables, Actions, Notifications) — **no** el Panel Builder de
  Filament
- **Autenticación**: Laravel Fortify (2FA vía TOTP, passkeys/WebAuthn)
- **Permisos**: `spatie/laravel-permission` (roles con alcance por
  empresa vía teams)
- **Build de assets**: Vite + Tailwind CSS v4
- **Gráficas**: Chart.js
- **Testing**: Pest

## Requisitos

- PHP >= 8.3 con las extensiones habituales de Laravel
- Composer 2
- MySQL 8+
- Node.js 20+ y npm
- Un worker de colas corriendo (`QUEUE_CONNECTION=database` por defecto —
  ver sección de Desarrollo) para que se procesen los leads entrantes, los
  webhooks de compra y las importaciones CSV

## Instalación

```bash
git clone https://github.com/Skgrendel/nodnika.git
cd nodnika

composer install
cp .env.example .env
php artisan key:generate

# Configurar en .env: DB_* (conexión a MySQL), MAIL_*, APP_URL, etc.

php artisan migrate --seed

npm install
npm run build
```

`php artisan db:seed` crea las 2 empresas de arranque, tipos de
documento, estados de perfil, fuentes de leads y líneas de negocio por
defecto, y usuarios de prueba (ver `database/seeders/UserSeeder.php` para
las credenciales de desarrollo).

## Variables de entorno importantes

| Variable | Para qué |
|---|---|
| `APP_NAME` | Debe ser `DataHub` (se usa en el título de páginas, emails y el manifest de assets) |
| `APP_DEBUG` | **`false` obligatorio en producción** — con `true` se filtran trazas de error con datos internos |
| `DB_*` | Conexión a MySQL |
| `QUEUE_CONNECTION` | `database` — necesario para que se procesen leads, webhooks de compra e importaciones (ver `php artisan queue:work`) |
| `SESSION_SECURE_COOKIE` | Poner `true` explícito en producción (servida por HTTPS) |
| `MAIL_*` | Notificaciones por correo a comerciales (lead nuevo) y admins (conflicto de duplicados, producto sin disparador de estado) |

## Desarrollo

Levanta servidor, worker de colas y Vite en modo watch, todo junto:

```bash
composer run dev
```

O por separado:

```bash
php artisan serve
php artisan queue:listen --tries=1
npm run dev
```

**Nota (Windows):** el servidor embebido de PHP (`php artisan serve`)
tiene un bug conocido con subida de archivos multipart en Windows. Para
probar funcionalidades que suban archivos (importación de perfiles CSV,
formularios con adjuntos), usar un entorno como Laravel Herd en vez del
servidor embebido.

## Calidad de código y tests

```bash
composer test          # config:clear + lint:check + types:check + tests
php artisan test       # solo la suite de Pest
composer lint          # Pint, aplica el formato
composer lint:check    # Pint, solo valida (usado en CI)
composer types:check   # PHPStan / Larastan
```

## Estructura del proyecto

```
app/
  Enums/          Valores cerrados (TriggerType, CompanyPermission, ...)
  Http/
    Controllers/Api/   Ingesta de leads y webhook de compras
    Middleware/        Auth de API/webhook, scoping por empresa
    Requests/          Validación de las 2 APIs externas
  Jobs/            Procesamiento asíncrono (webhook de compras, import CSV)
  Livewire/        Componentes standalone de Filament (Forms/Tables/Actions)
  Models/          Entidades del dominio
  Notifications/   Emails (lead nuevo, conflicto, producto sin disparador)
  Policies/        Autorización por Policy, granular por CompanyPermission
  Services/        Lógica de negocio no negociable (ver más abajo)
docs/              Documentación de arquitectura, API y guías de uso
```

**Invariantes de dominio, no negociables** (`.claude/rules/laravel-domain-invariants.md`):

- Nunca crear un `Profile` con `Model::create()` directo — siempre vía
  `ProfileMatchingService::createOrMatch()`.
- Nunca asignar `profile_status_id` directo — siempre vía
  `ProfileStatusService::change()` (deja auditoría en
  `profile_status_history`).

## Documentación

| Documento | Para quién |
|---|---|
| [docs/01-architecture.md](docs/01-architecture.md) | Arquitectura y decisiones de diseño ya cerradas |
| [docs/02-api-contract.md](docs/02-api-contract.md) | Contrato de la API de ingesta de leads (`POST /api/v1/leads`) |
| [docs/03-roadmap.md](docs/03-roadmap.md) | Historial de fases de construcción |
| [docs/04-frontend-plan.md](docs/04-frontend-plan.md) | Plan del frontend interno (Fase 2) |
| [docs/05-design-system.md](docs/05-design-system.md) | Tokens de color, tipografía y componentes de marca |
| [docs/06-purchases-webhook-contract.md](docs/06-purchases-webhook-contract.md) | Contrato técnico del webhook de compras (referencia interna) |
| [docs/07-guia-integracion-webhook-compras.md](docs/07-guia-integracion-webhook-compras.md) | Guía de integración del webhook de compras, para entregar al equipo externo de la plataforma de pagos |
| [docs/08-guia-de-uso.md](docs/08-guia-de-uso.md) | Manual de uso del panel para comerciales y admins |
| [CLAUDE.md](CLAUDE.md) | Punto de entrada operativo para trabajar con Claude Code en este repo |
