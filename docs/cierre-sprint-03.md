# Cierre y correcciones docentes del Sprint 3

Fecha de trabajo: 30/11/2026. Se contrasta el enunciado facilitado por el usuario
de la evaluación formativa del 16/11/2026 con la raíz activa de LigaHub.

## Punto de partida y alcance

- Raíz: `C:\Users\javi\Herd\LigaHub`, rama main, remoto
  `https://github.com/JavierHernandez1/LigaHub`.
- Commit inicial: `025700d`. Había nueve commits locales pendientes de publicar.
  La publicación de main incluye sus antecedentes; no se reescribe el historial.
- Pruebas iniciales ejecutadas: **81 aprobadas y 612 aserciones**. Las 44 pruebas
  y 160 aserciones del enunciado corresponden a una revisión anterior.
- Se conservan el diseño y los avances existentes de otros sprints. Este trabajo
  no desarrolla nuevas funcionalidades de los Sprints 4 o 5.
- El directorio output/ de la auditoría anterior se conserva sin incorporar al commit.

## Correcciones bloqueantes

### FixturePolicy en una operación real

La operación ya existía y no se ha duplicado:

1. `GET /fixtures/{fixture}/squads`, nombre `fixtures.squads`, dentro del grupo auth
   de [web.php](../routes/web.php).
2. Laravel resuelve el Fixture por route model binding.
3. [FixtureController::squads](../app/Http/Controllers/FixtureController.php)
   ejecuta `Gate::authorize('viewSquads', $fixture)` antes de consultar plantillas.
4. [FixturePolicy::viewSquads](../app/Policies/FixturePolicy.php) permite admin y
   organizer, al árbitro asignado y al responsable de un equipo participante.
   Fan y el árbitro ajeno reciben 403. Sin sesión se redirige al login.
5. El botón **Consultar plantillas** en la ficha usa @can; ocultarlo no sustituye
   la comprobación de servidor. Escribir la URL o manipular parámetros no concede permiso.

Las pruebas nuevas realizan peticiones HTTP sobre esa ruta. Cubren 200 para
árbitro asignado, organizador y admin; 403 para fan, árbitro reasignado y responsable
ajeno; login para invitado, 404 para un ID inexistente y limitación de la consulta
al equipo asignado. No se modifican las reglas de las policies para aprobarlas.

### Componente de fecha en un formulario funcional

El calendario [FixtureCalendar](../app/Livewire/FixtureCalendar.php), incluido en
`GET /fixtures`, ya reutiliza dos veces
[x-forms.date](../resources/views/components/forms/date.blade.php), en los campos
Desde y Hasta de [su vista](../resources/views/livewire/fixture-calendar.blade.php).
El componente de fecha delega en el input existente; no se crea otro componente.

El GET se valida con [FixtureFiltersRequest](../app/Http/Requests/FixtureFiltersRequest.php).
Livewire comparte sus reglas. FixtureQueries aplica scheduledBetween y devuelve
solo los encuentros del rango, con límites inclusivos de 00:00:00 y 23:59:59.
Ambas fechas son opcionales; Hasta no puede ser anterior a Desde.

**Fallo encontrado y corregido:** al retornar de un GET inválido se conservaban
los atributos visuales old() del input, pero el estado del componente se iniciaba
vacío y borraba los errores. mount ahora recupera los valores anteriores de forma
segura y vuelve a validarlos. Se muestran el mensaje junto al campo y los atributos
aria-invalid y aria-describedby. Request y Livewire comparten mensajes de fecha
en español. Una prueba HTTP reproduce el fallo y verifica su corrección.

## Pest y seguridad del registro

Se instala Pest 4.7.8 y su plugin Laravel 4.1.0, compatibles con PHP 8.3. El
runner exige PHPUnit 12.5.33, frente al 12.5.38 previo. Se conserva PHPUnit y
todas las pruebas de clases anteriores. No se instala Pest 5, que requiere otro
entorno de ejecución.

