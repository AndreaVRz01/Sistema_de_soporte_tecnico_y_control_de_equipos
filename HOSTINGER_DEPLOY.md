# Guía de Despliegue en Hostinger (Plan Premium - Subdominio)

Esta guía te explica cómo subir tu proyecto **Laravel** a Hostinger en un **subdominio** (ej. `soporte.tudominio.com`).

---

## 🚀 Método Recomendado: Configurar la raíz del subdominio a `/public` (El más limpio y seguro)

Hostinger (hPanel) te permite elegir la carpeta raíz de cualquier subdominio al momento de crearlo o editarlo.

### Paso 1: Crear el subdominio en Hostinger
1. Entra a tu **hPanel** de Hostinger.
2. Ve a **Sitios web** > **Subdominios**.
3. Escribe el nombre de tu subdominio (por ejemplo: `soporte`).
4. Marca la casilla **Carpeta personalizada para el subdominio** (Custom folder).
5. Configura la ruta apuntando a la carpeta `public` de tu proyecto:
   - Ejemplo: `public_html/soporte/public`
   *(Si el subdominio ya existe, puedes editar su directorio raíz en la lista de subdominios).*

---

### Paso 2: Preparar los archivos localmente
Antes de subir el proyecto, genera los recursos de frontend compilados en tu máquina:
```bash
npm install
npm run build
```

---

### Paso 3: Subir los archivos al Hosting
Puedes subirlos mediante el **Administrador de Archivos** de Hostinger, **Git** o **FTP**:

1. Ve a la ruta de tu subdominio (por ejemplo `/public_html/soporte/`).
2. Sube **todo el proyecto** aquí (excepto las carpetas `/node_modules`, `/.git`, y `/tests` para ahorrar espacio).
3. Asegúrate de que la estructura quede así:
   ```text
   public_html/soporte/
   ├── app/
   ├── bootstrap/
   ├── config/
   ├── database/
   ├── public/             <-- Aquí apunta tu subdominio
   │   ├── build/
   │   ├── index.php
   │   └── .htaccess
   ├── resources/
   ├── routes/
   ├── storage/
   ├── vendor/             (si lo instalas local o por SSH)
   ├── .env
   ├── .htaccess           (opcional de protección en la raíz)
   └── artisan
   ```

> 💡 **Nota alternativa si Hostinger no te deja cambiar la raíz a `/public`**:
> Se incluyó un archivo `.htaccess` en la raíz del proyecto que redirige automáticamente todo el tráfico entrante a `/public` y bloquea el acceso directo a archivos sensibles (`.env`, `artisan`, etc.).

---

### Paso 4: Configurar la Base de Datos y el `.env`
1. En hPanel, ve a **Bases de datos** > **Gestión de bases de datos MySQL**.
2. Crea una nueva base de datos y usuario (anota el nombre, usuario y contraseña generados).
3. En el Administrador de Archivos de tu proyecto:
   - Renombra o copia `.env.hostinger.example` a `.env`.
   - Edita el `.env` con las credenciales de tu base de datos de Hostinger:
     ```env
     APP_ENV=production
     APP_DEBUG=false
     APP_URL=https://soporte.tudominio.com

     DB_CONNECTION=mysql
     DB_HOST=localhost
     DB_DATABASE=u123456789_tu_bd
     DB_USERNAME=u123456789_tu_usuario
     DB_PASSWORD=tu_contraseña_creada
     ```

---

### Paso 5: Terminal SSH (Plan Premium incluye acceso SSH)
Hostinger Premium incluye acceso por SSH, lo cual facilita ejecutar comandos de Laravel:
1. En hPanel, ve a **Avanzado** > **Acceso SSH** y actívalo.
2. Conéctate desde tu terminal:
   ```bash
   ssh u123456789@ip-o-servidor -p 65002
   ```
3. Navega al directorio del proyecto:
   ```bash
   cd domains/tudominio.com/public_html/soporte
   ```
4. Ejecuta los siguientes comandos esenciales:
   ```bash
   # Generar la clave de la aplicación (si no está configurada)
   php artisan key:generate

   # Si no subiste la carpeta vendor, instálala:
   composer install --no-dev --optimize-autoloader

   # Ejecutar las migraciones y seeders
   php artisan migrate --force
   # php artisan db:seed --force  (si tienes seeders iniciales)

   # Crear el enlace simbólico para imágenes y archivos subidos
   php artisan storage:link

   # Optimizar configuración, rutas y vistas para producción
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

### Paso 6: Permisos de Carpetas
Asegúrate de que las carpetas de caché y logs tengan permisos de escritura:
- `storage/` -> `775` o `755`
- `bootstrap/cache/` -> `775` o `755`

---

### Paso 7: Configurar SSL (HTTPS)
1. En hPanel, ve a **Seguridad** > **SSL**.
2. Asegúrate de instalar el certificado SSL gratuito de Let's Encrypt para tu nuevo subdominio.
3. Activa la opción **Forzar HTTPS**.
