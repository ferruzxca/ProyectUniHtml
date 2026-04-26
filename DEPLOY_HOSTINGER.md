# Despliegue en Hosting Compartido

Guía general para publicar UniVNube por SSH y MySQL en un hosting compartido compatible.

## 1. Preparar el dominio o subdominio

En hPanel:

1. Crea o selecciona el dominio/subdominio objetivo.
2. Configura el document root ideal apuntando a la carpeta `public/` del proyecto.
3. Si no puedes apuntar directo a `public/`, usa el fallback incluido:
   - `index.php` en raíz
   - `.htaccess` en raíz
   Esto redirige `assets/` y `storage/` a `public/`.

## 2. Crear la base de datos MySQL

Desde hPanel:

1. Crea la base de datos.
2. Crea usuario MySQL.
3. Anota:
   - host
   - puerto
   - nombre de base
   - usuario
   - contraseña

## 3. Subir el proyecto

Por SSH:

```bash
ssh usuario@tu-servidor
cd ~/domains/tu-dominio/
```

Sube el proyecto por `scp`, `rsync` o SFTP hacia la carpeta del subdominio.

Ejemplo con `rsync`:

```bash
rsync -avz --exclude=".env" /ruta/local/ProyectUniHtml/ usuario@tu-servidor:~/domains/tu-dominio/
```

## 4. Configurar variables de entorno

En el servidor:

```bash
cd ~/domains/tu-dominio/
cp .env.example .env
```

Edita `.env`:

```env
APP_NAME="UniVNube"
APP_ENV=production
APP_DEBUG=false
APP_URL="https://tu-dominio.com"
APP_TIMEZONE="America/Mexico_City"
APP_KEY="genera-una-cadena-larga-y-aleatoria"
SESSION_NAME="univnube_session"
SESSION_SECURE=true
SESSION_LIFETIME=120
UPLOAD_MAX_MB=256
VIDEO_MAX_MB=512
MAIL_ENABLED=false
MAIL_FROM="no-reply@tu-dominio.com"
MAIL_FROM_NAME="UniVNube"
DB_HOST="localhost"
DB_PORT=3306
DB_NAME="TU_DB"
DB_USER="TU_USUARIO_DB"
DB_PASS="TU_PASSWORD_DB"
```

## 5. Importar SQL

Usando SSH:

```bash
mysql -u TU_USUARIO_DB -p TU_DB < database/schema.sql
mysql -u TU_USUARIO_DB -p TU_DB < database/seed.sql
```

Si Hostinger te da host distinto:

```bash
mysql -h TU_HOST_DB -P 3306 -u TU_USUARIO_DB -p TU_DB < database/schema.sql
mysql -h TU_HOST_DB -P 3306 -u TU_USUARIO_DB -p TU_DB < database/seed.sql
```

## 6. Permisos y almacenamiento

La app usa estas zonas:

- `public/storage/uploads/` para portadas, videos, materiales, miniaturas y APK públicos
- `public/storage/certificates/` para PDFs emitidos
- `storage/logs/` para logs privados
- `storage/exports/` para CSV temporales

Asegura permisos de escritura:

```bash
chmod -R 775 public/storage
chmod -R 775 storage
```

## 7. Validación del docroot

### Opción recomendada

Document root del subdominio:

```text
~/domains/tu-dominio/public
```

### Opción fallback

Si el root del subdominio apunta a la raíz del proyecto:

- deja activo `index.php` en raíz
- deja activo `.htaccess` en raíz

Ese fallback permite:

- `/assets/...` -> `public/assets/...`
- `/storage/...` -> `public/storage/...`
- rutas dinámicas -> `index.php`

## 8. Checklist final

Verifica estos puntos:

- abre tu dominio final
- landing visible con estilos y tipografías
- `/catalogo` carga cursos
- login con usuario seed funciona
- dashboard cambia según el rol
- profesor puede crear/editar curso
- profesor puede cargar los 6 videos principales
- examen de 10 preguntas se guarda
- estudiante puede inscribirse y registrar avance
- al aprobar se genera PDF en `public/storage/certificates/`
- admin puede actualizar la APK
- reportes CSV descargan correctamente

## 9. Usuarios seed para validación

Las cuentas seed deben usarse solo para validar la instalación y sus contraseñas deben reemplazarse inmediatamente.

## 10. Recomendaciones de producción

- cambia las contraseñas seed inmediatamente
- genera un `APP_KEY` único
- desactiva `APP_DEBUG`
- usa HTTPS obligatorio
- limita peso de videos si usarás archivos locales
- para videos pesados, prefiere `URL externa segura` dentro del CRUD del profesor
