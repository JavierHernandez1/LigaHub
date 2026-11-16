# Apúntamelo como referencia de producto

[La página para ligas de Apúntamelo](https://apuntamelo.com/ligas/) muestra competiciones con divisiones, jornadas, resultados y clasificaciones. [Su portada](https://apuntamelo.com/) describe el registro de eventos de partido durante el juego. Estas páginas sirven de referencia para el flujo de trabajo; no permiten conocer su esquema de datos, sus permisos ni su código interno.

## Qué aplicar en LigaHub

1. **Navegación por temporada.** Ya aplicada: desde la ficha de competición se listan sus temporadas y se navega al calendario de la elegida. El backend valida el filtro y lo combina con los existentes. El calendario sigue requiriendo sesión.
2. **Clasificación a partir del marcador oficial.** Como siguiente paso, calcularla para cada temporada de liga con partidos finalizados. Antes hay que fijar puntos y criterios de desempate, y decidir cómo inscribir equipos que todavía no han disputado partidos. Las copas y eliminatorias necesitan su propia presentación.
3. **Acta y estadísticas.** Ampliar la escritura del acta respetando la asignación del árbitro y las reglas de afiliación. Los eventos anotados sirven para estadísticas de jugadores. La clasificación debe usar el resultado oficial, no asumir que el acta ya contiene todos los goles.
4. **Actualización durante el juego.** Después del registro y validación de eventos, decidir cómo refrescar calendario, marcador y acta. No se necesita añadir vídeo ni pagos para ese flujo.

La tipografía propia de LigaHub es Barlow Condensed para titulares y Manrope para la interfaz.
