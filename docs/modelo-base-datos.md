# Modelo de datos de LigaHub

El esquema se ejecuta en SQLite. [Diagrama de la entrega](modelo-base-datos.svg) · [Fuente DOT](modelo-base-datos.dot).

## Entidades y relaciones

| Tabla | Contenido y relaciones |
| --- | --- |
| `users` | Cuenta de Fortify, con email único y un rol. |
| `competitions` | Liga, copa o torneo con slug único. Tiene temporadas. El organizador es un texto descriptivo. |
| `categories` | División por edad y género. Tiene temporadas. |
| `seasons` | Pertenece a competición y categoría. Tiene partidos y afiliaciones. Sus equipos se deducen de las afiliaciones. |
| `venues` | Sede opcional de equipos y partidos. |
| `teams` | Equipos con slug único, afiliaciones y partidos como local o visitante. |
| `players` | Ficha personal, documento opcional único y relaciones con clubes y eventos. `user_id` es opcional y único. |
| `player_team` | Pivote entre jugador y equipo por temporada. ID propio, dorsal, posición, alta, baja y capitanía. |
| `team_coach` | Pivote entre equipo y cuenta responsable. La pareja equipo y usuario es única. |
| `fixtures` | Temporada, local, visitante, sede y árbitro opcionales, jornada, fecha, estado y marcador. Tiene eventos. |
| `match_events` | Partido, equipo, jugador opcional, tipo, minuto, añadido y notas. |

## Integridad y decisiones del Sprint 02

- **Partido.** La migración correctora añade `fixtures_distinct_teams` y `fixtures_complete_score`. Local y visitante deben diferir. Un marcador sin informar usa dos nulos. Un marcador informado usa dos valores, incluido 0-0. La combinación temporada, jornada, local y visitante es única.
- **Afiliación.** `player_id + season_id` permite un equipo por jugador y temporada. El dorsal es único en el equipo y la temporada. El cambio de equipo se admite en otra temporada. Se modifica la fila por su ID o filtrando la temporada antes de resolverla. Alta y baja son inclusivas; una baja nula deja la afiliación abierta.
- **Acta.** Al guardar un evento con Eloquent, el equipo debe disputar el partido y el jugador, cuando está informado, debe estar afiliado a ese equipo y temporada en la fecha del encuentro. Se comprueba en altas y ediciones. Los datos de siembra pasan por el mismo guardado. Las escrituras masivas que omiten los eventos de modelo quedan fuera de esta regla de aplicación.
- **Jugadores sin ficha y suplencias.** Gol, amarilla y roja admiten jugador sin ficha con una nota identificativa. Una asistencia o sustitución exige un jugador inscrito. Se admite un suplente inscrito. La sustitución registra un jugador y una descripción opcional. El esquema actual carece de alineaciones, pareja entrante/saliente y control de minutos jugados.
- **Marcador.** Es el resultado oficial introducido en el partido. El acta admite un registro parcial y sus cambios son independientes del marcador. La siembra sí incluye los tres goles del 2-1 y una tarjeta.
- **Histórico.** Las relaciones del partido recuperan local y visitante aunque tengan borrado lógico. Las referencias de jugador y equipo en el acta conservan ese contexto. Un equipo retirado se puede conservar en su posición original al editar un partido, y queda excluido de nuevas asignaciones. Un borrado físico del partido elimina sus eventos por cascada.
- **Edición de partido con acta.** El formulario conserva temporada, equipos y día del encuentro cuando ya hay eventos, para proteger la validez de las afiliaciones que se usaron.

Las restricciones SQL se prueban con escrituras directas. Las pruebas de afiliación y acta ejecutan el guardado de Eloquent. Los pasos de reconstrucción y rollback están en [la guía de defensa](sprints-02-03.md).

## Asignaciones de acceso

- Un usuario puede ser responsable de varios equipos. El rol `coach` y la relación `team_coach` se comprueban conjuntamente.
- Un partido puede tener un árbitro. La cuenta debe tener el rol `referee` al asignarla y al registrar el resultado.
- Una ficha de jugador admite una cuenta y una cuenta puede estar vinculada a una sola ficha. La consulta propia requiere además el rol `player`.
- Al eliminar una cuenta, SQLite limpia las asignaciones de equipo y desvincula las referencias de partidos y fichas.
- La migración del Sprint 4 usa `ALTER TABLE` nativo de SQLite para preservar los dos `CHECK` existentes de `fixtures`.
