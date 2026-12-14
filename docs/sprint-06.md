# Sprint 6: Livewire e informes, primera fase

## Adaptación al enunciado oficial del 14/12/2026

El enunciado actualizado del usuario sustituye la propuesta anterior: tres clases
Livewire nuevas, cuatro acumuladas, dos CRUD, dos PDF (uno complejo), primera
versión es/en y auditoría de todos los formularios de más de dos campos.
Se conservan los cinco componentes, tres CRUD y tres PDFs ya implementados.
El registro del 10/12 que sigue debajo se conserva como histórico.

Inicio de la adaptación: main@1866868, sincronizada con origin/main. Solo output/
estaba sin versionar; se conserva. Suite inicial ejecutada: 254 pruebas,
1.364 aserciones. Cobertura histórica: 95,2 %, pendiente de volver a medir.

| Requisito auditado | Estado inicial | Evidencia | Acción |
| --- | --- | --- | --- |
| Cuatro Livewire acumulados | FUNCIONAL: cinco | app/Livewire y tests/SprintSix | Conservar |
| Tres Livewire nuevos | FUNCIONAL: cuatro | Managers y ReportCenter, commits d0d2243..ad7c59f | No duplicar |
| Dos CRUD completos | FUNCIONAL: tres | Pruebas de ciclo completo de los tres managers | Conservar |
| Componentes de vista | FUNCIONAL | components/forms, usados en formularios reales | Revisar textos |
| Validación | PARCIAL para el nuevo alcance | Requests y servicios existentes | Auditar todos los formularios |
| Autorización | FUNCIONAL | Cinco policies y regresiones | Conservar |
| Estados de carga | FUNCIONAL | wire:loading/disabled en vistas | Traducir |
| Mensajes de error | PARCIAL | Existen, muchos fijos en español | Traducir y revisar avisos obsoletos |
| Dos PDF | FUNCIONAL: tres | Descargas reales y tests de PDF | Conservar y traducir |
| Un PDF complejo | FUNCIONAL | ReportData, SeasonReports, reports/season | Conservar agregados reales |
| Español | PARCIAL | Texto fijo, sin catálogo lang | Extraer textos |
| Inglés | PENDIENTE | No hay catálogo ni selector | Implementar |
| Formularios auditados | PENDIENTE | No hay inventario global >2 campos | Inventariar y comprobar servidor |
| Pruebas Livewire | FUNCIONAL | tests/Feature/SprintSix/Livewire | Añadir idioma |
| Pruebas CRUD | FUNCIONAL | Tres ciclos completos | Conservar |
| Pruebas de autorización | FUNCIONAL | Policies, HTTP y manipulación Livewire | Conservar |
| Pruebas PDF | FUNCIONAL | tests/Feature/SprintSix/Reports | Añadir es/en |
| Pruebas de traducciones | PENDIENTE | No existen | Implementar |

Seguimiento: 34 pruebas nuevas de idioma y auditoría pasan (1.441 aserciones en
la primera ejecución conjunta). La suite completa definitiva pasa con 288 pruebas,
2.841 aserciones y 95,3 % de cobertura; se conservan las 254 pruebas anteriores.
No se avanza al Sprint 7. Pint 1.32.1 presentaba un aviso de escritura fuera del
proyecto; actualización dirigida exclusivamente a 1.32.2, sin cambiar framework,
Fortify ni Livewire. Requisitos de plataforma y auditoría Composer pasan.

### Auditoría de formularios de más de dos campos

Se revisaron las vistas reales, sus rutas y el procesamiento del servidor. No se
cuentan _token, _method ni parámetros arbitrarios inyectados. El token de recuperación
se identifica aparte como dato de seguridad. Las pruebas anteriores se conservan;
las nuevas evitan duplicar los ciclos ya cubiertos.

| Formulario | Campos funcionales | Validación / procesamiento | Autorización | Pruebas | Estado / corrección |
| --- | --- | --- | --- | --- | --- |
| Login | 3: email, password, remember | LoginRequest, Fortify y rate limiter | guest, credenciales y sesión regenerada | AuthenticationFlowTest | REVISADO; tipos, longitudes y checkbox ya validados |
| Registro | 4: name, email, password, password_confirmation | RegisterUserRequest desde ValidateFortifyForms; solo validated() llega a Fortify | guest, rol fan impuesto en servidor | RegistrationSecurityTest, RegistrationRoleInjectionTest, FormValidationAuditTest | REVISADO; formato, unicidad, tipos y confirmación; sin persistencia inválida |
| Restablecer contraseña | 3: email, password, password_confirmation; además token de seguridad | ResetPasswordRequest + broker Fortify + ResetUserPassword | guest y token válido | AuthenticationFlowTest, FormValidationAuditTest | REVISADO; no se cambia hash con tipos/token/confirmación incorrectos |
| Competición HTTP, crear/editar | 5: name, slug, description, type, organizer | Store/UpdateCompetitionRequest + CompetitionManagement; slug normalizado, único incluso retirado | CompetitionPolicy en Request/controlador/servicio | CompetitionCrudTest, SprintFormFlowTest | REVISADO; reglas compartidas sin cambio de negocio |
| Partido HTTP, crear/editar | 10: season_id, referee_id, home_team_id, away_team_id, matchday, date, time, status, home_score, away_score | SaveFixtureRequest + FixtureScheduling; equipos distintos, pares de marcador, temporada, rol árbitro y acta previa | FixturePolicy, auth; ámbito organizativo compartido | SprintFourAuthorizationTest, SprintFormFlowTest, FormValidationAuditTest | REVISADO; fechas/horas, IDs, estados, rangos y ausencia de escrituras inválidas |
| Inscribir en plantilla | 7: first_name, last_name, season_id, joined_on, squad_number, position, is_captain | SaveSquadMembershipRequest + SquadManagement; alta dentro de temporada y dorsal único por equipo/temporada | PlayerTeamPolicy, equipo asignado, binding anidado | SprintFourAuthorizationTest, PolicyCoverageTest | REVISADO; fill limitado a validated(), evento transaccional conservado |
| Editar afiliación | 4: squad_number, position, is_captain, left_on | SaveSquadMembershipRequest + SquadManagement; baja entre alta y fin, sin invalidar eventos posteriores | PlayerTeamPolicy y equipo padre de la ruta | SprintFourAuthorizationTest | REVISADO; no permite cambiar jugador/equipo/temporada por payload |
| Calendario HTTP | 5, o 6 para árbitro: season, team, status, from, until, mine | FixtureFiltersRequest, rango inclusivo y mine prohibido a otros roles | auth y FixturePolicy | CalendarDateFilterTest, LivewireCalendarTest | REVISADO; errores localizados y valores conservados |
| Calendario Livewire | Los mismos 5/6 | FixtureCalendar comparte FixtureFiltersRequest y FixtureQueries | Gate y restricción de árbitro | LivewireCalendarTest, TranslationsTest y navegador | REVISADO; se conserva polling, URL y paginación |
| Competición Livewire | 5, iguales al HTTP | CompetitionManagement comparte normalización/reglas del FormRequest | Gate en cada acción, IDs Locked | CompetitionManagerTest, TranslationsTest | CORREGIDO aviso de éxito obsoleto; SoftDeletes e histórico conservados |
| Filtros de competiciones Livewire | 3: search, type, active | validFilters, límites/tipos/lista permitida | Gate viewAny | FormValidationAuditTest, CompetitionManagerTest | CORREGIDO error en render: errores en pantalla y listado vacío, sin excepción |
| Equipo Livewire | 5: name, slug, city, venue_id, founded_year | SaveTeamRequest::normalize/rulesFor; sede válida, slug único, año acotado | TeamPolicy, solo admin escribe | TeamManagerTest, TranslationsTest | CORREGIDO aviso obsoleto; se conserva sede histórica y responsables |
| Jugador Livewire | 5: first_name, last_name, document_number, birth_date, preferred_foot | SavePlayerRequest; documento único, fecha no futura y pie permitido | PlayerPolicy, solo admin; no altera User ni afiliaciones | PlayerManagerTest, TranslationsTest | CORREGIDO aviso obsoleto; histórico conservado |
| Filtros de jugadores Livewire | 3: search, team, season | validFilters; IDs existentes, consulta sobre una misma afiliación | Gate viewAny | PlayerManagerTest, FormValidationAuditTest | CORREGIDO error en render; no mezcla equipo y temporada de afiliaciones distintas |
| Centro de informes | Hasta 8: report, competition, season, team, matchday, from, until, status | DownloadReportRequest::rulesFor, validateOnly y ReportData::context | policies por tipo y asignación del equipo | ReportCenterTest, TranslationsTest | REVISADO; selectores dependientes, IDs revalidados y enlace Locked |
| Descarga PDF | Hasta 7 filtros; tipo limitado en la ruta | DownloadReportRequest + ReportData; pertenencia, límite 500 filas y parámetros prohibidos según tipo | auth y autorización repetida al descargar | ReportDownloadsTest, SeasonReportTest, SecurityRegressionTest, TranslationsTest | REVISADO; PDF real, sin escrituras ni datos personales innecesarios |

