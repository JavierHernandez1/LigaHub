# LigaHub

Proyecto de Javier Hernández del Pozo para DWES 2026/2027. LigaHub reúne competiciones y partidos de fútbol amateur. Incluye autenticación con Fortify, gestión de competiciones y partidos, consulta del acta y gestión de plantillas por equipo asignado.

## Carpeta de entrega

Abre **`C:\Users\javi\Herd\LigaHub`** en PhpStorm o Herd. Esta es la única raíz activa: contiene `artisan`, `composer.lock`, `package-lock.json` y la migración `2026_11_14_000001_enforce_fixture_integrity.php`. La copia antigua `LigaHub/LigaHub/` se retiró el 30/11/2026 después de comparar sus 82 archivos versionados con la raíz y comprobar que ninguno existía únicamente dentro. La carpeta completa, incluidos sus datos locales, se conserva fuera del repositorio en `C:\Users\javi\Documents\LigaHub-archivo-2026-11-30`.

No introduzcas una segunda aplicación dentro de esta raíz. La regla `/LigaHub/` de .gitignore previene su incorporación accidental, y export-ignore la excluye de archivos futuros. Para una entrega reproducible usa `git archive --format=zip --prefix=LigaHub/ HEAD -o ../LigaHub-Sprint3.zip`: exporta solo la versión confirmada en Git, con una única carpeta raíz. No copies el archivo generado dentro del proyecto.

Incluye los archivos nuevos de la raíz, los dos archivos de bloqueo y la documentación. Usa `.env.example` para preparar la configuración del destinatario. Omite `.env`, la base SQLite personal, `vendor/`, `node_modules/` y los directorios de compilados y caché.

## Instalación local con Herd

Usa PHP 8.3 o 8.4 con `pdo_sqlite` (SQLite 3.35 o posterior para revertir las asignaciones), Composer 2 y Node 24 con npm. La versión bloqueada del proyecto es Laravel 13.46.0 con Fortify 1.41.0, Livewire 4.4.9, Dompdf Laravel 3.1.2 y Vite 8.3.5. El avance de Laravel dentro de la versión 13 corrige avisos de seguridad publicados después del cierre anterior; no cambia Fortify ni Livewire. La base de desarrollo y entrega es SQLite. Boost es una dependencia de desarrollo.

La repetición de la auditoría de cierre también corrigió `league/commonmark`
de 2.10.3 a 2.10.11, sin actualizar otros paquetes. Usa `composer install` con
el `composer.lock` entregado para reproducir estas versiones.

Desde la raíz, en una instalación vacía:

```powershell
composer install
composer check-platform-reqs
npm ci
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite
php artisan migrate --seed
php artisan ligahub:prepare-demo
npm run build
```

