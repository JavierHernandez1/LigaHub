# Cierre docente del Sprint 4

Trabajo iniciado el 30/11/2026 sobre main, commit 72383ec, raíz
C:\Users\javi\Herd\LigaHub. Solo output/ estaba sin versionar; se conserva aparte.
La referencia docente del 23/11/2026 era anterior: la suite actual empieza en
104 pruebas y 725 aserciones aprobadas. Laravel 13.40.0, PHP 8.3.26, Pest 4.7.8.

## Alcance y decisiones iniciales

- Sprint 3 conservado: policy real, fechas, registro seguro y raíz única.
- Ya existían cinco policies, diez scopes y dos comandos auxiliares
  (prepare-demo y recover-mail). No había invocaciones Artisan::call web.
- Se añaden cuatro operaciones de dominio, sin simular partidos ni sanciones.
- No existe entidad Jornada ni estado de cierre de jornada: se implementa una
  revisión de aptitud para cierre, de solo lectura y con salida de error si no
  está lista. No se inventa una persistencia de cierre.
- Hay tarjetas en MatchEvent pero no un reglamento de sanciones: el informe
  disciplinario muestra solo tarjetas registradas, sin suspensiones automáticas.
- Season ya tiene estado completed: finalizar usa ese estado, sin borrar datos,
  sin soft delete y sin un supuesto archivo inmutable que no existe.
- Se acredita activeOn de Competition y forFixture de PlayerTeam; se añaden
  withSeasonActivity de Team y withSeasonDiscipline de Player.
- No hay reglas de puntos/desempates documentadas: no se inventa clasificación.
- Se conservan las funcionalidades existentes del Sprint 5; no se amplían.

## Registro de avance

Implementación dirigida comprobada: 38 casos de comandos, 30 casos HTTP y seis
casos de scopes. La suite final pasa con 178 pruebas, 1.061 aserciones y 94,2 %
de cobertura. No se modifican las cinco policies.
PENDIENTE: inventario docente, comprobación administrativa manual del alumno;
no se dispone de acceso ni evidencia de que esté registrado.

## Cambios y ejecución real

Cuatro clases nuevas en app/Console/Commands, detectadas automáticamente por Laravel:

| Clase y firma | Operación | Persistencia y errores |
| --- | --- | --- |
| ReviewMatchday: ligahub:review-matchday {season} {matchday} | Revisión de aptitud para cierre de la jornada exacta. | Solo lectura. Éxito si todos están finalizados con ambos marcadores o cancelados. Error si vacía, pendiente o con marcador incompleto. |
| DisciplineSummary: ligahub:discipline-summary {season} | Totales de amarillas, rojas, tarjetas sin jugador y hasta 20 jugadores con tarjetas, ordenados por rojas y amarillas. | Solo actas registradas de partidos finalizados no retirados. No representa una sanción ni un reglamento disciplinario completo. |
| ActivitySummary: ligahub:activity-summary {season} | Participantes, afiliaciones, estados de partidos y árbitros distintos. | Solo lectura, con cero para temporadas vacías y aislamiento por ID de temporada. |
| CompleteSeason: ligahub:complete-season {season} | Finalización administrativa de temporada. | Solo status pasa a completed. Exige active, fin anterior a hoy, partidos y ninguno pendiente o completed sin marcador. La repetición no cambia updated_at ni crea registros. |

Seis comandos propios en total, incluidos los dos auxiliares anteriores; no se
cuenta inspire. Los cuatro nuevos aceptan enteros positivos y rechazan recursos
retirados. La jornada admite de 1 a 65535. No hay opciones propias ni nombres de
comando proporcionados por el usuario. 0 es éxito y 1 es error de negocio/validación.
La falta de argumentos la rechaza Symfony Console antes del handle.

### Servicios y ámbito

SeasonReports concentra las tres consultas, la resolución de temporada válida y
la validación compartida de argumentos CLI. Los agregados se calculan en SQL;
no se carga la base completa para contarlos. El informe detallado se limita a 20
jugadores. Los equipos y jugadores retirados se incluyen expresamente al consultar
histórico. Las afiliaciones no se interpretan como plantilla actual de otra temporada.

SeasonFinalization usa DB::transaction y bloquea la fila de temporada antes de
validar y cambiar estado. SQLite serializa escrituras; no hay una tabla nueva de
archivo. Finalizar no congela todas las correcciones históricas: la política de
inmutabilidad completa no existe y queda fuera de este encargo.

FixtureQueries, FixtureScheduling y SquadManagement se conservan con sus
responsabilidades. No se duplica su lógica de programación o plantillas.