También se revisaron formularios que no superan dos campos: filtros HTTP de
competiciones (2), filtros de equipos (2), resultado (2), asignación de responsable
(1), vínculo de cuenta (1), revisión de jornada (1), resumen de actividad (0),
selector de idioma (1), recuperación (1), confirmación de contraseña (1) y logout
(0). Mantienen validación y permisos existentes; el filtro de equipos adopta la
misma corrección de errores de render. Las confirmaciones destructivas tienen
identificador de ruta/Locked, no campos de edición; siempre se autoriza el recurso.
No existe una pantalla de edición de perfil ni están activadas esas features de
Fortify: no se inventan formularios para aumentar el inventario.

No se detectó una necesidad de cambiar reglas deportivas. Los defectos reales
corregidos son los avisos obsoletos y las excepciones de filtros en render. Las
mensajerías de validación y negocio se localizan sin alterar las reglas, sus
relaciones, sus transacciones o los eventos del Sprint 5.

## Alcance y punto de partida históricos (10/12/2026)

Inicio: 10/12/2026, raíz C:\Users\javi\Herd\LigaHub, rama main,
commit a7825dd. Solo output/ estaba sin versionar; no forma parte del sprint.
Baseline ejecutado: 178 pruebas aprobadas, 1.061 aserciones. Se conservan todos
los tests anteriores. Existían FixtureCalendar y cero generadores PDF.

No se ha encontrado un enunciado oficial del Sprint 6 en README/docs. Se utiliza
la propuesta del usuario: cinco componentes Livewire funcionales en total, tres
CRUD completos y tres PDFs, uno complejo. No equivale al proyecto global terminado
(siete componentes, cinco CRUD y cinco PDFs), ni incluye el Sprint 7.

## Seguimiento

- Preparación: Dompdf 3.1.2 admite Laravel 13 y PHP 8.3. Instalación dirigida,
  sin reinstalar Livewire ni cambiar Fortify. La auditoría inicial detectó 48
  avisos en seis dependencias preexistentes, publicados tras el cierre anterior.
- Corrección de seguridad necesaria: Laravel 13.40.0 a 13.46.0 y sus dependencias
  afectadas, sin cambio mayor. No se suprimen avisos ni se ignoran requisitos.
- Competiciones: FUNCIONAL, CRUD Livewire y controlador antiguo con servicio y
  reglas compartidas; 31 casos dirigidos aprobados. No se retiran rutas antiguas.
- Equipos y jugadores: FUNCIONALES, CRUD con SoftDeletes y pruebas de histórico,
  validación y asignaciones; 11 y 14 casos dirigidos pasan incluyendo regresiones.
  Los nuevos permisos administrativos de equipos y fichas son
  exclusivamente admin; entrenadores conservan gestión de sus afiliaciones,
  jugadores su consulta propia, sin privilegios globales nuevos.
- Centro de informes y PDFs de calendario/plantilla: FUNCIONALES, 15 casos
  dirigidos pasan con generación PDF real, privacidad y separación de datos.
- Informe complejo: FUNCIONAL, siete casos dirigidos aprobados. Resumen general,
  actividad, goles oficiales, resultados y disciplina, sin inventar puntos.
- Verificación visual, seguridad adicional y suite final: COMPLETADAS.
  254 pruebas, 1.364 aserciones y 95,2 % de cobertura de líneas en app.
- Reapertura del cierre: una repetición de composer audit encontró tres avisos
  adicionales en league/commonmark 2.10.3 que no figuraban en el primer resultado.
  Se actualizó únicamente ese paquete a 2.10.11 tras comprobar el dry-run y el
  aviso del mantenedor. Requisitos de plataforma y auditoría vuelven a pasar.
  La suite completa se repitió con esta dependencia corregida: 254 pruebas,
  1.364 aserciones y 95,2 % de cobertura, en 529,96 segundos.

## Seguridad y conservación

No se reconstruye la base personal, no se cambian contraseñas, no se eliminan
datos históricos. Se mantiene el ámbito organizativo compartido documentado.
Las pruebas nuevas usan SQLite en memoria y la verificación visual con escritura
se ha realizado en una base desechable. Los PDFs privados no se guardan en public.

## Componentes y rutas reales

