# Correcciones de los Sprints 02 y 3

> Registro histórico de verificaciones anteriores. La guía vigente para la
> evaluación del 16/11/2026 y el cierre del 30/11/2026 está en
> [cierre-sprint-03.md](cierre-sprint-03.md). Las cantidades, permisos y la
> duplicación descritos abajo corresponden al estado de aquella revisión,
> no sustituyen al estado actual.

## Punto de partida

La raíz `C:\Users\javi\Herd\LigaHub` estaba en `d2400c5` y pasaba 44 pruebas con 160 aserciones. Ya existían el modelo, Fortify, el CRUD de competiciones y dos policies. En la raíz faltaban ambos `CHECK` y sus pruebas negativas. La carpeta interna sí conserva `Blueprint::check` en las líneas 101-102 de la migración antigua. La observación aparece en las páginas impresas 12 y 13 de la evaluación del 30/10/2026. La copia exacta que ejecutó el profesor queda sin identificar.

La vista genérica de portada, las tarjetas sin navegación, la validación estática del registro, la ausencia de vistas de recuperación y la falta de conexión HTTP de `FixturePolicy` limitaban el flujo comprobable. La auditoría del código también detectó opciones, etiquetas y errores de formularios mal integrados. El PDF exige las correcciones de datos y la defensa individual. El objetivo del 85 % procede de la planificación del proyecto.

## Evidencias del Sprint 02

| Corrección | Implementación | Prueba |
| --- | --- | --- |
| `Blueprint::check` inexistente | [Migración correctora](../database/migrations/2026_11_14_000001_enforce_fixture_integrity.php). Reconstruye la tabla SQLite en una transacción, conserva datos, índices, claves y secuencia y comprueba `foreign_key_check`. Identifica filas incompatibles antes de reconstruir. | `DatabaseModelTest` escribe directamente en SQLite. Comprueba el nombre exacto del CHECK en inserciones y actualizaciones, ambas direcciones de marcador incompleto, dos nulos, 2-1 y 0-0. |
| Reconstrucción, siembra y rollback | Ocho migraciones ejecutadas desde cero en SQLite desechable. Rollback de la correctora y rollback completo por lotes, con reaplicación y segunda siembra. | También se actualizó una base con el esquema anterior ya poblada. Las filas de partidos y eventos, índices, claves y secuencia coincidieron tras aplicar, revertir y reaplicar. |
| Equipo y jugador del evento | [Modelo MatchEvent](../app/Models/MatchEvent.php), [scope de afiliación](../app/Models/PlayerTeam.php) y [factory](../database/factories/MatchEventFactory.php). | Alta de eventos locales y visitantes, reutilización de afiliación, rechazo de equipo ajeno, jugador incorrecto, temporada distinta y alta/baja fuera de fecha. |
| Historial de fichajes | Un equipo por jugador y temporada, con actualización de la afiliación filtrada por temporada. | Restricción de unicidad y modificación de dorsal y posición que conserva la afiliación de otra temporada. |
| Acta y resultado | Resultado oficial independiente, con tres goles de un 2-1 coherente en la demo. | La siembra compara goles por equipo con el resultado. Borrar un evento de un acta parcial conserva el marcador. El borrado físico del partido mantiene la cascada. |
| Consulta histórica | [Fixture](../app/Models/Fixture.php) añade `withTrashed()` a ambos equipos. | Lectura directa y precarga de los dos equipos retirados. Los formularios rechazan nuevas asignaciones a un equipo retirado. |

## Sprint 3

`routes/web.php` agrupa enlaces públicos y autenticados. `CompetitionPolicy` autoriza el CRUD de competiciones. `FixturePolicy` protege listado, detalle, plantillas y gestión de partidos. Los permisos son globales por rol. La versión actual carece de asignaciones de usuarios a equipos, competiciones o arbitrajes.

| Operación | admin | organizer | coach | referee | fan |
| --- | --- | --- | --- | --- | --- |
| Entrar a administración | Sí | — | — | — | — |
| Consultar competiciones y partidos | Sí | Sí | Sí | Sí | Sí |
| Crear y editar competiciones | Sí | Sí | — | — | — |
| Retirar competiciones | Sí | — | — | — | — |
| Crear y editar partidos | Sí | Sí | — | Sí | — |
| Retirar partidos | Sí | Sí | — | — | — |
| Consultar plantillas del encuentro | Sí | Sí | Sí | Sí | — |