Composer detectó avisos de seguridad en dependencias transitivas del bloqueo
anterior. Se aplicaron únicamente parches compatibles: http-foundation y
serializer a 7.4.25, http-kernel, mailer y routing a 7.4.24, y webauthn-lib a
5.3.17. `composer audit` termina sin avisos. Laravel 13.40.0, Fortify 1.41.0 y
Livewire 4.4.9 no cambian de versión; no se realiza una actualización de framework.

`tests/Pest.php` aplica TestCase y RefreshDatabase únicamente a
`tests/Feature/SprintThree`. No altera la preparación del resto de pruebas.
La base de tests sigue forzada a SQLite en memoria en phpunit.xml.

Las nuevas pruebas de registro manipulan role con admin, organizer, referee,
coach y player y comprueban que se crea fan, que no se acepta verificación de
email por inyección y que admin sigue denegado. Se conserva Fortify, el hash de
la contraseña y las pruebas originales de registro.

## Una sola raíz

Se compararon los 82 archivos versionados de la copia interior: 47 eran
idénticos y 35 diferían; ninguno existía solo en ella. No había cambios
versionados locales en esa copia. Incluía además un .env, SQLite y vendor propios.

Para no perder diferencias históricas ni datos ignorados, se archivó completa en
`C:\Users\javi\Documents\LigaHub-archivo-2026-11-30`, fuera del repositorio. Sus
82 archivos se retiran del árbol activo; sus versiones siguen en el historial Git.
No se eliminan ni se publican su .env, su base local o sus dependencias.

La raíz exterior conserva artisan, composer.json, package.json, composer.lock,
package-lock.json y .git. README identifica dónde ejecutar comandos y cómo generar
un ZIP mediante git archive sin una segunda raíz.

## CompetitionPolicy y seguimiento del dominio

Se mantiene el ámbito compartido implementado: no hay tabla de organizaciones,
owner_id ni asignaciones de organizadores a competiciones. El texto organizer
no es una FK de autorización. Admin y organizer gestionan las competiciones del
mismo ámbito, y solo admin puede retirarlas. Las pruebas anteriores se conservan.
La gestión de organizaciones independientes necesitaría una decisión funcional
y aislamiento propio; no se inventa una relación en esta corrección.

| Aspecto | Estado real y límite |
| --- | --- |
| CHECK de partidos | Conservado; se comprueba por SQL directo en DatabaseModelTest. No se reintroduce Blueprint::check. |
| Afiliación por temporada | player_team mantiene temporada, dorsal, posición, alta, baja y capitanía. Jugador + temporada es único. |
| Fichajes | La baja y el cambio en otra temporada están modelados. No hay un módulo de traspasos dentro de la misma temporada; la unicidad actual lo limita. |
| Fuente del marcador | El marcador oficial se registra en Fixture; no se calcula sumando eventos de un acta parcial. No se cambia ese criterio ni los datos existentes. |
| Equipos retirados | homeTeam, awayTeam y relaciones del acta conservan el histórico con withTrashed. Nuevas asignaciones a retirados se rechazan. |

Estos límites no desaparecen porque pase la suite. No se declaran completos
fichajes, actas, clasificación o estadísticas que este cierre no desarrolla.

## Defensa en PhpStorm y navegador

1. Abre la raíz activa en PhpStorm. En una instalación existente ejecuta
   `composer install`, `npm ci`, `php artisan migrate`,
   `php artisan ligahub:prepare-demo` y `npm run build`. No regeneres APP_KEY ni
   reconstruyas la base personal. Herd debe servir `http://ligahub.test`.
2. Las cuentas demo locales usan password. Entra como `referee@ligahub.test`,
   abre **Partidos**, marca **Mis partidos asignados**, abre uno y pulsa
   **Consultar plantillas**. Anota la URL concreta, sin asumir un ID fijo.
