# Sprint 6: Livewire e informes, primera fase

## Alcance y punto de partida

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
- Verificación visual, seguridad adicional y suite final: EN CURSO.

## Seguridad y conservación

No se reconstruye la base personal, no se cambian contraseñas, no se eliminan
datos históricos. Se mantiene el ámbito organizativo compartido documentado.
Las pruebas nuevas usarán SQLite en memoria y la verificación visual con escritura
se realizará en una base desechable. Los PDFs privados no se guardarán en public.