- **Autenticación.** Las rutas de Fortify siguen a cargo del paquete. Se verificó login real con redirección a la página solicitada, bloqueo al sexto intento, la cookie de recordar sesión, logout por POST, formularios de recuperación, notificación simulada, token inválido y token consumido.
- **FormRequest.** Login tiene tres campos, registro cuatro, cambio mediante enlace de recuperación tres visibles y token, competiciones cinco y partidos nueve. Registro y recuperación pasan por `ValidateFortifyForms`, que resuelve y ejecuta sus FormRequests antes del controlador de Fortify. Login usa el propio request del paquete extendido y vinculado en el contenedor. Las escrituras de competiciones y partidos aplican validación y autorización en sus FormRequests. Solicitar un enlace, confirmar la contraseña y cerrar sesión tienen un campo, un campo y cero campos respectivamente.
- **Componentes.** Los componentes Blade muestran etiquetas, opciones, errores accesibles y valores anteriores o de edición. Login reutiliza el checkbox y partidos incorpora el componente de fecha. Las contraseñas se muestran vacías. El flujo de competiciones se comprobó en HTTP y con Chrome/Playwright a 390 y 1366 px, incluyendo fallo de slug duplicado, conservación de tipo seleccionado y guardado tras corregirlo.

## Verificación reproducible

Se comprobó con PHP CLI 8.3.26 de Laragon, SQLite 3.40.0, PHPUnit 12.5.38, Xdebug 3.5.0 y Node 24.13.0. Las 60 pruebas y 371 aserciones pasaron también con PHP 8.4.16 de Herd. `composer check-platform-reqs` validó las dependencias instaladas. `php artisan route:list -v` mostró 33 rutas. `npm run build` compiló con Vite 8.3.5. El aviso original de `fontaine` se resolvió desactivando el ajuste opcional de optimización de fuentes de respaldo. `php artisan test --filter=DatabaseModelTest` ejecutó 11 pruebas con 70 aserciones. La cobertura de líneas fue 86,4 % sobre `app/`, incluido el código de acciones Fortify todavía inactivas.

Ejemplo para la reconstrucción en una nueva ventana de PowerShell. Cada comando opera sobre el archivo temporal recién creado. Ejecuta cada paso después de que el anterior finalice correctamente.

```powershell
$stamp = [Guid]::NewGuid().ToString()
$env:DB_CONNECTION = 'sqlite'
$env:DB_URL = ''
$env:DB_DATABASE = Join-Path $env:TEMP "ligahub-sprints-$stamp.sqlite"
$env:DB_FOREIGN_KEYS = 'true'
$env:APP_CONFIG_CACHE = Join-Path $env:TEMP "ligahub-config-$stamp.php"
New-Item -ItemType File -Path $env:DB_DATABASE
php artisan migrate:fresh --seed
php artisan migrate:rollback --step=1
php artisan migrate
php artisan migrate:rollback --step=1
php artisan migrate:rollback
php artisan migrate --seed
php artisan test --filter=DatabaseModelTest
```

La comprobación del esquema revisa los dos nombres `fixtures_distinct_teams` y `fixtures_complete_score` en `sqlite_master` y verifica que `PRAGMA foreign_key_check` esté vacío. La siembra contiene 5 usuarios, 1 competición, 1 categoría, 1 temporada, 4 sedes, 4 equipos, 24 jugadores, 24 afiliaciones, 4 partidos y 4 eventos. PHPUnit utiliza su propia base en memoria, incluso si la terminal tiene `DB_DATABASE` definido.

En una segunda base temporal se dejó un marcador incompleto antes de aplicar la corrección. La migración se detuvo con el ID del partido y preservó los cuatro partidos y cuatro eventos. Se corrigió el marcador en esa base y la migración volvió a ejecutarse correctamente.

## Demostración ante el profesor

1. Abre la raíz correcta y la migración correctora. Explica que Blueprint carecía del método y que los dos `CHECK` se aplican en SQLite incluso si se escribe fuera del formulario.
2. Ejecuta `php artisan test --filter=DatabaseModelTest`. Señala los dos tests negativos, el caso de un evento de cada equipo y el rechazo de un jugador ajeno. En el histórico enseña `homeTeam` y `awayTeam` con `withTrashed()`.
3. Entra como `organizer@ligahub.test` con `password`. Ve a Competiciones, intenta usar `ligahub-municipal`, deja el identificador vacío y guarda una competición con nombre distinto. Enseña el valor seleccionado que conserva Blade y el identificador generado por FormRequest.
4. Entra como entrenador y visita el acta y las plantillas del primer partido. Entra como aficionado y comprueba que la ruta de plantillas responde con 403. Entra como admin y abre `/admin`.
5. Presenta el diagrama actualizado, la matriz de roles, el resultado del build, el listado de rutas, la reconstrucción en SQLite temporal y la salida de la suite con cobertura.

**Pendiente manual.** Registrar **LigaHub** en el inventario docente. El Excel no está disponible para esta revisión. Quedan fuera del alcance de estos sprints la gestión completa de actas, plantillas, equipos, jugadores, temporadas, categorías y sedes, las inscripciones independientes, la API, las clasificaciones y estadísticas. Las otras tres policies y cualquier restricción por propiedad o asignación quedan pendientes de contrastar con la rúbrica.