| Clase en app/Livewire | Pantalla | Función |
| --- | --- | --- |
| FixtureCalendar | GET /fixtures | Conservado, sin crear otro calendario; filtros URL, mine restringido al árbitro, polling visible 30 s y FixtureQueries. |
| CompetitionManager | GET /manage/competitions | CRUD completo, búsqueda, tipo, temporadas activas y paginación. |
| TeamManager | GET /manage/teams | CRUD completo, búsqueda, ciudad, sede y paginación. |
| PlayerManager | GET /manage/players | CRUD completo de la ficha, búsqueda y filtros de equipo/temporada sobre la misma afiliación. |
| ReportCenter | GET /reports | Tres tipos de informe, selectores dependientes, validación y vista previa paginada del calendario. |

ManagesRecords, en app/Livewire/Concerns, es un trait auxiliar y no se cuenta como
sexto componente. Comparte apertura/cierre de editor, confirmación, persistencia
y retirada, con Gate en cada acción. Los tres componentes aportan campos,
reglas, consulta y escritura concretos. WithPagination es de Livewire; no es una
clase creada para aumentar el contador. Hay cinco clases funcionales en total.

Las rutas antiguas de CompetitionController, TeamController y PlayerController
se conservan. Se añaden enlaces desde Competiciones/Equipos, el enlace Jugadores
para admin y el menú Informes para las cuentas autenticadas. auth protege las
rutas; can:viewAny protege los CRUD administrativos antes de renderizar.

### Permisos conservadores

| Acción nueva | Admin | Organizer | Coach | Referee | Fan | Player |
| --- | --- | --- | --- | --- | --- | --- |
| Consultar competiciones | Sí | Sí | Sí | Sí | Sí | Sí |
| Crear/editar competición | Sí | Sí | No | No | No | No |
| Retirar competición | Sí | No | No | No | No | No |
| Consultar equipos en gestor | Sí | Sí | Asignados | No | No | No |
| Crear/editar/retirar datos de equipo | Sí | No | No | No | No | No |
| CRUD global de fichas de jugadores | Sí | No | No | No | No | No |
| PDF de calendario | Sí | Sí | Sí | Sí | Sí | Sí |
| PDF de plantilla | Sí | Sí | Equipo asignado | No | No | No |
| PDF general de temporada | Sí | Sí | No | No | No | No |

No se amplía PlayerPolicy::view de la ficha propia ni se da al coach un CRUD
global de jugadores. Inscribir desde la plantilla sigue pasando por
PlayerTeamPolicy y SquadManagement y conserva SquadMembershipChanged. La gestión
de la ficha global es otra operación, solo admin. No se cambia users.role desde
los formularios ni se instala Spatie. El organizador mantiene el ámbito compartido,
no se inventa una propiedad por organizador.

## Validación y arquitectura

- StoreCompetitionRequest comparte normalize y rulesFor con CompetitionManagement;
  el controlador antiguo y CompetitionManager usan ese mismo servicio.
- SaveTeamRequest y SavePlayerRequest definen las reglas utilizadas por los
  componentes. Solo se guardan campos validados: los payloads user_id, role o
  team_id no permiten cambiar cuentas, roles ni afiliaciones desde la ficha.
- ManagesRecords usa propiedades Locked para recordId, mode y retiringId. El
  bloqueo evita su edición desde el estado del cliente, pero la seguridad real
  vuelve a comprobarse con Gate al consultar, editar, guardar y retirar.
- Las retiradas son SoftDeletes, nunca borrado físico. PlayerTeam::team carga
  withTrashed para conservar nombres históricos. PlayerTeamPolicy sigue
  rechazando la gestión de plantillas de equipos retirados.
- FixtureQueries::filtered extrae la composición de scopes que ya usaba paginate.
  El calendario conserva su orden/paginación y los PDF reutilizan esa consulta,
  con orden cronológico y límite, sin analizar texto de Artisan.
- ReportData valida contexto, resuelve temporada/competición y comprueba permisos
  antes de consultar filas privadas. Obtiene datos con relaciones precargadas y
  agregaciones; los tests verifican que las plantillas no disparan consultas N+1.
- PdfReports elige una de tres vistas fijas, genera bytes PDF y aplica cabeceras
  privadas. DownloadReportController solo coordina Request, datos y descarga.
- DownloadReportRequest comparte reglas con ReportCenter. El paso HTTP convierte
  cadenas vacías en null: se corrigió la regla team del informe general para
  aceptar su ausencia y seguir prohibiendo un equipo concreto. Una prueba sigue
  la URL preparada por Livewire, con todos sus campos opcionales vacíos, hasta
  recibir un PDF real de cada tipo.
- Los mensajes nuevos habituales se muestran en español. Se reutilizan input,
  label, select, date, checkbox y textarea, sin versiones duplicadas de esos campos.

## Informes PDF

| Tipo y nombre de archivo | Datos y filtros |
| --- | --- |
| calendar: calendario-temporada-ID.pdf | competition y season obligatorios; team, matchday, from, until y status opcionales. Local, visitante, sede, fecha, jornada, estado y marcador oficial. |
| squad: plantilla-equipo-ID-temporada-ID.pdf | competition, season y team obligatorios. Responsables, nombres, dorsal, posición, alta, baja y total de afiliaciones de esa temporada. |
| season: informe-general-temporada-ID.pdf | competition y season obligatorios. No acepta equipo ni filtros de calendario que distorsionen un informe general. |

La descarga real está en GET /reports/{report}, con report limitado a
calendar|squad|season. Los IDs de filtros se validan y la temporada debe ser de la
competición. El equipo debe tener afiliación o participación en la temporada.
No se ofrecen padres retirados como nuevas selecciones de competición/temporada;
los nombres históricos de equipos y jugadores sí se conservan cuando están
autorizados. Un coach no obtiene acceso a un equipo retirado o desvinculado.

Invitados van al login; permisos insuficientes devuelven 403; una combinación de
padres ajena devuelve 404. Como los IDs son filtros, los inexistentes se rechazan
con validación 422 en JSON. Un tipo de informe desconocido devuelve 404.

### Informe complejo

1. Encabezado de competición, temporada, periodo y generación.
2. Resumen mediante SeasonReports::activity, con programados/aplazados separados
   y detección de finalizados con marcador incompleto.
3. Actividad mediante Team::withSeasonActivity, withCount local/visitante y
   withSum de marcadores oficiales completos para GF/GC. No se calculan puntos.
4. Resultados de la temporada mediante FixtureQueries y relaciones precargadas.
5. Disciplina mediante SeasonReports::discipline y Player::withSeasonDiscipline,
   con totales, tarjetas sin identificar y hasta 20 jugadores con tarjetas.

