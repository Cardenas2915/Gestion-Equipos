# Gestión de Equipos

Aplicación full-stack para gestionar **proyectos y tareas de un equipo**: tablero Kanban con arrastrar y soltar, flujo de estados validado, comentarios, historial de actividad, dashboard con gráficos y exportación a CSV/Excel.

| Capa | Tecnología |
|---|---|
| Backend | Laravel 13 · PHP 8.4 · autenticación JWT (`php-open-source-saver/jwt-auth`) |
| Base de datos | SQL Server (Express) |
| Frontend | Vue 3 (`<script setup lang="ts">`) · TypeScript · Pinia · Vue Router · Tailwind CSS v4 · Vite |
| Librerías extra | Chart.js + vue-chartjs (gráficos) · write-excel-file (Excel) · lucide-vue-next (íconos) · axios |

```
Gestion-Equipos/
├── backend/    API REST en Laravel
└── frontend/   SPA en Vue 3 + TypeScript
```

---

## Contenido

1. [Requisitos](#1-requisitos)
2. [Instalación](#2-instalación)
3. [Ejecución](#3-ejecución)
4. [Usuarios de prueba](#4-usuarios-de-prueba)
5. [Funcionalidades](#5-funcionalidades)
6. [API](#6-api)
7. [Decisiones de diseño](#7-decisiones-de-diseño)
8. [Estructura del código](#8-estructura-del-código)
9. [Pendientes y mejoras futuras](#9-pendientes-y-mejoras-futuras)

---

## 1. Requisitos

| Herramienta | Versión usada |
|---|---|
| PHP | 8.4 (mínimo 8.3) con las extensiones **`pdo_sqlsrv`** y **`sqlsrv`** |
| Composer | 2.x |
| SQL Server | 2019 o superior (Express sirve) + **ODBC Driver 17 o 18 for SQL Server** |
| Node.js | 22.18+ o 24.12+ |
| pnpm | 10+ (`npm install -g pnpm`) |

> **Extensiones de SQL Server para PHP:** se descargan de [Microsoft Drivers for PHP for SQL Server](https://learn.microsoft.com/sql/connect/php/download-drivers-php-sql-server). Copia las DLL que correspondan a tu versión de PHP (por ejemplo `php_pdo_sqlsrv_84_ts_x64.dll`) en la carpeta `ext` y actívalas en `php.ini`:
> ```ini
> extension=pdo_sqlsrv_84_ts_x64
> extension=sqlsrv_84_ts_x64
> ```
> Verifícalo con `php -m | findstr sqlsrv`.

---

## 2. Instalación

### 2.1 Base de datos (SQL Server)

1. En **SQL Server Configuration Manager**, habilita **TCP/IP** para tu instancia y define el puerto **1433** (IPAll → TCP Port). Reinicia el servicio.
2. Habilita la autenticación mixta (**SQL Server and Windows Authentication mode**).
3. Crea la base de datos y un usuario, por ejemplo desde SSMS:

```sql
CREATE DATABASE gestion_equipos;
GO
CREATE LOGIN gestion_user WITH PASSWORD = 'TuClaveSegura123!';
GO
USE gestion_equipos;
CREATE USER gestion_user FOR LOGIN gestion_user;
ALTER ROLE db_owner ADD MEMBER gestion_user;
GO
```

### 2.2 Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env          # en PowerShell: Copy-Item .env.example .env
```

Edita `.env` y completa al menos `DB_PASSWORD`, con los datos del paso anterior. Luego:

```bash
php artisan key:generate      # clave de la aplicación
php artisan jwt:secret        # clave para firmar los tokens JWT
php artisan migrate --seed    # crea las tablas y carga datos de prueba
```

Variables importantes del `.env`:

| Variable | Valor por defecto | Para qué sirve |
|---|---|---|
| `DB_CONNECTION` | `sqlsrv` | Motor de base de datos |
| `DB_TRUST_SERVER_CERTIFICATE` | `true` | Acepta el certificado autofirmado de SQL Server en local |
| `APP_TIMEZONE` | `America/Bogota` | Define qué día es "hoy" para fechas límite y tareas vencidas |
| `FRONTEND_URL` | `http://localhost:5173` | Origen permitido por CORS |
| `QUEUE_CONNECTION` | `database` | Cola donde corre el listener de cambio de estado |
| `MAIL_MAILER` | `log` | Las notificaciones por correo se escriben en `storage/logs/laravel.log` |
| `JWT_TTL` | `60` | Minutos de vida del token |

### 2.3 Frontend (Vue)

```bash
cd frontend
pnpm install
cp .env.example .env          # en PowerShell: Copy-Item .env.example .env
```

`frontend/.env` solo contiene la URL de la API:

```
VITE_API_URL=http://127.0.0.1:8000/api
```

---

## 3. Ejecución

Se necesitan **3 terminales**:

| # | Carpeta | Comando | Para qué |
|---|---|---|---|
| 1 | `backend` | `php artisan serve` | API en http://127.0.0.1:8000 |
| 2 | `backend` | `php artisan queue:work` | Procesa el historial de actividad y las notificaciones |
| 3 | `frontend` | `pnpm dev` | App en http://localhost:5173 |

> Sin `queue:work` la app funciona, pero el **historial de actividad** de las tareas no se registra hasta que la cola se procesa.

Otros comandos útiles:

```bash
# frontend
pnpm type-check     # verificación de tipos con vue-tsc
pnpm build          # build de producción (type-check + vite build)
pnpm lint           # oxlint + eslint

# backend
php artisan route:list --path=api       # lista de endpoints
php artisan migrate:fresh --seed        # reinicia la base con datos de prueba (BORRA TODO)
```

---

## 4. Usuarios de prueba

Los crea el seeder. La contraseña de todos es **`password`**.

| Correo | Rol | Qué puede hacer |
|---|---|---|
| `admin@correo.com` | Administrador | Todo: proyectos, crear/asignar/eliminar tareas, ver todas las tareas |
| `eduar@correo.com` | Miembro | Ver, editar, comentar y cambiar el estado **solo de sus tareas** |
| `cliente@correo.com` | Miembro | Igual que el anterior |

El seeder también crea **2 proyectos**, **10 tareas** asignadas al azar y de 0 a 3 comentarios por tarea.

---

## 5. Funcionalidades

### Obligatorias

| Requisito | Dónde está |
|---|---|
| Login con validación del lado del cliente | `views/LoginView.vue` |
| Dashboard con contadores por estado y tareas próximas a vencer | `views/DashboardView.vue` + `GET /api/dashboard` |
| Listado de proyectos con búsqueda y filtro por estado | `views/ProjectsView.vue` |
| Detalle de proyecto con tablero Kanban **(con drag & drop)** | `views/ProjectDetailView.vue` + `components/tasks/KanbanBoard.vue` |
| Modal de tarea: formulario, comentarios y log de actividad | `components/tasks/TaskModal.vue` (+ `TaskForm`, `TaskComments`, `TaskActivity`) |
| `<script setup lang="ts">` en todos los componentes | Todo `frontend/src` |
| Store global | Pinia: `stores/auth.ts`, `stores/toast.ts`, `stores/theme.ts` |
| Interfaces estrictas (User, Project, Task, Comment…) | `types/index.ts` |
| Componentes reutilizables (Input, Select, Button, tabla…) | `components/ui/` |
| Tailwind y diseño responsive | Todo el frontend (sidebar móvil, tablas y Kanban con scroll horizontal) |
| Estados de carga y error con feedback visual | Skeletons, spinners, alertas con "Reintentar" y toasts |
| Roles y permisos (admin / member) | Middleware `role`, `TaskPolicy` y guardas del router |
| Flujo de estados con transiciones válidas | `Enums/TaskStatus::allowedTransitions()` + `ChangeTaskStatusRequest` |
| Evento y listener en cola al cambiar de estado | `TaskStatusChanged` → `RecordTaskStatusChange` (activity log + notificación) |

### Bonus implementados

| Bonus | Detalle |
|---|---|
| ✅ Dashboard con gráficos (Chart.js) | Dona por estado y barras de pendientes por prioridad |
| ✅ Exportación CSV / Excel | En la vista Tareas, respeta los filtros y exporta todas las páginas |
| ✅ Búsqueda con debounce | Proyectos y Tareas (400 ms, una sola petición al dejar de escribir) |
| ✅ Modo oscuro | Preferencia guardada, respeta el tema del sistema y no parpadea al cargar |

---

## 6. API

Todas las rutas usan el prefijo `/api` y responden JSON. Las protegidas requieren el header `Authorization: Bearer <token>`.

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| POST | `/auth/login` | Público (máx. 5 intentos/min) | Devuelve token JWT y usuario |
| POST | `/auth/refresh` | Token (aunque esté vencido) | Renueva el token |
| GET | `/auth/me` | Autenticado | Usuario actual |
| POST | `/auth/logout` | Autenticado | Invalida el token |
| GET | `/dashboard` | Autenticado | Totales, por estado, por prioridad, vencidas y próximas a vencer |
| GET · POST | `/projects` | Admin | Listar (`search`, `status`, `per_page`) / crear |
| GET · PUT · DELETE | `/projects/{id}` | Admin | Ver / editar / eliminar (borra sus tareas en cascada) |
| GET | `/users` | Admin | Usuarios para asignar tareas |
| GET | `/tasks` | Autenticado | Listar (`search`, `status`, `priority`, `project_id`, `assigned_to`, `per_page`). El member solo recibe las suyas |
| POST | `/tasks` | Admin | Crear (siempre nace en *pendiente*) |
| GET · PUT | `/tasks/{id}` | Admin o asignado | Ver / editar (el member no puede reasignar ni mover de proyecto) |
| DELETE | `/tasks/{id}` | Admin | Eliminar (soft delete) |
| PATCH | `/tasks/{id}/status` | Admin o asignado | Cambiar estado validando la transición |
| GET · POST | `/tasks/{id}/comments` | Admin o asignado | Listar / agregar comentarios |
| GET | `/tasks/{id}/activity` | Admin o asignado | Historial de cambios de estado |

**Flujo de estados permitido:**

```
pendiente ──► en_progreso ◄──► en_revision ──► completada
    ▲              │                                │
    └──────────────┘                                │
                   ▲────────────────────────────────┘ (reabrir)
```

| Desde | Puede pasar a |
|---|---|
| Pendiente | En progreso |
| En progreso | Pendiente, En revisión |
| En revisión | En progreso, Completada |
| Completada | En progreso |

**Errores:** 401 (sin token o vencido), 403 (sin permiso), 404 (no existe), 422 (validación, con mensajes en español por campo) y 429 (demasiados intentos).

---

## 7. Decisiones de diseño

### Backend

- **Autorización en capas.** El middleware `role:admin` protege rutas completas (proyectos, usuarios). `TaskPolicy` decide sobre cada tarea, con `before()` dando acceso total al admin. El scope `Task::visibleTo($user)` filtra los listados: así un member **nunca** recibe tareas ajenas, ni en el listado, ni en el dashboard, ni en la exportación.
- **Form Requests para toda la validación.** Los controladores quedan delgados. Por ejemplo, `UpdateTaskRequest` usa `prohibitedIf` para que un member no pueda reasignar una tarea, y `ChangeTaskStatusRequest` valida la transición en `after()` con un mensaje que explica qué estados se permiten.
- **El flujo de estados vive en el Enum.** `TaskStatus::allowedTransitions()` es la única fuente de verdad, y el frontend tiene un espejo solo para dar feedback inmediato.
- **Evento + listener en cola.** Cambiar de estado dispara `TaskStatusChanged`. El listener `RecordTaskStatusChange` (`ShouldQueue`, 3 reintentos) escribe el `activity_log` y notifica al asignado y al dueño del proyecto, sin hacer esperar al usuario. La hora del cambio viaja en el evento, así el log guarda la hora real aunque la cola se procese después.
- **API Resources.** Formato estable de las respuestas, con valores y etiquetas en español (`status` + `status_label`), relaciones solo si se cargaron (`whenLoaded`) y sin exponer campos sensibles.
- **Consultas eficientes.** Eager loading (`with`, `withCount`) contra N+1. El dashboard resuelve los conteos con `GROUP BY` en una sola consulta por métrica.
- **Búsqueda segura.** El `orWhere` de la búsqueda va agrupado dentro de un `where(fn …)`. Sin esos paréntesis, el `OR` rompería el filtro de visibilidad y un member podría ver tareas ajenas.
- **Detalles de SQL Server.** `pdo_sqlsrv` devuelve las columnas enteras como texto, así que las FK tienen cast `integer` (si no, la comparación estricta de las policies fallaba). Además, SQL Server rechaza un `ORDER BY` con la misma columna repetida.
- **Zona horaria configurable** (`APP_TIMEZONE`). Con UTC, desde las 7 p. m. en Colombia el servidor ya estaba "en el día siguiente" y rechazaba la fecha de hoy como fecha límite.
- **Soft delete en tareas.** Una tarea eliminada se puede recuperar y su historial no se pierde.
- **Errores en JSON y en español.** Los 401/403/404 se renderizan en `bootstrap/app.php` con mensajes claros, y el login tiene *rate limiting* (5 intentos por minuto) contra fuerza bruta.

### Frontend

- **Capa de servicios.** Los componentes nunca escriben URLs. Llaman a `services/*.ts` (por ejemplo `listTasks`, `changeTaskStatus`), todo tipado con las interfaces de `types/index.ts`, que reflejan exactamente los API Resources.
- **Un solo cliente HTTP** (`services/api.ts`). Interceptores que agregan el token y que, ante un 401, cierran la sesión y redirigen al login. `services/errors.ts` traduce cualquier error (sin conexión, 422, 429…) a un mensaje para el usuario.
- **Componentes base genéricos.** `BaseTable<T>` con slots por columna y `BaseSelect<T>` tipado al valor exacto (`SelectOption<TaskStatus>`), además de `BaseModal` (Teleport, Escape, bloqueo de scroll), `BasePagination`, `BaseInput`, `BaseTextarea`, `BaseBadge` y `UserAvatar`.
- **Componentes de una sola responsabilidad.** `KanbanBoard` solo emite eventos y la vista decide cómo guardar. `TaskModal` se reutiliza en el tablero y en la vista de tareas.
- **Actualización optimista en el Kanban.** La tarjeta se mueve al instante y, si el servidor rechaza el cambio, vuelve a su columna con el motivo. Mientras se arrastra, las columnas permitidas se marcan en verde y las no permitidas se apagan.
- **Drag & drop nativo de HTML5**, sin librerías, con la alternativa "Mover a…" para celular y teclado.
- **Protección contra respuestas desordenadas** (`lastRequestId`) en las búsquedas: una respuesta vieja nunca pisa una más nueva.
- **Validación en el cliente igual a la del servidor**, para dar feedback inmediato. Los errores 422 del backend igual se muestran por campo.
- **Rendimiento.** Las rutas se cargan bajo demanda (`() => import(...)`). Chart.js registra solo los módulos usados. La librería de Excel se carga con `import()` dinámico **solo al exportar**.
- **Exportación desde el navegador** usando la misma API del listado, así hereda los permisos y filtros. El CSV usa `;` y BOM UTF-8 para que Excel en español muestre columnas y tildes bien. Elegí `write-excel-file` en lugar de `exceljs` porque esta última trae dependencias obsoletas.
- **Modo oscuro sin parpadeo.** Un script en el `<head>` aplica el tema antes de que cargue Vue. Los gráficos reciben sus colores desde un composable, porque el `<canvas>` no recibe las clases `dark:`.
- **Accesibilidad básica.** `aria-label` en botones de solo ícono, `role="dialog"` en modales, `aria-live` en los avisos y `aria-invalid` en campos con error.

---

## 8. Estructura del código

```
backend/app/
├── Enums/            TaskStatus (flujo de estados), TaskPriority, ProjectStatus, UserRole
├── Events/           TaskStatusChanged
├── Listeners/        RecordTaskStatusChange (en cola)
├── Http/
│   ├── Controllers/Api/   Auth, Project, Task, Comment, ActivityLog, User, Dashboard
│   ├── Middleware/        EnsureUserHasRole (alias "role")
│   ├── Requests/          Validación por acción (Store/Update/Index/ChangeStatus…)
│   └── Resources/         Formato JSON de cada entidad
├── Models/           User, Project, Task (SoftDeletes, scope visibleTo), Comment, ActivityLog
├── Notifications/    TaskStatusChangedNotification
└── Policies/         TaskPolicy

frontend/src/
├── components/
│   ├── ui/           Base* (Button, Input, Select, Textarea, Table, Modal, Pagination, Badge, Alert), Toast, ThemeToggle, UserAvatar
│   ├── layout/       AppSidebar, AppTopbar
│   ├── dashboard/    StatCard, StatusChart, PriorityChart
│   ├── projects/     ProjectFormModal
│   └── tasks/        KanbanBoard, TaskCard, TaskModal, TaskForm, TaskComments, TaskActivity
├── composables/      useDebouncedRef, useChartTheme
├── layouts/          AppLayout (sidebar + contenido)
├── router/           Rutas con guardas: requiresAuth, guestOnly, adminOnly
├── services/         api (axios), errors, projects, tasks, comments, users
├── stores/           auth, toast, theme (Pinia)
├── types/            Interfaces y tipos compartidos
├── utils/            dates, taskStyles, exportTasks
└── views/            Login, Dashboard, Projects, ProjectDetail, Tasks
```