CompetitionPolicy sigue autorizando update para admin/organizer dentro del único
ámbito compartido ya documentado. No se inventan organizadores independientes.
Las rutas nuevas usan ese permiso existente, no conceden privilegios nuevos.
Desde CLI se presupone acceso operativo al servidor; no existe una sesión web
en Artisan. CompleteSeason no está expuesto como una acción web.

### Dos invocaciones web

En routes/web.php, bajo auth y scopeBindings:

| Método | Ruta | Nombre / acción |
| --- | --- | --- |
| GET | /competitions/{competition}/seasons/{season}/operations | competitions.seasons.operations.show, formulario autorizado con Gate |
| POST | /competitions/{competition}/seasons/{season}/operations/activity | competitions.seasons.operations.activity, activity-summary |
| POST | /competitions/{competition}/seasons/{season}/operations/review-matchday | competitions.seasons.operations.review, review-matchday |

SeasonOperationRequest comprueba el permiso update antes de validar matchday;
la jornada debe existir en la temporada de la ruta. El binding anidado devuelve
404 si la temporada no pertenece a la competición. Un fan obtiene 403 y un
invitado va al login. No existe una ruta genérica que ejecute cualquier comando.

SeasonOperationController contiene Artisan::call en su método privado run.
activity y review fijan nombres literales y construyen los parámetros a partir
del binding y de los datos validados; command o season del payload no los cambian.
BufferedOutput captura la salida; el código distinto de cero da HTTP 422, sin
resultado de éxito. Las excepciones se registran en servidor y el navegador recibe
un error genérico, sin credenciales ni detalles internos. Las dos operaciones son
consultas; el snapshot de dominio no cambia en éxito ni en error.

La vista seasons/operations.blade.php usa POST, @csrf, app-layout y los componentes
de formulario existentes. competitions/show.blade.php enlaza a Operaciones solo
bajo @can. Ocultar ese enlace no sustituye la autorización del servidor.
La validación redirige expresamente al GET de Operaciones: evita un error 405 al
corregir un formulario después de un resultado POST. Se conserva la jornada y su
error accesible; también se conserva el valor ante un rechazo de negocio.

## Auditoría de los scopes

| Scope original | Clasificación | Motivo |
| --- | --- | --- |
| Competition::ofType | Simple | Igualdad sobre un campo. |
| Competition::activeOn | Complejo acreditado | Existencia de temporadas relacionadas, estado y límites de fecha inclusivos. |
| Fixture::involvingTeam | Simple combinado | OR agrupado local/visitante; no agrega ni cruza relaciones. |
| Fixture::scheduledBetween | Simple combinado | Dos límites opcionales de fecha. |
| Fixture::withStatus | Simple | Igualdad de estado. |
| Fixture::assignedTo | Simple | Igualdad de referee_id. |
| PlayerTeam::forFixture | Complejo reforzado | Participantes, temporada, fecha del encuentro y vigencia de la afiliación. |
| Season::activeOn | Simple combinado, auxiliar | Estado y límites de la misma fila, reutilizado por Competition. |
| Team::managedBy | Complejo relacional existente | whereHas de coaches con usuario y rol; se conserva y se prueba su composición. |
| User::withRole | Simple | Igualdad de rol propio, no Spatie. |

Hay doce scopes en total tras añadir dos. La evidencia principal se centra en
cuatro consultas, no en inflar el número de filtros:

1. Competition::activeOn compone whereHas + Season::activeOn, devuelve una vez cada
   competición aunque tenga dos temporadas vigentes y se combina con ofType.
2. PlayerTeam::forFixture conserva altas/bajas inclusivas y permite consultar la
   afiliación histórica aunque el jugador cambie de equipo en otra temporada.
   Ahora también exige que team_id sea uno de los dos participantes; no basta con
   que el equipo tenga jugadores inscritos en la temporada.
3. Team::withSeasonActivity agrupa tres OR de relaciones para seleccionar equipos
   participantes y usa cinco subconsultas withCount: afiliaciones, partidos
   finalizados local/visitante y pendientes local/visitante. No cuenta cancelados
   como pendientes ni partidos retirados como actividad. Los withCount separados
   evitan multiplicar eventos o jugadores con un join. La prueba acredita una
   sola consulta y composición con managedBy.
4. Player::withSeasonDiscipline limita afiliaciones por temporada y agrega eventos
   con withCount + whereHas de Fixture por temporada y estado completed. Amarillas
   y rojas no se mezclan con goles ni con actas pendientes o partidos retirados.
   Los ceros de jugadores sin incidencias y el cambio de equipo entre temporadas
   tienen comprobación exacta.