Hay varias secciones con saltos controlados y cabeceras repetidas. No se utiliza
el acta parcial para reconstruir el resultado, ni se impone una sanción por
acumulación de tarjetas. Se conserva la limitación conocida del módulo de actas.

### Motor y seguridad

barryvdh/laravel-dompdf 3.1.2 usa dompdf/dompdf 3.1.6. Su metadata declara PHP
^8.1 e Illuminate 13, compatible con el PHP 8.3.26 usado. Se revisó la resolución
en dry-run y se instaló sin ignore-platform-reqs ni actualización general.
La corrección separada de seguridad pasó Laravel a 13.46.0 y actualizó Guzzle,
Carbon, CBOR, PKI y WebAuthn con las dependencias necesarias. Fortify 1.41.0 y
Livewire 4.4.9 no cambian. La repetición de la auditoría antes del cierre encontró
tres avisos adicionales en league/commonmark 2.10.3. Se corrigieron con un update
dirigido a 2.10.11: cero altas/bajas y un solo paquete actualizado, sin modificar
composer.json. No se suprimieron avisos. composer audit y check-platform-reqs pasan.

PdfReports desactiva recursos remotos, PHP y JavaScript; fija chroot en public y
usa fuente local DejaVu Sans. No hay un archivo de logo de LigaHub en el proyecto:
el PDF reutiliza la marca tipográfica, sin activar recursos externos. El nombre
del archivo usa IDs, nunca rutas del usuario. Las vistas escapan nombres y textos.
No se almacenan PDFs privados en public, no se aceptan vistas o archivos arbitrarios
y la respuesta lleva private/no-store y nosniff. Límite de 500 filas por colección
exportada; se rechazan 501 antes de renderizar. No se incluye DNI, email, nacimiento,
contraseñas ni datos de cuenta en los informes.

## Regresión de automatización

Se conservan los cinco eventos, listeners, jobs y correos, el outbox persistente,
reintentos, recuperación y scheduler. Los CRUD de competiciones no tenían eventos
de negocio anteriormente; no se inventan nuevos correos. Crear Player no es
registrar User. No se modifica la inscripción/asignación de plantilla ni la
programación/resultado de partidos: sus servicios siguen disparando los eventos
correspondientes. Las consultas y las descargas no envían notificaciones.

## Verificación histórica (10/12/2026)

- Baseline antes de modificar: 178 pruebas, 1.061 aserciones.
- Casos nuevos de CRUD, informes y seguridad en tests/Feature/SprintSix;
  RefreshDatabase fuerza SQLite en memoria mediante phpunit.xml.
- Pruebas reales de PDF: nombre, Content-Type, Content-Disposition, %PDF y %%EOF,
  snapshots sin escrituras, permisos, filtros y dos temporadas distintas.
- Pruebas de roles revocados tras abrir editor/confirmación y tras preparar URL;
  501 filas rechazadas, vistas escapadas, consultas N+1 y cero correos/jobs.
- Diez migraciones y DatabaseSeeder reconstruidos en un SQLite temporal, sin
  ejecutar migrate:fresh sobre la base personal.
- Chrome con Playwright: los tres CRUD completos en la instancia temporal,
  validación, edición, consulta, confirmación, retirada y búsqueda sin recarga.
- Paginación de jugadores hasta página 2, conservando el documento del navegador.
- Seis roles comprobados en navegador, con permisos de informes y CRUD privados.
- Descargas reales de los tres PDF desde ReportCenter, no solo desde la URL directa.
- Vista a 1440, 1024 y 390 px, sin desbordamiento horizontal ni errores JavaScript.
- Herd real: login demo admin y GET de las cuatro pantallas nuevas con 200.
  No se prueban escrituras deportivas sobre la base personal de Herd.
- PDFs de calendario y plantilla: una página cada uno; general: tres páginas.
  Se renderizaron con Poppler y se inspeccionaron las cinco páginas.
- Calendario adicional de 84 partidos ficticios, solo en SQLite temporal:
  cinco páginas inspeccionadas, con cabeceras repetidas y numeración correcta.
- pdfplumber comprobó cero caracteres fuera de página y numeración en todas las
  páginas de los cuatro archivos de QA. No son cuatro tipos de informe distintos.
- npm run build, Pint, event:list, schedule:list, route:list y list ejecutados.
  Se conservan seis comandos propios y las cinco asociaciones de eventos.
- Suite completa definitiva: 254 pruebas aprobadas, 1.364 aserciones. Son las
  178 anteriores más 76 casos nuevos (303 aserciones nuevas).
- Cobertura de líneas en app: 95,2 % con Xdebug, superando el 85 % sin exclusiones.
  Comando: php artisan test --coverage --min=85 --compact --do-not-cache-result.
- Repetición posterior a CommonMark 2.10.11: mismo resultado de 254 pruebas,
  1.364 aserciones y 95,2 % de cobertura. composer audit vuelve a devolver cero
  avisos y composer check-platform-reqs pasa con PHP 8.3.26.
- La instancia de servidor de QA se detuvo al terminar. Herd real se conservó.

Las capturas y PDFs de prueba están en %TEMP%/ligahub-sprint6-qa, fuera de Git.
Los dos intentos iniciales de automatización de navegador necesitaron esperar
al DOM actualizado y seleccionar el botón de paginación visible; no eran fallos
del CRUD. El fallo real de descarga por filtros vacíos sí se corrigió y tiene test.

## Defensa en PhpStorm y navegador

Prepara una base de demostración separada para escribir/retirar datos. Las cuentas
demo nuevas son admin, organizer, coach, referee, fan y player @ligahub.test, con
password. La preparación conserva contraseñas ya existentes. Nunca uses las
operaciones destructivas sobre datos deportivos personales para una demostración.

1. **Búsqueda sin recarga.** Entra como admin, abre Competiciones > Gestión en
   directo y busca Municipal. Abre CompetitionManager::render y el wire:model.live
   del Blade. El scope y paginate se ejecutan en servidor; Livewire actualiza el DOM.
2. **Crear, consultar y editar.** En la base de demo crea Copa defensa, consulta
   sus datos, edita y guarda. Enseña ManagesRecords::save, CompetitionManagement
   y StoreCompetitionRequest::rulesFor. La persistencia real la acredita el test.
3. **Datos inválidos.** Guarda un equipo sin nombre/ciudad o un jugador con fecha
   futura. Enseña los mensajes junto al campo y que no se ha creado un registro.
   Abre SaveTeamRequest/SavePlayerRequest y x-forms.input/date.