3. Cierra sesión, entra como `fan@ligahub.test` y abre exactamente esa URL:
   debe responder 403. El detalle del partido sigue siendo consultable.
4. Como `organizer@ligahub.test`, la misma operación está permitida.
5. Enseña web.php, FixtureController::squads y FixturePolicy::viewSquads:
   auth identifica al usuario y Gate aplica la policy del Fixture enlazado.
6. En **Partidos**, usa Desde y Hasta con la fecha de un encuentro existente.
   Deben cambiar los resultados. Invierte las fechas para enseñar el error y
   que ambos valores se conservan. Enseña el Blade, el componente date, el
   FormRequest y scheduledBetween. Limpiar restablece el listado.
7. Ejecuta `php artisan test tests/Feature/SprintThree` para reproducir estas
   evidencias, y `php artisan test` para comprobar también las pruebas anteriores.

## Registro de verificación

Verificaciones ejecutadas sobre el árbol final del cierre:

| Comprobación | Resultado |
| --- | --- |
| Suite inicial | 81 pruebas y 612 aserciones aprobadas. |
| Pest dirigido, tests/Feature/SprintThree | 23 casos y 113 aserciones aprobadas. |
| php artisan test --coverage --min=85 --compact --do-not-cache-result | **104 pruebas, 725 aserciones, cobertura de líneas 93,0 %**, con Xdebug. |
| Laravel Pint | Aprobado en los dos PHP modificados, tests/Pest.php y los tres archivos Pest nuevos. |
| php artisan route:list | 29 rutas de aplicación, nueve del módulo fixtures. No se han añadido rutas en este cierre. |
| npm run build | Aprobado, Vite 8.3.5. Compilados ignorados por Git. |
| composer audit | Sin avisos de vulnerabilidad conocidos en el momento de la comprobación. |
| migrate:fresh --seed aislado | Aprobado en un archivo SQLite nuevo bajo TEMP, nunca sobre la base personal. Se ejecutan las diez migraciones. |
| Datos de la base temporal | Seis cuentas con sus seis roles y hash de password verificado; cuatro equipos, 24 jugadores, 24 afiliaciones y cuatro partidos. PRAGMA foreign_key_check devuelve cero infracciones. |
| Navegador Chrome con Playwright, Herd | /fixtures/1/squads permite referee y organizer (200), deniega fan (403), invitado termina en /login. Fan consulta el detalle (200) sin botón de plantillas. El ID 1 es evidencia de esta instalación, no una dependencia del código ni de los tests. |
| Formulario GET sin JavaScript | Filtrar el 12/09/2026 reduce cuatro partidos a dos. El rango 13/09/2026 a 12/09/2026 conserva ambos valores, aria-invalid y el mensaje de error. |
| Formulario Livewire con JavaScript | Filtrar Desde 19/09/2026 reduce cuatro partidos a dos. Hasta 18/09/2026 muestra el error. Limpiar recupera los cuatro y elimina valores y error. Sin errores JavaScript en esta comprobación. |
| Vista móvil y escritorio | Capturas de la operación permitida y de validación a 1440 px y 390 px. El formulario móvil no desborda horizontalmente. |

Las capturas de verificación se guardan en
`%TEMP%/ligahub-cierre-sprint3`, fuera del repositorio. La prueba HTTP del error
no depende de esas capturas ni de los datos personales. No se publican bases de
pruebas, cachés ni mensajes de correo locales.

### Archivos del cierre

- Nuevos: `tests/Pest.php`, los tres tests en `tests/Feature/SprintThree/` y
  este documento.
- Modificados: `app/Livewire/FixtureCalendar.php`,
  `app/Http/Requests/FixtureFiltersRequest.php`, `composer.json`, `composer.lock`,
  `.gitignore`, `README.md` y `docs/sprints-02-03.md`.
- Retirados del árbol activo: los 82 archivos versionados de la copia histórica
  `LigaHub/`, archivada íntegramente fuera del repositorio.
