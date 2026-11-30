# Sprint 4 · Autorización, scopes y servicios

> Este documento describe la implementación inicial. La revisión docente del
> 23/11/2026 se cierra con [cierre-sprint-04.md](cierre-sprint-04.md): cuatro
> comandos de negocio, dos invocaciones web y cuatro scopes complejos acreditados.
> Los filtros directos enumerados aquí se conservan, pero no se contabilizan como
> complejos únicamente por combinar condiciones.

Este sprint desarrolla la autorización por asignación descrita en la propuesta de LigaHub. Aplica cinco policies en rutas web, usa diez scopes en consultas de la aplicación e introduce tres servicios. Los cinco perfiles deportivos son `admin`, `organizer`, `referee`, `coach` y `player`. Se mantiene `fan` para el alta pública sin privilegios.

## Permisos

| Acción | Admin | Organizador | Árbitro | Responsable | Jugador | Fan |
| --- | --- | --- | --- | --- | --- | --- |
| Consultar competiciones y calendario autenticado | Sí | Sí | Sí | Sí | Sí | Sí |
| Crear y editar competiciones | Sí | Sí | — | — | — | — |
| Retirar competiciones | Sí | — | — | — | — | — |
| Programar, asignar árbitro o retirar partidos | Sí | Sí | — | — | — | — |
| Registrar resultado de un partido programado o finalizado | Sí | Sí | Asignado | — | — | — |
| Consultar plantillas en un partido | Ambas | Ambas | Partido asignado | Equipos asignados | — | — |
| Consultar plantilla por equipo | Sí | Sí | — | Equipos asignados | — | — |
| Inscribir un jugador y modificar dorsal, posición, capitanía y baja | Sí | — | — | Equipos asignados | — | — |
| Consultar ficha privada | Sí | — | — | — | Propia | — |
| Asignar responsables y vincular cuentas a fichas | Sí | — | — | — | — | — |

`CompetitionPolicy`, `FixturePolicy`, `TeamPolicy`, `PlayerTeamPolicy` y `PlayerPolicy` autorizan esas acciones. El organizador conserva gestión global de competiciones y programación. Las rutas de afiliación verifican el equipo padre con `scopeBindings`: una afiliación de otro equipo devuelve 404 en esa URL. Si existe bajo su equipo pero la cuenta carece de permiso, devuelve 403. Los servicios vuelven a comprobar la asignación en la transacción cuando registran un resultado o escriben una afiliación.

El resultado oficial sigue siendo independiente del acta. Este sprint ofrece la escritura del marcador, la inscripción inicial y los datos de afiliación. El editor de eventos y la vinculación de cuentas a ámbitos adicionales quedan para sus módulos.

## Los scopes y dónde demostrar su uso

| Scope | Qué consulta | Se llama desde |
| --- | --- | --- |
| `Competition::ofType` | Liga, copa o torneo | Filtro de competiciones |
| `Competition::activeOn` | Competiciones con al menos una temporada vigente | Filtro de competiciones |
| `Season::activeOn` | Estado activo y día dentro de ambos límites inclusivos | Scope de competición |
| `Fixture::involvingTeam` | Equipo local o visitante, agrupado para combinarlo con otros filtros | `FixtureQueries::paginate` |
| `Fixture::scheduledBetween` | Inicio y fin opcionales, incluyendo el primer y último día | `FixtureQueries::paginate` |
| `Fixture::withStatus` | Estado del partido | `FixtureQueries::paginate` |
| `Fixture::assignedTo` | Partidos del árbitro seleccionado | Filtro **Mis partidos asignados** |
| `PlayerTeam::forFixture` | Equipo, temporada, alta y baja en la fecha del partido | Consulta de plantillas y validación del acta |
| `Team::managedBy` | Equipos asociados a una cuenta que tiene rol de responsable | Listados, policies y consulta de plantillas |
| `User::withRole` | Cuentas aptas para una asignación por rol | Formularios de árbitro, responsable y jugador |

Las consultas relacionales iniciales son `Competition::activeOn`, `PlayerTeam::forFixture` y `Team::managedBy`. `involvingTeam` y `scheduledBetween` siguen siendo filtros útiles, pero no acreditan por sí solos la complejidad exigida. El cierre añade agregaciones de actividad y disciplina y pruebas discriminantes. Los scopes modifican la consulta Eloquent. `paginate()`, `get()` o `exists()` ejecutan la consulta contra la base.

## Servicios de aplicación

- `FixtureScheduling` coordina los cambios del partido, las fechas de la temporada, la protección de un acta existente, la traducción del cruce duplicado a un error de formulario y el registro autorizado del marcador.
- `FixtureQueries` compone los scopes del listado y consulta la plantilla vigente de cada equipo permitido.
- `SquadManagement` guarda la ficha nueva y la afiliación en una sola transacción. Una colisión de dorsal revierte el alta. La baja conserva el historial y rechaza fechas que invalidarían un evento ya registrado.

## Demostración

1. Entra como `organizer@ligahub.test` y filtra **Competiciones** por tipo y temporada activa. En **Partidos**, abre la edición y asigna un árbitro.
2. Entra como `referee@ligahub.test`, marca **Mis partidos asignados** y registra un resultado. Abre un partido ajeno y comprueba que la operación está denegada.
3. Entra como `coach@ligahub.test` y abre **Equipos**. La siembra nueva asigna Atlético Centro. Inscribe un jugador, cambia su dorsal y prueba una URL con un equipo ajeno.
4. Entra como `player@ligahub.test` y abre **Mi ficha**. Prueba el ID de otra ficha y comprueba que devuelve 403. El admin puede cambiar la cuenta vinculada desde la ficha.
5. Abre las pruebas `SprintFourAuthorizationTest` y `SprintFourQueriesTest` para enseñar los casos positivos, intentos de acceso horizontal, protección frente a campos extra y composición de filtros.

Las cuentas nuevas usan `password` en desarrollo. Consulta el README para actualizar una base local existente o preparar una siembra limpia en un entorno separado.
