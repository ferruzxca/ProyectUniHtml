# UniVNube

Plataforma educativa LMS premium inspirada en experiencias de aprendizaje modernas, desarrollada con `PHP 8+`, `MySQL`, `HTML`, `CSS` y `JavaScript`, lista para despliegue en hosting compartido compatible.

## Arquitectura propuesta

La aplicación usa una arquitectura MVC ligera y compatible con hosting compartido:

- `public/` expone el front controller, assets y almacenamiento público.
- `app/Controllers/` contiene flujos HTTP por módulo y rol.
- `app/Models/` centraliza acceso seguro a MySQL vía PDO.
- `app/Services/` encapsula dashboards, reportes, correo y certificados.
- `app/Core/` resuelve bootstrap, router, sesión, CSRF, auth y vistas.
- `database/` contiene esquema relacional y seeds.
- `storage/` guarda logs, exports y archivos no públicos.

## Diagrama lógico de módulos

```text
Landing pública
  ├─ Catálogo de cursos
  ├─ Acceso / Registro / Recuperación
  └─ Descarga APK

Autenticación y seguridad
  ├─ Sesiones seguras
  ├─ CSRF
  ├─ Roles
  └─ Logs de actividad

Área estudiante
  ├─ Dashboard
  ├─ Mis cursos / progreso
  ├─ Reproductor y materiales
  ├─ Examen final
  └─ Certificados PDF

Área profesor
  ├─ Dashboard
  ├─ CRUD de cursos
  ├─ Gestión de 6 videos principales
  ├─ CRUD de videos extra
  ├─ Materiales
  ├─ Examen de 10 preguntas
  └─ Seguimiento de alumnos

Área super administrador
  ├─ Dashboard global
  ├─ Gestión de usuarios
  ├─ Gestión de categorías
  ├─ Gestión de APK
  ├─ Reportes CSV
  └─ Certificados emitidos
```

## Estructura de carpetas

```text
.
├── app
│   ├── Controllers
│   ├── Core
│   ├── Models
│   ├── Services
│   ├── Support
│   └── Views
├── bootstrap
├── config
├── database
│   ├── schema.sql
│   └── seed.sql
├── public
│   ├── assets
│   ├── index.php
│   └── storage
├── routes
├── storage
│   ├── cache
│   ├── certificates
│   ├── exports
│   └── logs
├── .env.example
├── DEPLOY_HOSTINGER.md
├── README.md
└── index.php
```

## Base de datos

Importa en este orden:

1. `database/schema.sql`
2. `database/seed.sql`

Tablas incluidas:

- `roles`
- `users`
- `student_profiles`
- `teacher_profiles`
- `admin_profiles`
- `categories`
- `courses`
- `course_videos`
- `course_materials`
- `enrollments`
- `lesson_progress`
- `exams`
- `exam_questions`
- `exam_options`
- `exam_attempts`
- `certificates`
- `apk_versions`
- `activity_logs`
- `settings`
- `password_resets`

## Acceso de prueba

Los usuarios seed quedan listos para pruebas funcionales, pero las credenciales iniciales deben definirse o reemplazarse durante la instalación.

## Estrategia de autenticación

- Contraseñas con `password_hash` y `password_verify`
- Sesiones seguras con cookie `httponly`, `samesite=Lax` y opción `secure`
- Middleware por rol: `student`, `teacher`, `admin`
- CSRF token en todas las operaciones POST
- Recuperación de contraseña con token temporal en base de datos
- Logs de actividad para login, exámenes, cursos y administración

## Sistema visual base

La UI usa una identidad premium en tonos:

- rosa eléctrico `#f72585`
- morado profundo `#8b5cf6`
- negro espacial `#050816`
- acentos luminosos `#38bdf8`

La tipografía usa `Outfit` y `Space Grotesk` para un look tecnológico y serio.

## Funcionalidades implementadas

- landing pública premium
- catálogo con búsqueda y filtro por categoría
- registro, login y recuperación de contraseña
- dashboards por rol
- edición de perfil por rol
- CRUD de cursos
- gestión de 6 videos principales obligatorios
- CRUD de videos adicionales
- materiales descargables
- inscripciones y progreso
- examen final de 10 preguntas
- intentos por curso
- acreditación automática
- certificados PDF
- área pública y administrativa de APK
- reportes CSV
- semillas de ejemplo para pruebas

## Ejecución local

1. Copia `.env.example` a `.env`.
2. Ajusta credenciales MySQL.
3. Importa `schema.sql` y `seed.sql`.
4. Sirve el proyecto apuntando a `public/` o usa el fallback de raíz con `.htaccess`.

Ejemplo con PHP embebido:

```bash
php -S 127.0.0.1:8080 -t public
```

## Rutas principales

- `/`
- `/catalogo`
- `/login`
- `/registro`
- `/dashboard`
- `/mis-cursos`
- `/mis-certificados`
- `/profesor/cursos`
- `/admin`
- `/admin/usuarios`
- `/admin/categorias`
- `/admin/apk`
- `/admin/reportes`

## Consideraciones de despliegue

- no requiere Node.js, Docker, root ni procesos residentes
- listo para PHP 8 y MySQL administrado
- despliegue por SSH o SFTP
- compatible con dominio o subdominio dedicado apuntando a `public/`

Consulta el despliegue detallado en [DEPLOY_HOSTINGER.md](DEPLOY_HOSTINGER.md).
