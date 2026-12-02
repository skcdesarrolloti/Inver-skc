# InversKC

Sistema de valuación y gestión patrimonial inmobiliaria. PHP 8.2 + MySQL, sin framework.

El mapa funcional, la arquitectura y los hallazgos de la revisión inicial están en
[`docs/revision_proyecto_2026_12_02.md`](docs/revision_proyecto_2026_12_02.md).
Las instrucciones de trabajo con commit y push están en [`AGENTS.md`](AGENTS.md).

## Estructura

| Carpeta | Contenido |
| --- | --- |
| `index.php` | Front controller. Toda petición entra como `index.php?ruta=<clave>`. |
| `config/routes.php` | Tabla de rutas: `clave => [Controlador, método]`. |
| `config/app.php` | Configuración base (sin secretos). Se mezcla con `config/local.php`. |
| `config/*.json`, `config/*.php` | Catálogos y datos de referencia (POT, SISPAC, presupuestos, etc.). |
| `controllers/`, `models/` | Controladores y modelos (sin namespace). |
| `src/` | Código con namespace `App\` (base de datos, clases base, servicios, Valoración de Propuestas). |
| `views/` | Vistas PHP. `views/layouts/` contiene header, sidebar y footer. |
| `helpers/` | Funciones globales (`ruta_url`, `e`, CSRF, sesión) y `ProyectoCalculator`. |
| `assets/` | CSS y JS públicos. `assets/uploads/` guarda archivos subidos (no se versiona). |
| `uploads/` | Archivos subidos (no se versiona), salvo el catálogo IGAC de tipologías. |
| `bin/` | Scripts de consola (migraciones, semillas, auditorías). |
| `tests/` | Pruebas PHPUnit. |
| `docs/` | Documentos de análisis. |

## Instalación local

```bash
composer install
cp config/local.example.php config/local.php   # y completar credenciales de la BD
php -S localhost:8000                          # o servir la carpeta con Apache/XAMPP
composer test
```

`config/local.php` nunca se sube al repositorio. Si la tabla de usuarios está vacía,
el primer ingreso crea el administrador con el correo y la clave definidos en `auth`.

## Agregar una ruta

1. Crear el método público en el controlador.
2. Registrar la clave en `config/routes.php`.
3. Enlazarla desde las vistas con `ruta_url('mi-clave')`.

## Despliegue automático (Hostinger)

Cada `git push` a `main` ejecuta `.github/workflows/deploy.yml`: valida la sintaxis,
instala dependencias de producción y sincroniza por SSH (rsync) con el servidor.

El despliegue **no toca** `config/local.php`, `assets/uploads/`, `uploads/` (excepto el
catálogo IGAC) ni `storage/logs/`. Tampoco borra archivos del servidor.

### Configuración inicial (una sola vez)

1. **Clave de despliegue.** En tu equipo:
   ```bash
   ssh-keygen -t ed25519 -f inverskc_deploy -N "" -C "github-actions-inverskc"
   ```
   - Contenido de `inverskc_deploy.pub` → hPanel › Avanzado › Acceso SSH › Claves SSH.
   - Contenido de `inverskc_deploy` (privada) → secret `HOSTINGER_SSH_KEY`.
2. **Secrets en GitHub** (Settings › Secrets and variables › Actions):
   `HOSTINGER_SSH_HOST`, `HOSTINGER_SSH_PORT` (65002), `HOSTINGER_SSH_USER`,
   `HOSTINGER_SSH_KEY`, `HOSTINGER_PATH` (carpeta donde vive `index.php`).
3. **Credenciales en el servidor.** Crear `config/local.php` en el servidor (Administrador
   de archivos de hPanel) a partir de `config/local.example.php`. El flujo se detiene si
   no existe, para no dejar el sitio sin conexión a la base de datos.
4. Lanzar el primer despliegue desde Actions › *Desplegar en Hostinger* › *Run workflow*.