Abre [LigaHub en Herd](http://ligahub.test). El sitio de Herd debe apuntar a la raíz anterior. Comprueba la versión de PHP en el terminal con `php -v` y la del sitio en Herd. En el Mac o Linux se puede usar `cp .env.example .env` y `touch database/database.sqlite` en una instalación nueva. Las dependencias se instalan a partir de los archivos de bloqueo.

En una base local que ya existe, conserva `.env` y el fichero SQLite. Ejecuta `php artisan migrate` y después `php artisan ligahub:prepare-demo`: prepara cuentas y vínculos demo sin recrear equipos o partidos y conserva las contraseñas de las cuentas existentes. La corrección del admin solo se aplica si coincide con la cuenta demo original. La preparación está restringida a local/testing. El seeder completo de dominio se ejecuta en una base vacía.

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

Las correcciones docentes del Sprint 3 tienen pruebas HTTP escritas en Pest 4,
en `tests/Feature/SprintThree`. Conviven con las clases PHPUnit anteriores, sin
eliminarlas ni convertirlas. `php artisan test` ejecuta ambos estilos; para
reproducir solo la corrección: `php artisan test tests/Feature/SprintThree`.
Pest 4.7.8 fija PHPUnit en 12.5.33; se mantiene PHP 8.3. El cierre histórico del Sprint 3 conservó Laravel 13.40.0; la preparación del Sprint 6 actualiza a 13.46.0 por seguridad.

- [Cierre docente del Sprint 3: evidencias, pendientes y defensa](docs/cierre-sprint-03.md)
- [Cierre docente del Sprint 4: comandos, consultas y defensa](docs/cierre-sprint-04.md)
- [Correcciones, verificaciones y guion de defensa](docs/sprints-02-03.md)
- [Sprint 4, permisos por recurso, scopes y servicios](docs/sprint-04.md)
- [Sprint 5, cambios, verificación y límites](docs/sprint-05.md)
- [Sprint 6, Livewire, PDFs y guía de defensa](docs/sprint-06.md)
- [Modelo de datos y reglas del acta](docs/modelo-base-datos.md)
- [Diagrama de la versión de entrega](docs/modelo-base-datos.svg)
- [Diagrama en PNG](docs/modelo-base-datos.png)

## Alcance organizativo y autorización

La aplicación implementada tiene un único ámbito organizativo compartido.
Los perfiles `organizer` gestionan las competiciones de ese ámbito; `admin`
también puede retirarlas. `Competition.organizer` es un texto descriptivo, no
una cuenta propietaria. No existe aislamiento entre organizaciones independientes.
Antes de ofrecerlo habría que definir y aplicar propiedad/asignación con sus
pruebas; este cierre no inventa esa relación ni cambia las reglas actuales.

Los seis roles actuales son propios (campo `users.role` y método `hasRole`),
no Spatie Permission. En la defensa usa el mismo
`/fixtures/{fixture}/squads`: el árbitro asignado obtiene 200 y fan obtiene 403,
también escribiendo la URL directamente. La llamada de servidor está en
`FixtureController::squads`, mediante `Gate::authorize('viewSquads', $fixture)`.

## Sprint 4: comandos y consultas complejas

Se mantienen las cinco policies `CompetitionPolicy`, `FixturePolicy`, `TeamPolicy`,
`PlayerPolicy` y `PlayerTeamPolicy`. El árbitro solo registra resultados de sus
partidos; el entrenador solo gestiona plantillas de equipos asignados; el jugador
consulta su propia ficha. Admin y organizer comparten el ámbito de competiciones
documentado arriba. No hay tres policies pendientes ni permisos globales de entrenador.

Los cuatro comandos de negocio nuevos se añaden a prepare-demo y recover-mail:

| Firma | Finalidad y ejemplo |
| --- | --- |
| `ligahub:review-matchday {season} {matchday}` | Revisa que la jornada solo tenga finalizados con ambos marcadores o cancelados. `php artisan ligahub:review-matchday 1 1`. Solo lectura: no existe entidad de cierre de jornada. |
| `ligahub:discipline-summary {season}` | Tarjetas de actas de partidos finalizados, incluidos jugadores históricos y tarjetas sin identificar. `php artisan ligahub:discipline-summary 1`. No crea sanciones. |
| `ligahub:activity-summary {season}` | Equipos participantes, afiliaciones, partidos por estado y árbitros distintos. `php artisan ligahub:activity-summary 1`. Solo lectura. |
| `ligahub:complete-season {season}` | Cambia a completed una temporada activa vencida, con partidos y sin pendientes o marcadores incompletos. `php artisan ligahub:complete-season ID_TEMPORAL`. Conserva histórico y no modifica nada al repetirla. **Prueba este comando solo en una base desechable.** |

season y matchday son enteros positivos; la jornada admite hasta 65535. Los IDs
de ejemplo dependen de la instalación. Una temporada identifica también su
competición. Los cuatro rechazan temporadas o competiciones retiradas. No tienen
opciones propias; aceptan las opciones estándar `--help` y `--no-interaction`.
Salida 0 significa éxito y 1 rechazo de validación o negocio. La sintaxis incompleta
se rechaza por Artisan antes del handle. Consulta `php artisan list ligahub` y
`php artisan help ligahub:review-matchday`.

Desde **Competiciones > temporada > Operaciones**, admin y organizer pueden lanzar
**Generar resumen** y **Revisar jornada**. Usan POST con CSRF bajo
`/competitions/{competition}/seasons/{season}/operations/activity` y
`/competitions/{competition}/seasons/{season}/operations/review-matchday`.
`SeasonOperationRequest` autoriza y valida antes de `Artisan::call` en
`SeasonOperationController`. El binding exige que la temporada sea de la competición
de la URL. Un fallo devuelve 422 sin anunciar éxito ni exponer excepciones internas.
No hay un ejecutor de comandos arbitrarios ni finalización de temporada desde la web.

Los cuatro scopes complejos acreditados son:

| Consulta | Complejidad y uso real |
| --- | --- |
| `Competition::activeOn` | whereHas de temporadas, estado y dos límites de fecha inclusivos. Filtro de competiciones; no duplica padres con dos temporadas vigentes. |
| `PlayerTeam::forFixture` | Cruza participantes, temporada y vigencia de alta/baja. Consulta de plantillas y validación del acta. Ahora rechaza un equipo ajeno al partido desde el propio scope. |
| `Team::withSeasonActivity` | Participación por tres relaciones OR agrupadas y cinco withCount aislados por temporada. Resumen de actividad; incluye local, visitante y afiliaciones sin multiplicarlas. |
| `Player::withSeasonDiscipline` | Afiliación histórica por temporada y dos withCount sobre eventos cuyo partido pertenece a esa temporada y está finalizado. Informe disciplinario. |

Los demás scopes útiles se conservan; no se consideran complejos solo por existir.
Las pruebas nuevas están en `tests/Feature/SprintFour`, con Pest y SQLite en memoria:

```powershell
php artisan test tests/Feature/SprintFour
php artisan test tests/Feature/SprintThree
php artisan test --filter=SprintFourAuthorizationTest
php artisan test
```

El cierre del Sprint 3 sigue vigente. El Sprint 4 incorpora cuatro operaciones de
negocio y dos invocaciones web, no todos los objetivos finales: aún se deben revisar
los siete comandos y tres invocaciones definitivos, API, CRUDs restantes, PDFs,
estadísticas y transferencias completas. El registro de LigaHub en el Excel del
inventario docente sigue **pendiente de comprobación manual por el alumno**.
No se amplía aquí el Sprint 5 ya existente ni se afirma completo el proyecto.
La verificación del cierre del 30/11/2026 pasa con 178 pruebas, 1.061 aserciones
y 94,2 % de cobertura de líneas; build y reconstrucción temporal también pasan.

## Sprint 6: Livewire e informes, primera fase

En Herd abre `/manage/competitions`, `/manage/teams`, `/manage/players` o `/reports`.
Competiciones y Equipos mantienen sus rutas antiguas y añaden el enlace
**Gestión en directo**; Jugadores aparece para admin y **Informes** para las
cuentas autenticadas. No se sustituye el calendario existente.

| Componente | Uso y acceso |
| --- | --- |
| FixtureCalendar | Calendario existente, filtros URL, asignación de árbitro y polling visible de 30 segundos. |
| CompetitionManager | CRUD completo, búsqueda, tipo y temporada activa. Admin/organizer crean y editan; solo admin retira. Los demás consultan. |
| TeamManager | CRUD completo administrativo solo admin. Organizer consulta; coach solo consulta sus equipos y conserva la gestión de afiliaciones por sus rutas anteriores. |
| PlayerManager | CRUD completo de fichas solo admin. Mantiene cuentas y afiliaciones por temporada, sin convertir Player en User. El jugador conserva su ficha propia anterior. |
| ReportCenter | Filtros dependientes, validación, vista previa paginada de calendario y descarga privada. |

Los tres CRUD usan paginación, carga, errores, confirmación de retirada y
SoftDeletes. Cada escritura vuelve a autorizar el recurso, incluso si se
manipulan IDs o se revocan permisos. Las reglas se comparten con FormRequest.
CompetitionManagement concentra la escritura de competiciones de HTTP y Livewire.
Los slugs y documentos únicos siguen reservados aunque el registro esté retirado.

| PDF | Ruta de descarga y permiso |
| --- | --- |
| Calendario | GET `/reports/calendar?competition=ID&season=ID`. Todos los roles autenticados; mismos datos consultables del calendario. Admite team, matchday, from, until y status. |
| Plantilla | GET `/reports/squad?competition=ID&season=ID&team=ID`. Admin/organizer o coach del equipo. No concede acceso nuevo a árbitros, fans o jugadores. |
| General de temporada | GET `/reports/season?competition=ID&season=ID`. Admin/organizer mediante CompetitionPolicy. Resumen, actividad, resultados, goles oficiales y disciplina en varias secciones. |

Los parámetros de filtros son enteros o fechas AAAA-MM-DD validados. Se comprueba
que temporada y equipo pertenecen al ámbito solicitado. Los informes privados no
se almacenan en public. Dompdf tiene recursos remotos, PHP y JavaScript desactivados,
vistas fijas y un chroot local. Máximo 500 filas por colección exportada; el informe
general incluye hasta 20 jugadores con tarjetas y los totales completos. No calcula
clasificación por puntos ni sanciones automáticas. Descargas sin eventos ni correos.

```powershell
php artisan test tests/Feature/SprintSix
php artisan test
$env:XDEBUG_MODE = 'coverage'
php artisan test --coverage --min=85
npm run build
```

Consulta la guía del Sprint 6 para la demostración segura en una base desechable,
pruebas por bloque, límites y resultados finales. Esta fase llega a cinco clases
Livewire, tres CRUD y tres PDFs, uno complejo. Los objetivos globales de siete
componentes, cinco CRUD y cinco PDFs siguen pendientes. No se avanza al Sprint 7.
Verificación del cierre anterior, 10/12/2026: **254 pruebas, 1.364 aserciones y 95,2 % de
cobertura**. Se comprobaron los tres CRUD en una base temporal, seis roles,
descargas y PDFs renderizados, pantallas móviles/escritorio y acceso en Herd.

### Requisitos oficiales actualizados: 14/12/2026

El mínimo oficial de esta fase es cuatro clases Livewire acumuladas, tres nuevas,
dos CRUD y dos PDFs, uno complejo. Se mantienen los cinco componentes, tres CRUD
y tres PDFs que ya funcionaban; no se han vuelto a implementar ni eliminado extras.

El selector **ES / EN** está en la navegación (en móvil, abre el menú). Español es
el valor predeterminado. `POST /locale` valida el idioma, guarda la selección en
sesión y regresa a la misma página, conservando filtros. Livewire 4 conserva el
idioma durante sus peticiones; los informes se generan en el idioma de la sesión.
No se traducen nombres de equipos, personas, competiciones ni datos introducidos.

La primera versión bilingüe incluye los tres gestores, el centro de informes,
los tres PDFs, el calendario y los formularios deportivos y de autenticación
vinculados. La portada editorial, el dashboard, administración, salidas CLI y
correos quedan fuera de esta primera traducción completa. No se afirma que toda
la aplicación sea bilingüe. Los nombres de archivo PDF se conservan por compatibilidad.

Los catálogos están en `lang/es.json`, `lang/en.json` y
`lang/{es,en}/{validation,auth,passwords,pagination}.php`. Las claves JSON son
textos, una de las estructuras estándar de Laravel. Las opciones de datos no se
traducen; solo las enumeraciones marcadas con `translateOptions`.

La auditoría global de formularios de más de dos campos está en
[docs/sprint-06.md](docs/sprint-06.md): inventario, reglas, autorización, pruebas y
correcciones. Se corrigieron errores al renderizar filtros inválidos y avisos de
éxito obsoletos. No se cambiaron reglas deportivas, roles, eventos ni contraseñas.
La auditoría de dependencias requirió únicamente Pint 1.32.1 a 1.32.2, sin cambiar
Laravel, Fortify, Livewire ni Dompdf.

```powershell
php artisan test tests/Feature/SprintSix/TranslationsTest.php
php artisan test tests/Feature/SprintSix/FormValidationAuditTest.php
$env:XDEBUG_MODE = 'coverage'
php vendor/bin/pest --coverage --min=85
```

Cierre oficial del 14/12/2026: **288 pruebas aprobadas, 2.841 aserciones y 95,3 %
de cobertura**, sin exclusiones nuevas. Build, Pint y auditoría Composer pasan.
Se verificaron los tres CRUD en inglés en una base desechable, los seis PDFs
es/en, diez páginas renderizadas, escritorio/tablet/móvil y navegación bilingüe
en Herd. El informe del sprint contiene la auditoría y las 17 demostraciones.

## Colas y automatización del Sprint 5

Herd sirve la web, pero no ejecuta el worker ni el scheduler. Desde la raíz, usa
dos terminales aparte:

```powershell
php artisan queue:work database --queue=mail --tries=3 --timeout=30 --sleep=1
```

```powershell
php artisan schedule:work
```

Conserva `QUEUE_CONNECTION=database` y `MAIL_MAILER=log`. Los correos de bienvenida,
alta de partido, cambios/reasignaciones, resultado y plantilla se generan al
realizar las acciones correspondientes. El calendario Livewire refresca los datos
cada 30 segundos mientras está visible; no genera goles ni simula partidos.

Para procesar lo pendiente y salir:

```powershell
php artisan queue:work database --queue=mail --stop-when-empty --tries=3
php artisan schedule:list
php artisan queue:failed
php artisan ligahub:recover-mail
php artisan queue:retry UUID_DEL_FALLO
```

`ligahub:recover-mail --retry-failed` revisa también entregas con intentos agotados.
Usa una vía de reintento cada vez. El registro de entregas evita los duplicados
ordinarios aunque se reencole una entrega ya enviada.

Los mensajes se pueden leer en `storage/logs/laravel.log`. En PowerShell:
`Get-Content storage/logs/laravel.log -Tail 100 -Wait`. En macOS/Linux:
`tail -f storage/logs/laravel.log`. No se entregan a una bandeja real con mailer log.
Los fallos de cola se registran en failed_jobs y el estado de cada entrega en
mail_deliveries. No compartas los logs: pueden contener datos personales.

Para SMTP real, configura en tu `.env` (nunca en Git) `MAIL_MAILER=smtp`,
`MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`,
`MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME` según tu proveedor; comprueba también
`APP_URL=http://ligahub.test` en local. Después ejecuta `php artisan config:clear`
y `php artisan queue:restart`. SMTP y entregabilidad externa no están verificados.

En producción programa `php artisan schedule:run` cada minuto y mantén el worker
con un gestor de procesos. Las cuentas demo no se preparan en producción.
