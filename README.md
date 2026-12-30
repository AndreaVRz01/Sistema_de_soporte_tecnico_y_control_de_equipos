# Sistema web para la gestión de activos tecnológicos, préstamos y soporte técnico con trazabilidad institucional en la UPTEX.

Aplicación web desarrollada con Laravel 12 para administrar el inventario institucional de equipos, préstamos, mantenimiento, incidencias y sanciones. Incluye un catálogo público, acceso por roles y bitácoras de auditoría.

## Problema que resuelve

Las organizaciones que prestan equipos suelen perder trazabilidad sobre quién recibe cada activo, cuándo debe devolverlo y qué daño o falla ocurrió durante su uso. También resulta difícil coordinar inventario, solicitudes de refacciones y atención técnica.

Este sistema centraliza:

- Registro y consulta de activos, kits, categorías y existencias de refacciones.
- Solicitudes, aprobación, despacho y devolución de préstamos.
- Reportes de daño, tickets de soporte y seguimiento técnico.
- Solicitudes y autorización de refacciones.
- Sanciones y bloqueo automático de cuentas por incumplimientos o advertencias.
- Auditoría de operaciones sensibles y actividad de los usuarios.

## Tecnologías

- Laravel 12 y PHP 8.2+
- PostgreSQL 16 o MySQL
- Blade y Vite
- Tailwind CSS 4
- Docker Compose

## Requisitos

### Instalación con Docker

- Docker Desktop con Docker Compose v2.
- Puertos disponibles: `8000`, `8080` y `5432` (o el puerto de PostgreSQL configurado en `DB_EXPOSE_PORT`).
- Git, únicamente si se va a clonar el repositorio.

### Instalación local

- PHP 8.2 o superior con extensiones `pdo`, `pgsql` o `mysql`, `zip` y `bcmath`.
- Composer 2.
- Node.js 20 y npm.
- PostgreSQL o MySQL.

## Instalación con Docker

1. Copia el archivo de configuración de Docker:

```powershell
Copy-Item .env.docker.example .env.docker
```

2. Si deseas personalizar la configuración, edita `.env.docker`. Como mínimo, cambia las claves, credenciales y datos de correo utilizados fuera de un entorno local.

3. Valida y levanta los servicios:

```powershell
docker compose config --quiet
docker compose up -d --build
docker compose ps
```

4. Accede a la aplicación:

- Aplicación mediante el proxy: <http://localhost:8000>
- Aplicación directa: <http://localhost:8080>
- Base de datos PostgreSQL: `localhost:<DB_EXPOSE_PORT>`; por defecto `localhost:5432`

El contenedor `app` ejecuta las migraciones al iniciar. Los datos de demostración pueden cargarse o actualizarse con:

```powershell
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

Los recursos de Vite se compilan dentro de la imagen. No es necesario ni adecuado ejecutar `npm install` dentro del contenedor `app`.

Para detener los servicios conservando los datos:

```powershell
docker compose down
```

No uses `docker compose down -v` salvo que quieras borrar los volúmenes persistentes de PostgreSQL y almacenamiento.

## Instalación local

1. Instala las dependencias:

```powershell
composer install
npm install
```

2. Crea la configuración local:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

3. Configura la base de datos en `.env`. Ejemplo con PostgreSQL:

```env
APP_NAME="Sistema de soporte técnico y control de equipos"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=siga_db
DB_USERNAME=siga_user
DB_PASSWORD=tu_contraseña
```

4. Crea la base de datos vacía y ejecuta las migraciones y datos demostrativos:

```powershell
php artisan migrate --seed
```

5. Compila los assets y inicia el entorno de desarrollo:

```powershell
npm run build
php artisan serve
```

Para desarrollo continuo con Vite, puedes ejecutar `npm run dev` en una terminal adicional.

## Configuración

Las variables principales están en `.env` o `.env.docker`:

| Variable | Uso |
| --- | --- |
| `APP_NAME`, `APP_URL` | Nombre y URL pública de la aplicación |
| `APP_ENV`, `APP_DEBUG` | Entorno y nivel de depuración |
| `APP_KEY` | Clave criptográfica de Laravel; debe estar configurada |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT` | Motor y ubicación de la base de datos |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Base de datos y credenciales |
| `MAIL_*` | SMTP y remitente para avisos y recuperación de contraseña |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Sesiones, caché y cola |
| `SESSION_SECURE_COOKIE`, `SESSION_HTTP_ONLY`, `SESSION_SAME_SITE` | Seguridad y alcance de la cookie de sesión |
| `TRUSTED_PROXIES` | IP o CIDR, separados por comas, de los proxies inversos confiables |
| `APP_FORCE_HTTPS` | Fuerza URLs HTTPS cuando el despliegue lo requiere |
| `DB_EXPOSE_PORT` | Puerto publicado de PostgreSQL desde Docker |
| `APP_PORT`, `FRONTEND_PORT` | Puertos publicados por Docker Compose |