4. **Sin permiso.** Organizer puede editar una competición pero no retirarla;
   coach solo consulta sus equipos en el gestor, y no puede editar datos globales.
   PlayerManager devuelve 403 al player. Enseña Gate en el trait y las policies.
   Para ataques directos/IDs bloqueados ejecuta SecurityRegressionTest y los tests
   Livewire; ocultar un botón no es la autorización.
5. **Calendario PDF.** En Informes elige Calendario, competición y temporada. En
   siembra nueva usa 12/09/2026 en ambas fechas: deben salir dos partidos. Prepara
   y descarga. Abre FixtureQueries::filtered, ReportData::build y reports/calendar.
6. **Plantilla PDF.** Coach selecciona su equipo; descarga nombres, dorsales y
   afiliaciones de esa temporada. Cambiar la URL a otro equipo da 403. Señala
   TeamPolicy::view y el where season_id/team_id de ReportData.
7. **Informe complejo.** Como organizer o admin, selecciona General de temporada.
   Explica ReportData::overview: SeasonReports, withCount, withSum, GF/GC y
   disciplina. Abre reports/season y su layout. No es una clasificación por puntos.
8. **Dos temporadas.** Ejecuta SeasonReportTest y ReportDownloadsTest. Se crean
   datos de otra temporada con 99 goles y un cambio de equipo que deben excluirse
   del informe original. Los tests afirman resultados exactos y bajas históricas.
9. **Pruebas.** Ejecuta los comandos de abajo. Mantienen las pruebas anteriores,
   generación real de PDF y validación de la URL creada desde Livewire.

```powershell
composer install
composer check-platform-reqs
npm ci
php artisan migrate
npm run build
php artisan test tests/Feature/SprintSix/Livewire
php artisan test tests/Feature/SprintSix/Reports
php artisan test tests/Feature/SprintSix/SecurityRegressionTest.php
php artisan test
$env:XDEBUG_MODE = 'coverage'
php artisan test --coverage --min=85
```

En instalación nueva sigue el README para .env, key:generate y migrate --seed.
En instalación existente conserva .env, APP_KEY, base y contraseñas. El worker
de mail y schedule:work siguen teniendo los comandos del Sprint 5, sin SMTP real.

### Instancia desechable para escribir durante la defensa

En un terminal PowerShell aparte, desde la raíz activa:

```powershell
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_URL = ''
$env:DB_DATABASE = Join-Path $env:TEMP ('ligahub-demo-' + [guid]::NewGuid().ToString() + '.sqlite')
$env:APP_CONFIG_CACHE = $env:DB_DATABASE + '.config.php'
$env:APP_URL = 'http://127.0.0.1:8769'
New-Item -ItemType File -Path $env:DB_DATABASE
Write-Output $env:DB_DATABASE
php artisan migrate:fresh --seed --no-interaction
php artisan serve --host=127.0.0.1 --port=8769 --no-reload
```

Comprueba que se muestra un archivo nuevo bajo TEMP antes del fresh. Usa otro
puerto si está ocupado. Las variables solo afectan a ese terminal, no modifican
.env ni Herd. Abre la URL 127.0.0.1 indicada, no la base personal ligahub.test.
Al terminar usa Ctrl+C y cierra ese terminal para no conservar sus variables.

## Archivos del sprint

Nuevos: app/Livewire/{CompetitionManager,TeamManager,PlayerManager,ReportCenter},
Concerns/ManagesRecords, Services/CompetitionManagement, Services/Reports/{ReportData,
PdfReports}, Http/Requests/{SaveTeamRequest,SavePlayerRequest,Reports/DownloadReportRequest},
Http/Controllers/Reports/DownloadReportController, vistas manage/livewire/reports,
componentes manager-feedback, manager-save y retirement-dialog, tests/Feature/SprintSix
y este documento. No se cuentan archivos auxiliares como funcionalidades adicionales.

Modificados: StoreCompetitionRequest, CompetitionController, TeamPolicy, PlayerPolicy,
PlayerTeam::team, FixtureQueries, routes/web.php, app-layout y listados antiguos,
tests/Pest.php, composer.json/lock y README. No se eliminan archivos, no se añaden
migraciones ni se reemplazan Fortify, el calendario o los roles propios.

## Cumplimiento y límites históricos (10/12/2026)

| Requisito | Estado | Evidencia / alcance |
| --- | --- | --- |
| Sprints anteriores | COMPLETADO | Regresiones conservadas; misma raíz, roles, scopes, comandos y automatización. |
| Livewire funcional | COMPLETADO | Cinco clases reales, cuatro nuevas y calendario conservado. |
| CRUD Livewire | COMPLETADO | Tres ciclos de alta/consulta/edición/retirada con persistencia y pruebas. |
| PDF funcional | COMPLETADO | Tres tipos con bytes PDF reales y rutas protegidas. |
| PDF complejo | COMPLETADO | Agregaciones, resultados, disciplina y tres páginas de la muestra. |
| Autorización | COMPLETADO | Policies en rutas, acciones y descarga; asignación y revocación probadas. |
| Validación | COMPLETADO | FormRequest compartidos, parámetros acotados, blancos/null y errores españoles. |
| Componentes Blade | COMPLETADO | Input, label, select, date, checkbox y textarea realmente utilizados. |
| Eventos/jobs/correos | COMPLETADO | Conservados y verificados; descargar no envía notificaciones. |
| Pruebas | COMPLETADO | 254 casos, 1.364 aserciones; 76 casos nuevos y regresiones anteriores. |
| Cobertura >=85 % | COMPLETADO | 95,2 % medido con Xdebug, sin exclusiones nuevas. |
| Responsive y PDFs visuales | COMPLETADO | Tres tamaños de pantalla y diez páginas de QA inspeccionadas. |
| Documentación | COMPLETADO | README, arquitectura, archivos, decisiones, pruebas y límites actualizados. |
| Guía de defensa | COMPLETADO | Nueve demostraciones con código, permisos y una base desechable. |
| Commits progresivos | COMPLETADO | Siete bloques funcionales, un cierre documental y una corrección final de dependencia, sin reescribir el historial. |
| Push | COMPLETADO | Bloques contrastados con origin/main; la referencia final, incluida la corrección de dependencia, se comunica con la verificación final. |
| Siete componentes/cinco CRUD/cinco PDFs globales | PENDIENTE, FUERA DE FASE | No se declaran completos ni se avanza al Sprint 7. |
| Actas completas, sanciones, clasificación oficial, fichajes dentro de temporada | PENDIENTE, FUERA DE FASE | No se inventan reglas ni se presenta el dominio global como terminado. |
| Inventario docente | PENDIENTE ADMINISTRATIVO | Se conserva la necesidad de comprobación manual ya documentada. |

## Git y publicación