No hay clasificación completa porque no se han definido puntuación ni desempates.
No se calcula el marcador a partir de eventos incompletos. Disciplina significa
tarjetas registradas, no sanciones, y puede estar incompleta si el acta lo está.
Solo se verifica SQLite, motor declarado del proyecto; la migración de integridad
preexistente es específica de ese motor. No se afirma soporte MySQL del proyecto.

## Pruebas y archivos

- BusinessCommandsTest: salida y códigos reales, snapshots de tablas de dominio,
  repetición, errores de argumentos, condiciones de cierre, recursos retirados y
  conservación de otros partidos/temporadas. Solo CompleteSeason escribe estado.
- CommandOperationsHttpTest: integración real de ambos comandos; spies que prueban
  nombres/parámetros exactos, cero llamadas cuando falla auth/validación, relación
  padre-hijo, errores 422 y excepciones sin fuga de información.
- ComplexScopesTest: dos competiciones/temporadas, local y visitante, afiliaciones
  antes/después del partido, fechas límite, cambio de equipo entre temporadas,
  tarjetas reales, ceros, retirados, resultados vacíos y ausencia de duplicados.
- Support.php solo comparte snapshots de test; tests/Pest.php aplica RefreshDatabase
  al nuevo directorio sin alterar las clases PHPUnit antiguas.

Archivos nuevos: cuatro comandos, Services/SeasonReports.php,
Services/SeasonFinalization.php, Http/Controllers/SeasonOperationController.php,
Http/Requests/SeasonOperationRequest.php, resources/views/seasons/operations.blade.php,
los tres tests Pest y Support.php en tests/Feature/SprintFour, y este informe.
Modificados: Models/Team.php, Player.php y PlayerTeam.php, routes/web.php,
resources/views/competitions/show.blade.php, tests/Pest.php, README.md y sprint-04.md.
No se eliminan archivos, no se cambian dependencias, migraciones ni policies.
La raíz duplicada sigue retirada; no se vuelve a tocar el archivo histórico.

## Guía de defensa

### Preparación

Abre C:\Users\javi\Herd\LigaHub en PhpStorm. En una instalación existente conserva
.env, APP_KEY y la base SQLite: composer install, npm ci, php artisan migrate,
php artisan ligahub:prepare-demo, npm run build. Abre http://ligahub.test con Herd.
Las cuentas demo nuevas usan password; la preparación conserva contraseñas ya
existentes. No ejecutes migrate:fresh ni complete-season sobre tu base personal.

### 1. Árbitro

Entra con referee@ligahub.test, abre Partidos y marca Mis partidos asignados.
En uno asignado enseña Registrar resultado y Consultar plantillas. Para no cambiar
tu base durante la defensa, reproduce la escritura permitida con
`php artisan test --filter=SprintFourAuthorizationTest`.
En un partido ajeno no debe aparecer Registrar resultado ni permitir plantillas.
El test PATCH real demuestra 403 y marcador intacto aun conociendo el ID.
Señala FixturePolicy::recordResult, RecordResultRequest y
FixtureScheduling::recordResult, que autoriza de nuevo en transacción.

### 2. Entrenador

Entra como coach@ligahub.test, abre Equipos y la plantilla asignada. Copia la URL
de inscripción /teams/{team}/squad/create y cambia el equipo por otro existente:
403. La URL de afiliación de otro equipo bajo el padre incorrecto devuelve 404.
Señala TeamPolicy, PlayerTeamPolicy, scopeBindings en web.php y SquadManagement.
SprintFourAuthorizationTest conserva los POST/PATCH reales permitidos y denegados.

### 3. Dos comandos desde la aplicación

Como organizer@ligahub.test abre Competiciones, una competición y Operaciones junto
a su temporada. Pulsa Generar resumen: muestra actividad de esa temporada. Es
ligahub:activity-summary y no escribe datos. Revisa una jornada finalizada
(jornada 1 en una siembra nueva): éxito con resumen. Revisa una pendiente
(jornada 2): HTTP 422 y mensaje de error, nunca éxito ni cambios de marcador.
Para una jornada inexistente se muestra validación antes de llamar a Artisan.

En PhpStorm señala web.php, SeasonOperationRequest::authorize/rules y
SeasonOperationController::activity/review/run. Explica: auth exige sesión,
la policy permite la operación, el binding exige temporada de esa competición,
y Artisan::call recibe un nombre fijo y parámetros validados. Código 0 muestra
resultado; otro código muestra error. Repite la URL de Operaciones como fan:
403. CommandOperationsHttpTest demuestra que tampoco se ejecuta por POST directo.

