# Recursos visuales de LigaHub

Las tres escenas se generaron con ImageGen integrado y son ilustrativas: no representan clubes ni partidos de la base de datos. Se sirven desde `public/images/football` en WebP. Los iconos de interfaz se sirven desde la dependencia Lucide, sin CDN.

| Imagen | Uso |
| --- | --- |
| `match-night.webp`, `match-night-small.webp` | Portada (variantes de escritorio y móvil) y administración |
| `municipal-pitch.webp` | Calendario, ficha de partido y competiciones |
| `team-huddle.webp` | Equipos, acceso y panel |

## Indicaciones de generación

- Partido: “Use case: photorealistic-natural. Wide landscape editorial photo for a Spanish amateur football league website hero. Authentic adult amateur football in action on a municipal football pitch, low sideline angle with a very clear player in dark crimson football shirt and white shorts striking a football against defender, both on the RIGHT half and primarily in the rightmost 45%. Whole ball and figures visible with some grass. Floodlights, compact local stands, night sky, green grass, documentary sports photography, rich crisp texture and fast shutter. Leftmost 55% is dim, spacious, uncluttered negative space (dark night sky / distant stadium), where website white text will be overlaid later. Not a large pro arena, no celebrity, no signs, no words, no emblems, no watermark. Art direction: modern Spanish independent football magazine, match action, dark neutral sky, crimson and natural green.”
- Campo: “Use case: photorealistic-natural. A wide landscape editorial documentary photograph for a Spanish amateur football competitions section. Slightly elevated view behind a goal on a small municipal football pitch, visible bright white net and touchline, a few distant adult players in red and off-white kits, modest stand, flooded evening light. Distinct location, clear net and field geometry, green turf and cool night shadows. Composition should read at small banner size, with the goal centered right and visible at center crop. No typography, no graphics, no logos. Sharp editorial photography, no soft focus.”
- Equipo: “Use case: photorealistic-natural. A wide landscape editorial sports photograph for the teams section of a Spanish amateur football website. From behind at a slightly elevated side angle, a compact team huddle of six adult amateur football players near the touchline wearing dark crimson training shirts and charcoal shorts. Shoulder-to-shoulder team interaction, centered, local grass pitch with simple fence and lights. Crisp skin and fabric texture, visible natural green field and dark blue dusk, restrained honest documentary colors, clearly recognizable at small banner size. No text, no logos, no numbers, no logos on clothes, no watermarks.”

## Identidad visual actual

Revisión del 23/11/2026: titulares Unbounded e interfaz DM Sans, servidas localmente
por Vite. La paleta combina negro, lima eléctrico, azul cobalto y coral.
Se reutilizan las imágenes anteriores; esta revisión no genera fotografías nuevas.

Los accesos por tipo de competición llevan a filtros existentes. Los botones,
escudos, estados y páginas privadas comparten la paleta. Se incorporan entradas
breves, hover y revelado al entrar en pantalla, sin bucles de animación. El
contenido sigue visible sin JavaScript y se respeta prefers-reduced-motion.
No se cambian permisos, datos, colas ni reglas de negocio.

Verificado con la compilación de Vite, las 81 pruebas existentes y Chrome a
320, 390, 820, 1440 y 1920 px. Se revisan también filtros Livewire, menú móvil,
redirección al filtro solicitado después del login y reducción de movimiento.