Rama main, remoto https://github.com/JavierHernandez1/LigaHub. El 10/12/2026 se
publicaron los siete bloques de código con push ordinario, sin force. El remoto
pasó de a7825dd a d3f4b1730c10ac0975e3bb5dccffe1d24f93d061; rev-parse y
ls-remote devolvieron ese mismo hash. El octavo commit, 99b978f, cerró la
documentación y también se publicó y contrastó. La repetición final de la auditoría
detectó los tres avisos adicionales de CommonMark descritos arriba: se corrigieron
en un noveno bloque real, junto con esta actualización del informe y README.
El noveno bloque es 1866868, contrastado con el remoto al cerrar el 10/12.
Las referencias de la adaptación del 14/12 están al final de este documento.
No se reescriben los commits anteriores para ocultar el ajuste posterior.

| Nº | Hash | Mensaje | Bloque |
| --- | --- | --- | --- |
| 1 | 76453c4 | chore: preparar Sprint 6 y dependencias de informes PDF | Motor PDF y correcciones de seguridad necesarias. |
| 2 | d0d2243 | feat: implementar CRUD de competiciones con Livewire | Servicio compartido, validación, interfaz y pruebas. |
| 3 | 04deba9 | feat: implementar CRUD de equipos con Livewire | Gestión administrativa y conservación del histórico. |
| 4 | 8c5f0d9 | feat: implementar CRUD de jugadores con Livewire | Fichas, cuenta y afiliaciones preservadas. |
| 5 | ad7c59f | feat: incorporar centro de informes y PDFs de calendario y plantillas | Se agrupan para no dejar enlaces de descarga sin implementación. |
| 6 | 6f82ef4 | feat: implementar informe PDF complejo de temporada | Agregaciones, resultados y disciplina. |
| 7 | d3f4b17 | test: reforzar seguridad y regresiones del Sprint 6 | Límites, permisos revocados, traducciones y URL preparada. |
| 8 | 99b978f | docs: documentar y cerrar Sprint 6 de LigaHub | Guía, README y verificación final inicial. |
| 9 | 1866868 | fix: corregir avisos de seguridad de CommonMark | Actualización dirigida, nueva auditoría y repetición de la suite completa con cobertura. |

Solo se incluyen fuentes, vistas, tests, documentación y los bloqueos Composer.
No se incluyen .env, bases personales/temporales, vendor, node_modules, logs,
cachés, PDFs/capturas de QA, la copia histórica ni el output/ previo del usuario.
El inventario docente y los objetivos globales ajenos a esta fase siguen pendientes.

## Fuentes técnicas contrastadas