- Rutas, controladores, policies, migraciones y vistas funcionales existentes:
  conservados; se verifican y referencian, no se presentan como creaciones nuevas.

### Matriz de la evaluación

| Nº | Requisito del encargo | Estado | Evidencia |
| --- | --- | --- | --- |
| 1 | Analizar el estado real y preservar el trabajo | COMPLETADO | Baseline 81/612, raíz y versiones contrastadas, nueve commits previos conservados. |
| 2 | Aplicar FixturePolicy en un flujo real | COMPLETADO | web.php, FixtureController::squads y FixturePolicy::viewSquads; operación existente comprobada en navegador. |
| 3 | Pruebas HTTP Pest de permisos | COMPLETADO | FixturePolicyHttpTest: misma operación, roles, asignación, URL directa, 403, login y 404. |
| 4 | Reutilizar fecha en formulario operativo | COMPLETADO | fixture-calendar.blade.php usa x-forms.date; FixtureFiltersRequest, FixtureQueries y scheduledBetween. Corregida recuperación del error GET. |
| 5 | Pruebas reales de fechas | COMPLETADO | CalendarDateFilterTest: validación, efecto, límites inclusivos, opciones, old(), errores y autorización. |
| 6 | Retirar duplicación sin perder datos | COMPLETADO | Archivo externo íntegro, 82 bajas versionadas, README y .gitignore; solo queda una raíz activa. |
| 7 | Aclarar CompetitionPolicy | COMPLETADO | Alcance organizativo compartido documentado; no se inventa propiedad multiempresa ni se cambia la policy. |
| 8 | Preservar seguridad del registro | COMPLETADO | RegistrationRoleInjectionTest y RegistrationSecurityTest; cinco roles inyectados siguen produciendo fan. Se conservan seis roles reales, no Spatie. |
| 9 | Revisar integridad y límites del dominio | COMPLETADO | DatabaseModelTest, relaciones con withTrashed y sección de seguimiento. Transferencias y actas completas no se declaran resueltas. |
| 10 | Verificación completa | COMPLETADO | 104/725, cobertura 93,0 %, build, Pint, rutas y reconstrucción temporal aprobados. |
| 11 | Guía para la defensa | COMPLETADO | Sección Defensa en PhpStorm y navegador, con cuentas demo, archivos, misma URL y comandos. |
| 12 | Commit específico y publicación | COMPLETADO | Commit correctivo 75e5308 publicado en origin/main; hash completo local y remoto contrastado con git ls-remote. |
| 13 | Informe y evidencias finales | COMPLETADO | Este documento, README y resumen final con resultado Git. |

El registro de publicación se añade después de comprobar el primer push, en un
segundo commit exclusivamente documental. El hash del cierre documental y su
verificación remota se comunican en la respuesta final.

## Publicación

Mensaje exigido: `fix: aplicar correcciones del profesor y cerrar Sprint 3`.
Rama main, remoto origin. Solo se añade lo relacionado con este cierre.

**Publicación verificada el 30/11/2026:** el commit correctivo
`75e530806a6c265abcb2cb6e1f9fd694499e4d9f` se publicó mediante push ordinario,
sin force, en `https://github.com/JavierHernandez1/LigaHub`, rama main.
`git rev-parse HEAD` y `git ls-remote origin refs/heads/main` devolvieron ese
mismo hash después del primer push. También quedaron publicados los nueve
commits antecedentes que estaban pendientes, sin reescribirlos.

```bash
git status --short --branch
git diff --cached --check
git commit -m "fix: aplicar correcciones del profesor y cerrar Sprint 3"
git push origin main
git rev-parse HEAD
git ls-remote origin refs/heads/main
```

Los dos últimos comandos deben devolver el mismo hash. output/ permanece fuera
del commit porque pertenecía a una auditoría anterior y no a estas correcciones.