### 4. Consulta compleja con dos temporadas

Abre ComplexScopesTest y busca 'counts only recorded cards'. El mismo jugador
está en un equipo en 2025 y otro en 2026. En 2025 tiene dos amarillas y una roja;
en 2026, cero amarillas y una roja. Otro jugador tiene cero incidencias.
Hay tarjetas en un partido pendiente y en otro retirado que deben excluirse.
Ejecuta `php artisan test tests/Feature/SprintFour/ComplexScopesTest.php`.

Señala Player::scopeWithSeasonDiscipline: whereHas selecciona la afiliación de la
temporada; cada withCount cuenta un tipo de tarjeta; el whereHas de fixture
limita temporada, estado y soft deletes. get ejecuta la consulta. SeasonReports
la usa realmente desde DisciplineSummary. No se hace un bucle para contar toda
la base ni un join que multiplique los registros. No son sanciones automáticas.

### 5. Terminal y comandos seguros

```bash
php artisan list ligahub
php artisan help ligahub:review-matchday
php artisan help ligahub:discipline-summary
php artisan help ligahub:activity-summary
php artisan help ligahub:complete-season
php artisan ligahub:activity-summary 1
php artisan ligahub:discipline-summary 1
php artisan ligahub:review-matchday 1 1
php artisan test tests/Feature/SprintFour/BusinessCommandsTest.php
php artisan test tests/Feature/SprintFour/CommandOperationsHttpTest.php
php artisan test tests/Feature/SprintFour/ComplexScopesTest.php
php artisan test tests/Feature/SprintThree
php artisan test --filter=SprintFourAuthorizationTest
php artisan test
```

Sustituye el ID 1 por la temporada real de tu instalación. CompleteSeason se
demuestra con BusinessCommandsTest, que crea la base de pruebas, adelanta el reloj
y verifica el cambio y su repetición. No necesita modificar una temporada real.

## Verificaciones registradas

| Comprobación | Evidencia actual |
| --- | --- |
| Punto de partida | 104 pruebas, 725 aserciones; cierre del Sprint 3 ya publicado en 75e5308 y documentación en 72383ec. |
| Comandos nuevos | 38 casos, 173 aserciones; salida real, snapshots, condiciones de negocio, repetición y aislamiento. |
| HTTP nuevo | 30 casos, 140 aserciones; ambos comandos reales y spies de seguridad/fallos. |
| Scopes nuevos/reforzados | Seis casos, 23 aserciones, datos de dos temporadas/competiciones y cálculos exactos. |
| Total dirigido Sprint 4 | 74 casos Pest, 336 aserciones aprobadas. |
| Suite completa final | 178 pruebas y 1.061 aserciones aprobadas. Incluye las 104 anteriores y los 74 casos nuevos. |
| Cobertura final | 94,2 % de líneas en app, con Xdebug, php artisan test --coverage --min=85 --compact --do-not-cache-result. Umbral del 85 % superado sin exclusiones nuevas. |
| Regresión Sprint 3 dirigida | 23 casos, 113 aserciones aprobadas. |
| Asignación por roles dirigida | SprintFourAuthorizationTest: tres pruebas y 70 aserciones aprobadas. |
| Migraciones y siembra | Las diez migraciones y DatabaseSeeder pasan en un SQLite nuevo bajo TEMP. No se reconstruye la base personal. |
| CLI sobre base temporal | activity-summary 1: 4 equipos, 24 afiliaciones, 4 partidos, 2 finalizados, 2 pendientes, 1 árbitro; discipline-summary: una amarilla registrada. review-matchday 1 1: salida 0; jornada 2 y complete-season de la temporada futura: salida 1, esperada. |
| Ayuda y registro | php artisan list ligahub muestra seis comandos propios; help de los cuatro nuevos y route:list de las tres rutas comprobados. |
| Frontend | npm run build aprobado con Vite 8.3.5. |
| Navegador | Chrome/Playwright sobre Herd: ambas consultas 200, jornada pendiente 422 sin éxito, jornada inexistente vuelve al GET con valor/error; fan 403, invitado al login. Capturas a 1440 y 390 px, sin desbordamiento horizontal en móvil. |
| Formato PHP | Pint ejecutado sobre archivos modificados y nuevos. |

Las capturas se conservan en `%TEMP%/ligahub-cierre-sprint4`, no en Git. La URL
concreta comprobada fue /competitions/1/seasons/1/operations; el código y los tests
no dependen de esos IDs. Ningún comando modificador se ha probado sobre datos reales.
La medición final se ejecutó tras los últimos cambios PHP y Pint. No se han
desactivado validaciones, reducido restricciones ni eliminado pruebas existentes.