- [Livewire 4: seguridad](https://livewire.laravel.com/docs/4.x/security)
- [Livewire 4: pruebas](https://livewire.laravel.com/docs/4.x/testing)
- [Livewire 4: paginación](https://livewire.laravel.com/docs/4.x/pagination)
- [Metadata de Laravel Dompdf](https://packagist.org/packages/barryvdh/laravel-dompdf)
- [Aviso de CommonMark corregido](https://github.com/thephpleague/commonmark/security/advisories/GHSA-jj45-w5cj-2hc8)
- [CommonMark 2.10.11](https://github.com/thephpleague/commonmark/releases/tag/2.10.11)

Se han leído AGENTS.md y las guías de testing de Boost instaladas. Su búsqueda
MCP no está expuesta en esta sesión; las APIs se contrastaron con documentación
oficial de Livewire 4 y con el código/metadata de las versiones instaladas.

## Cierre de la adaptación oficial del 14/12/2026

### Componentes acreditados, sin duplicados

| Clase en app/Livewire | Función | Incorporación | CRUD completo | Pruebas |
| --- | --- | --- | --- | --- |
| FixtureCalendar | Calendario, URL, filtros, paginación, refresco y polling | Sprint 5 | No | LivewireCalendarTest, CalendarDateFilterTest |
| CompetitionManager | Alta, consulta, edición y retirada de competiciones | Sprint 6, d0d2243 | Sí | SprintSix/Livewire/CompetitionManagerTest, TranslationsTest |
| TeamManager | Alta, consulta, edición y retirada de equipos | Sprint 6, 04deba9 | Sí | SprintSix/Livewire/TeamManagerTest, TranslationsTest |
| PlayerManager | Alta, consulta, edición y retirada de fichas | Sprint 6, 8c5f0d9 | Sí | SprintSix/Livewire/PlayerManagerTest, TranslationsTest |
| ReportCenter | Filtros dependientes, preview paginada y descargas | Sprint 6, ad7c59f | No | SprintSix/Livewire/ReportCenterTest, TranslationsTest |

El mínimo oficial de tres clases nuevas/cuatro acumuladas se supera con cuatro
nuevas/cinco acumuladas. No se cuenta el trait ManagesRecords como una clase
Livewire. No se ha rehecho ninguno de los tres CRUD ni añadido un sexto componente.
Las cinco policies, los roles propios y las reglas por asignación se conservan.

### PDFs y datos reales

No se añade una segunda librería ni un cuarto informe. Se localizan los tres que
ya existían: calendario, plantilla y general de temporada. Las rutas permanecen
GET /reports/calendar, /reports/squad y /reports/season, con sus filtros validados,
auth y policies en cada descarga. Las pruebas originales de aislamiento,
agregaciones, ausencia de escrituras y denegación se conservan.

El informe complejo usa ReportData::overview, SeasonReports::activity/discipline,
Team::withSeasonActivity y Player::withSeasonDiscipline. El marcador oficial
procede de Fixture, no de reconstruir eventos incompletos. No se calculan puntos
ni sanciones inventadas. Los datos se consultan de SQLite; únicamente el entorno
temporal de QA y los tests usan la siembra/factories, nunca se añaden datos
ficticios a la base personal para completar un informe.

### Internacionalización y límites reales

- lang/es.json y lang/en.json contienen los textos de interfaz y mensajes de
  negocio. Laravel admite estas claves de texto completas, en lugar de exigir
  identificadores artificiales para cada frase. Ambos catálogos tienen las mismas
  claves, comprobadas por tests.
- lang/{es,en}/{validation,auth,passwords,pagination}.php contienen reglas,
  atributos y mensajes del framework. No se han añadido dependencias para idiomas.
- SetLocale se incorpora al grupo web después de la sesión. Valida el valor
  almacenado, toma config(app.locale) como predeterminado y restaura el contexto
  anterior en finally para no contaminar otra petición.
- LocaleController y ChangeLocaleRequest implementan POST /locale, con CSRF,
  códigos es/en y regreso solo a una URL del mismo origen. Una entrada incorrecta
  no sobrescribe la sesión; un referer externo vuelve al inicio.
- El selector ES/EN está en app-layout, disponible para invitados y autenticados.
  En móvil se abre el menú. El idioma HTML es dinámico y no se cambia el usuario
  ni sus permisos. Solo se ajustaron APP_LOCALE/APP_FALLBACK_LOCALE a es en la
  configuración de ejemplo y en el .env local, que no se incluye en Git.
- Livewire 4.4.9 conserva el locale en su snapshot mediante SupportLocales,
  comprobado en el código instalado y con hidratación real de componentes. No se
  modifica vendor ni se confía en un idioma enviado como campo público del CRUD.
- Las vistas y Requests utilizan __(). ReportData localiza el título y las vistas
  PDF traducen etiquetas, resumen, posiciones, estados y notas. PdfReports
  localiza la numeración. Los nombres de archivo antiguos se conservan.
- Select mantiene translateOptions=false por defecto: nombres propios de equipos,
  personas, temporadas y competiciones no pasan por el traductor. Solo se marcan
  enumeraciones conocidas (tipos, estados, posiciones, pies e informes).
- Alcance bilingüe: gestores, centro y tres PDFs, calendario, navegación y
  formularios deportivos/autenticación vinculados. Portada editorial, dashboard,
  administración, CLI y correos no se presentan como íntegramente traducidos.
  Las fechas mantienen d/m/Y; la interfaz nativa del selector de fecha depende
  del idioma/configuración del navegador, no de textos almacenados en Blade.

### Verificación visual de esta adaptación

- Base temporal nueva ligahub-bilingual-*.sqlite: diez migraciones y seed pasan.
  Nunca se ejecutó migrate:fresh contra la base personal.
- Chrome/Playwright: tres CRUD completos en inglés en la base temporal, con
  validación, consulta, edición y retirada. Los registros QA no se crearon en Herd.
- Se descargaron los tres tipos PDF en es/en desde ReportCenter, seis archivos
  reales. Se renderizaron e inspeccionaron sus diez páginas; pdfplumber comprobó
  etiquetas/numeración correctas y cero caracteres fuera de página.
- Doce capturas de gestores e informes a 1440, 1024 y 390 px, sin desbordamiento.
  Los nombres deportivos se mantienen y no se traducen como etiquetas.
- Herd estaba detenido al intentar la prueba. Se arrancó la aplicación instalada
  y ligahub.test pasó a responder 200. Se repitió login admin y navegación por
  las cuatro pantallas en ambos idiomas, sin escrituras deportivas personales.
- Tras npm run build se volvió a comprobar Herd y a inspeccionar informes en
  escritorio y móvil. Cero errores JS en esa navegación.
- En Herd se comprobó además loader visible con una petición demorada, Save
  deshabilitado durante el envío, error en inglés y cambio desde el menú móvil
  a español conservando search=Municipal en la URL. Se envió un formulario vacío:
  la validación impidió crear un registro personal.
- Las capturas/PDFs solo están en %TEMP%/ligahub-bilingual-qa, fuera de Git.
  Los intentos iniciales de QA necesitaron buscar el jugador recién creado,
  porque su apellido lo situaba en otra página. No era un fallo de persistencia.
- Durante el arranque de Herd terminaron los procesos PHP de la instancia temporal
  y de una ejecución con cobertura aún abierta. Ese intento no se cuenta como
  aprobado; se lanzó de nuevo la suite completa con Herd ya estable.

### Defensa: diecisiete comprobaciones

En Herd usa admin@ligahub.test con la contraseña demo documentada; en siembra
nueva es password. No se han cambiado contraseñas existentes. Usa la instancia
desechable documentada más arriba para crear, editar o retirar durante la defensa.
Para denegaciones, fan@ligahub.test y coach@ligahub.test están en esa siembra.

1. Abre app/Livewire: muestra FixtureCalendar y los cuatro componentes nuevos;
   explica que son cinco acumulados y el mínimo oficial es cuatro.
2. Señala los commits d0d2243, 04deba9 y 8c5f0d9: tres clases nuevas acreditables;
   ReportCenter es una cuarta clase adicional que se conserva.
3. Admin, /manage/competitions: crear, consultar, editar y retirar en la base demo.
   Abre CompetitionManager, ManagesRecords y CompetitionManagement.
4. Admin, /manage/teams: repite el ciclo y muestra SaveTeamRequest y TeamPolicy.
   La retirada usa SoftDeletes; no destruye partidos ni afiliaciones.
5. Guarda sin nombre o con una fecha futura en jugadores. Abre los FormRequest,
   sus reglas compartidas y los mensajes en lang/es.json y lang/en.json.
6. Fan: /manage/players devuelve 403. Coach no puede editar datos globales.
   Abre las policies, Gate en acciones y SecurityRegressionTest.
7. Con red lenta en DevTools, guarda un formulario vacío: se ve Actualizando/Updating
   y el botón se deshabilita. Abre manager-feedback y manager-save.
8. Señala el error junto al campo y que no existe un nuevo registro. Busca
   validFilters: un filtro inválido devuelve un listado vacío y errores, no excepción.
9. /reports, calendario: selecciona competición/temporada y descarga. Abre
   DownloadReportRequest, FixtureQueries y reports/calendar.blade.php.
10. Admin/organizer, /reports, informe general: descarga el PDF complejo. Abre
    ReportData::overview y reports/season.blade.php.
11. Relaciona un marcador/tarjeta de la ficha con el PDF. Muestra agregaciones SQL
    y los tests de dos temporadas, sin puntos ni sanciones inventadas.
12. Pulsa EN: títulos, botones y errores de esos módulos cambian. Enseña
    POST /locale, LocaleController y ChangeLocaleRequest.
13. Navega, recarga y usa un filtro Livewire: sigue en inglés. Muestra SetLocale,
    bootstrap/app.php y SupportLocales de la versión instalada (sin modificarlo).
14. Descarga el calendario/general en inglés: títulos, pie y Page cambian, pero
    nombres, marcadores y tarjetas siguen siendo los mismos datos deportivos.
15. Abre los dos JSON y validation.php de ambos idiomas. Señala una llamada __()
    y explica translateOptions=false para no traducir nombres propios.
16. Ejecuta TranslationsTest y FormValidationAuditTest; después la suite completa
    con cobertura. Abre también los tests CRUD/PDF previos, que no se eliminaron.
17. Muestra la tabla de formularios al inicio de este documento. Elige uno y sigue
    vista > ruta > Request > servicio > policy > test; _token/_method no cuentan.

### Fuentes y decisiones contrastadas

- [Laravel 13: localización y catálogos JSON](https://laravel.com/php/docs/13.x/localization).
- [Pint: aviso corregido desde 1.32.2](https://github.com/laravel/pint/security/advisories/GHSA-x3fj-vxgr-g763).
- La guía de localización de Livewire no estaba disponible en la URL consultada;
  se comprobó directamente vendor/livewire/livewire/src/Features/SupportLocales,
  de la versión 4.4.9 instalada. Las pruebas y el navegador verifican ese recorrido.

### Resultados definitivos y publicación

- Suite completa con todas las regresiones: 288 pruebas aprobadas y 2.841
  aserciones, en 635,003 segundos. Comando ejecutado: XDEBUG_MODE=coverage y
  php vendor/bin/pest --coverage --min=85 --compact --do-not-cache-result.
- Cobertura de líneas en app: 95,3 %, frente al 95,2 % histórico. phpunit.xml y
  el conjunto de archivos medidos no se modificaron; no se excluyeron clases.
- Las nuevas pruebas usan Pest y RefreshDatabase dentro del SprintSix ya
  configurado. Son 19 casos de traducción y 15 de auditoría, además de todas las
  pruebas CRUD/PDF/permisos anteriores.
- npm run build pasa con Vite 8.3.5; Pint pasa con 1.32.2. composer audit devuelve
  cero avisos y composer check-platform-reqs pasa con PHP 8.3.26. route:list
  muestra 38 rutas de aplicación (37 anteriores más POST /locale); list,
  event:list y schedule:list conservan comandos, cinco asociaciones y tareas.
- Laravel 13.46.0, Fortify 1.41.0, Livewire 4.4.9 y Dompdf Laravel 3.1.2 no cambian.
- El último repaso corrigió una entidad HTML de la etiqueta Árbitro: se utiliza
  texto Unicode traducible y escapado, evitando mostrar &Aacute;rbitro literalmente.
- Los archivos de QA no se publican. La instancia temporal terminó; Herd queda
  disponible en http://ligahub.test. No se recreó la base personal, ni se cambió
  ninguna contraseña. output/ permanece sin versionar y ajeno a esta entrega.

Commits nuevos de esta adaptación, posteriores a 1866868:

| Hash | Mensaje | Funcionalidad | Publicación |
| --- | --- | --- | --- |
| de882d9 | feat: implementar internacionalizacion en espanol e ingles | Catálogos, selector seguro, sesión, Livewire, PDFs y pruebas; parche dirigido de Pint. | Incluido en el push final de main. |
| 4ef8776 | fix: auditar y reforzar validaciones de formularios | Errores de filtros sin excepción, avisos correctos, inventario y pruebas de validación. | Incluido en el push final de main. |
| Referencia entregada en el informe final | docs: actualizar documentacion y cerrar Sprint 6 | README, evidencias definitivas, corrección de etiqueta y cierre oficial. | Incluido en el push final de main, con referencia remota contrastada. |

La referencia del tercer commit se comunica tras el push; el documento forma
parte de ese commit y no necesita otro commit artificial para escribir su propio
hash. Se identifica después con git log --grep="docs: actualizar documentacion y
cerrar Sprint 6" -1 --format=%H. Rama final main; remoto
https://github.com/JavierHernandez1/LigaHub. Sin force, rebase ni historial reescrito.
Se verifica rev-parse HEAD contra ls-remote origin refs/heads/main antes de entregar.

Queda completado el alcance oficial de esta fase, no el proyecto global. Se
conservan extras funcionales, pero siete componentes/cinco CRUD/cinco PDFs,
actas completas, sanciones, clasificación oficial, fichajes y el inventario
administrativo docente siguen fuera de esta adaptación. No se avanza al Sprint 7.

### Cumplimiento oficial del Sprint 6 actualizado

| Nº | Requisito oficial | Estado | Evidencia |
| --- | --- | --- | --- |
| 1 | Tres clases Livewire nuevas. | COMPLETADO | Cuatro clases reales incorporadas en Sprint 6; ninguna duplicada en esta adaptación. |
| 2 | Cuatro clases Livewire acumuladas. | COMPLETADO | Cinco, incluido FixtureCalendar del Sprint 5. |
| 3 | Dos CRUD completos. | COMPLETADO | Tres: CompetitionManager, TeamManager y PlayerManager; altas/consulta/edición/retirada probadas. |
| 4 | Componentes de vista integrados. | COMPLETADO | input, label, select, date, checkbox y textarea usados realmente. |
| 5 | Validación. | COMPLETADO | FormRequest, reglas compartidas, servicios y validFilters; inventario global revisado. |
| 6 | Autorización. | COMPLETADO | Cinco policies, Gate en acciones y descargas, asignaciones y propiedades Locked. |
| 7 | Estados de carga. | COMPLETADO | wire:loading/disabled; loader y botón deshabilitado comprobados en Herd. |
| 8 | Mensajes de error. | COMPLETADO | Errores junto al campo y resúmenes es/en; sin éxito obsoleto tras fallo. |
| 9 | Dos PDF. | COMPLETADO | Tres tipos conservados, seis descargas reales es/en. |
| 10 | Un PDF complejo. | COMPLETADO | Informe general con resumen, actividad, resultados, goles y disciplina. |
| 11 | Datos reales en los informes. | COMPLETADO | Consultas Eloquent y servicios de temporada, pruebas exactas y aislamiento. |
| 12 | Español preparado. | COMPLETADO | Predeterminado es, catálogos y selector funcional. |
| 13 | Inglés preparado. | COMPLETADO | Selección en sesión, recarga/navegación/hidratación y PDFs comprobados. |
| 14 | Textos terminados trasladados a traducciones. | COMPLETADO | 321 claves por JSON más catálogos PHP; alcance bilingüe delimitado expresamente. |
| 15 | Auditoría de formularios de más de dos campos. | COMPLETADO | Tabla de 16 entradas con campos, servidor, autorización, pruebas y correcciones. |
| 16 | Pruebas de componentes. | COMPLETADO | Tests Livewire anteriores más hidratación es/en; pantallas reales. |
| 17 | Pruebas CRUD. | COMPLETADO | Tres ciclos completos, persistencia, histórico y validación. |
| 18 | Pruebas de autorización. | COMPLETADO | Roles, asignaciones, revocaciones, IDs manipulados y descargas. |
| 19 | Pruebas PDF. | COMPLETADO | PDF real, cabeceras, filtros, datos y seis casos es/en; diez páginas inspeccionadas. |
| 20 | Pruebas de traducciones. | COMPLETADO | TranslationsTest: selección, rechazo, contexto, Livewire, datos y catálogos equivalentes. |
| 21 | Commits creados. | COMPLETADO | Dos bloques funcionales y un cierre; no se duplican los nueve anteriores. |
| 22 | Push a GitHub. | COMPLETADO | Push ordinario a main; hash local/remoto contrastado y comunicado al entregar. |