Para recuperación de contraseña por correo en producción, configura un servidor SMTP válido y `MAIL_FROM_ADDRESS`. En el entorno local puede utilizarse `MAIL_MAILER=log`.

En desarrollo con `http://localhost`, conserva `SESSION_SECURE_COOKIE=false`. En producción con HTTPS, configura `SESSION_SECURE_COOKIE=true`; mantén `SESSION_HTTP_ONLY=true` y `SESSION_SAME_SITE=lax`. Si la aplicación está detrás de un proxy inverso, define `TRUSTED_PROXIES` con sus IP/CIDR reales para interpretar correctamente la IP y el protocolo reenviados. No confíes en proxies que no controles.

## Roles y permisos

| Rol | Responsabilidades principales |
| --- | --- |
| `admin` | Administración completa: usuarios, registros, activos, préstamos, tickets, sanciones y auditoría |
| `supervisor` | Supervisión operativa, reportes de daño, tickets, préstamos, sanciones y bitácora |
| `encargado_activos` | Alta y control de activos, kits, refacciones, inventario y tickets |
| `encargado_prestamos` | Solicitudes de cuentas, aprobación de préstamos y control de entregas y devoluciones |
| `tecnico` | Atención de tickets, actualización de avances, resolución y solicitudes de refacciones |
| `usuario` | Solicitud de préstamos, consulta del catálogo y reporte de daños |

Los usuarios de tipo `alumno` y `docente` pueden quedar sujetos a sanciones. El tipo `administrativo` representa personal de la institución con un rol operativo.

## Cuentas de demostración

Los datos de demostración se crean mediante `DatabaseSeeder`. Todas las cuentas iniciales usan la contraseña:

```text
password123
```

| Correo | Rol | Uso recomendado |
| --- | --- | --- |
| `admin@universidad.edu.mx` | `admin` | Administración general y auditoría |
| `supervisor@universidad.edu.mx` | `supervisor` | Supervisión y autorización operativa |
| `activos@universidad.edu.mx` | `encargado_activos` | Gestión de inventario y mantenimientos |
| `prestamos@universidad.edu.mx` | `encargado_prestamos` | Préstamos y devoluciones |
| `tecnico@universidad.edu.mx` | `tecnico` | Atención de tickets |
| `docente@universidad.edu.mx` | `usuario` | Flujo de préstamo como docente |
| `alumno@universidad.edu.mx` | `usuario` | Flujo de préstamo como alumno |

> Estas cuentas son exclusivamente para desarrollo, pruebas y demostraciones. Deben eliminarse o cambiarse antes de publicar el sistema en producción.

## Uso básico

1. Abre el catálogo público en `/` o `/catalogo`.
2. Registra una cuenta en `/registro` o inicia sesión en `/login`.
3. Dependiendo del rol:
   - Un usuario solicita equipos y reporta daños.
   - El encargado de préstamos revisa, aprueba, despacha y recibe préstamos.
   - El encargado de activos administra activos, kits y refacciones.
   - El técnico registra avances y resuelve tickets.
   - El supervisor y el administrador supervisan operaciones y auditoría.
4. Consulta `/dashboard` después de iniciar sesión para ver el panel disponible para el rol.

## Comandos útiles

```powershell
# Limpiar cachés
php artisan optimize:clear

# Ejecutar migraciones y datos demostrativos
php artisan migrate --seed

# Ejecutar pruebas
php artisan test

# Compilar assets
npm run build

# Compilar assets en modo desarrollo
npm run dev
```

## Despliegue

Para un despliegue en Hostinger y configuración de subdominio, consulta [HOSTINGER_DEPLOY.md](HOSTINGER_DEPLOY.md).
