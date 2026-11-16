# LigaHub

Proyecto de Javier Hernández del Pozo para DWES 2026/2027. LigaHub reúne competiciones y partidos de fútbol amateur. Incluye autenticación con Fortify, gestión de competiciones y partidos, consulta del acta y gestión de plantillas por equipo asignado.

## Carpeta de entrega

Abre **`C:\Users\javi\Herd\LigaHub`** en PhpStorm o Herd. En esa raíz están `artisan`, `composer.lock`, `package-lock.json` y la migración `2026_11_14_000001_enforce_fixture_integrity.php`. La subcarpeta `LigaHub/` conserva una versión anterior del Sprint 02. Al preparar la entrega, comprime los archivos de la raíz actual y omite esa subcarpeta. La regla `export-ignore` también la excluye de los futuros archivos generados con `git archive`. Esos archivos de Git solo incluyen cambios que ya estén en el commit exportado.

Incluye los archivos nuevos de la raíz, los dos archivos de bloqueo y la documentación. Usa `.env.example` para preparar la configuración del destinatario. Omite `.env`, la base SQLite personal, `vendor/`, `node_modules/` y los directorios de compilados y caché.

## Instalación local con Herd

Usa PHP 8.3 o 8.4 con `pdo_sqlite` (SQLite 3.35 o posterior para revertir las asignaciones), Composer 2 y Node 24 con npm. La versión bloqueada del proyecto es Laravel 13.35.0 con Fortify 1.41.0 y Vite 8.3.5. La base de desarrollo y entrega es SQLite.

Desde la raíz, en una instalación vacía:

```powershell
composer install
composer check-platform-reqs
npm ci
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite
php artisan migrate --seed
npm run build
```

Abre [LigaHub en Herd](http://ligahub.test). El sitio de Herd debe apuntar a la raíz anterior. Comprueba la versión de PHP en el terminal con `php -v` y la del sitio en Herd. En el Mac o Linux se puede usar `cp .env.example .env` y `touch database/database.sqlite` en una instalación nueva. Las dependencias se instalan a partir de los archivos de bloqueo.

En una base local que ya existe, conserva `.env` y el fichero SQLite. Ejecuta `php artisan migrate` y, para preparar solo las cuentas de demostración, `php artisan db:seed --class=DemoUserSeeder`. La migración identifica el primer partido incompatible y se detiene si encuentra datos que requieren corrección. Si la cuenta antigua de administrador coincide con los datos de la cuenta demo original, el seeder corrige su rol conservando la contraseña. El seeder completo de dominio se ejecuta en una base vacía.

## Cuentas de demostración

Las cuentas nuevas usan la contraseña `password` en entornos `local` y `testing`. El seeder crea una competición, una categoría, una temporada, cuatro sedes, cuatro equipos, veinticuatro afiliaciones, cuatro partidos y cuatro eventos.

| Cuenta | Uso |
| --- | --- |
| `admin@ligahub.test` | Administra competiciones, partidos, plantillas y asignaciones de responsables y cuentas de jugador. |
| `organizer@ligahub.test` | Crea y edita competiciones. Crea, edita y retira partidos. |
| `coach@ligahub.test` | Gestiona afiliaciones de Atlético Centro en la siembra nueva. |
| `referee@ligahub.test` | Consulta las plantillas y registra el resultado de su partido asignado. |
| `fan@ligahub.test` | Consulta competiciones y partidos. El registro público asigna este rol. |
| `player@ligahub.test` | Consulta su ficha y sus afiliaciones desde **Mi ficha**. |

La entrada pública está en `/`. El panel `/dashboard` enlaza a `/competitions` y `/fixtures`, que requieren sesión. `/fixtures/{fixture}/squads` aplica el permiso de consulta de plantillas. Fortify registra `/login`, `/register`, `/forgot-password`, `/reset-password/{token}` y `POST /logout`. El correo de recuperación se registra localmente con `MAIL_MAILER=log`.

En una base existente, las nuevas asignaciones quedan vacías. El admin puede asignar al responsable desde Equipos, enlazar una cuenta en la ficha de jugador y asignar un árbitro desde el formulario de partido. La siembra completa de una instalación vacía ya incluye las tres relaciones de ejemplo.

## Pruebas y defensa

```powershell
php artisan route:list -v
php artisan test
$env:XDEBUG_MODE = 'coverage'
php artisan test --coverage --min=85
```

PHPUnit fuerza una base SQLite en memoria y usa notificaciones simuladas en recuperación. La guía de defensa documenta los comandos de reconstrucción que se ejecutan sobre un archivo temporal separado.

- [Correcciones, verificaciones y guion de defensa](docs/sprints-02-03.md)
- [Sprint 4, permisos por recurso, scopes y servicios](docs/sprint-04.md)
- [Modelo de datos y reglas del acta](docs/modelo-base-datos.md)
- [Diagrama de la versión de entrega](docs/modelo-base-datos.svg)
- [Diagrama en PNG](docs/modelo-base-datos.png)