## Matriz de cumplimiento

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| Correcciones del Sprint 3 conservadas | COMPLETADO | Regresión 23/113, policies, fechas, registro seguro y documentación vigente. |
| Cinco policies funcionales | COMPLETADO | Competition, Fixture, Team, Player y PlayerTeam conservadas; pruebas anteriores. |
| Autorización por asignación | COMPLETADO | SprintFourAuthorizationTest: árbitro, entrenador y ficha de jugador; sin ampliar permisos. |
| Cuatro comandos propios | COMPLETADO | Cuatro clases de dominio nuevas más dos auxiliares existentes. |
| Dos comandos desde código | COMPLETADO | SeasonOperationController, activity y review mediante Artisan::call. |
| Validación de parámetros | COMPLETADO | SeasonOperationRequest y SeasonReports; entero/rango, existencia y pertenencia. |
| Gestión de errores | COMPLETADO | Código de salida, HTTP 422, sin éxito falso ni excepciones sensibles. |
| Pruebas de salida | COMPLETADO | expectsOutput, expectsTable y códigos de Artisan en BusinessCommandsTest. |
| Pruebas de persistencia | COMPLETADO | Solo Season.status cambia; afiliación, jugador, evento y marcador se conservan. |
| Pruebas de repetición | COMPLETADO | Tres consultas repetidas sin escritura y finalización idempotente. |
| Pruebas de errores | COMPLETADO | Datos inválidos/inexistentes, retirados, pendientes y comandos fallidos. |
| Cuatro scopes complejos | COMPLETADO | activeOn, forFixture, withSeasonActivity y withSeasonDiscipline. |
| Pruebas con dos temporadas | COMPLETADO | ComplexScopesTest y reportes CLI aislados; mismo jugador en distintos equipos. |
| Servicios conservados | COMPLETADO | FixtureQueries, FixtureScheduling y SquadManagement sin cambios. |
| FormRequest y Blade | COMPLETADO | Conservados y reutilizados en la nueva pantalla. |
| Raíz única | COMPLETADO | No existe LigaHub/LigaHub/artisan; se mantiene el archivo externo del Sprint 3. |
| README actualizado | COMPLETADO | Firmas, argumentos, rutas, permisos, consultas, instalación y límites. |
| Guía de defensa | COMPLETADO | Cinco demostraciones y comandos reproducibles descritos arriba. |
| Inventario docente | PENDIENTE | Comprobación administrativa del alumno; no se ha accedido al Excel ni se inventa el alta. |
| Commit específico | COMPLETADO | 1523d3c, con el mensaje exacto solicitado; 22 archivos relacionados con el cierre. |
| Push | COMPLETADO | Primer push ordinario a origin/main comprobado con igualdad de hash local/remoto. |

## Límites y pendientes

- No se ha consultado ni modificado el inventario docente externo.
- No se añaden una entidad de cierre de jornada, sanciones automáticas,
  clasificación oficial, reglamento de desempates ni multiempresa.
- Finalizar una temporada usa completed, no es borrarla ni hacer inmutable todo
  el histórico. El marcador oficial sigue en Fixture, independiente del acta.
- La unicidad jugador/temporada sigue limitando transferencias durante la misma
  temporada. El histórico entre temporadas se prueba; no hay módulo de fichajes completo.
- El Sprint 5 que ya existía permanece, sin ampliarlo en este trabajo. No se
  declara el conjunto del proyecto finalizado ni todos los objetivos finales cubiertos.
- Sin cambios en dependencias, migraciones, secretos, datos personales ni archivos
  ajenos. output/ permanece sin versionar como al inicio.

## Publicación

Commit correctivo publicado el 30/11/2026:
`1523d3c5f87bd2260cd4b9c429114d20afeb35ad`, mensaje
`fix: aplicar correcciones del profesor y cerrar Sprint 4`.
Rama main, remoto https://github.com/JavierHernandez1/LigaHub. El push ordinario,
sin force, avanzó origin/main de 72383ec a 1523d3c. git rev-parse HEAD y
git ls-remote origin refs/heads/main devolvieron el mismo hash completo después
de publicar. Solo se incluyeron los 22 archivos relacionados; no hay bajas.
El árbol versionado quedó sin modificaciones y output/ continuó sin versionar.

Este registro se añade en un segundo commit exclusivamente documental, después
de verificar el primer push. El hash documental final y su comprobación remota
se comunican en el resumen de entrega; no se modifica el código ya validado.
