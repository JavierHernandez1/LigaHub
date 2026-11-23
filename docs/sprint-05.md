# Sprint 5 - Automatización, colas, correo y Livewire

## Seguimiento del 23/11/2026

Este documento se actualiza durante la implementación. La raíz de trabajo es
`C:\Users\javi\Herd\LigaHub`. El informe PDF anterior es una fotografía previa,
no un certificado del estado posterior a este sprint.

| Bloque | Estado | Comprobación |
| --- | --- | --- |
| Cuentas y asignaciones demo | FUNCIONAL | prepare-demo probado dos veces; conserva contraseñas y cuentas personales |
| Eventos, listeners y outbox de correo | FUNCIONAL | Cinco eventos reales y cinco listeners; entregas persistentes |
| Cinco jobs y cinco correos | FUNCIONAL | Cinco jobs en cola mail y cinco Mailables/vistas; pruebas con transportador simulado |
| Calendario Livewire | FUNCIONAL | Filtros, carga, paginación, refresco y persistencia verificados |
| Pruebas, worker y navegador | FUNCIONAL | 81 pruebas, 612 aserciones, cobertura 92,9 %; integración y navegador comprobados |

## Decisiones iniciales

- No reconstruir la base personal ni tocar la carpeta histórica.
- Conservar PHPUnit, SQLite y los roles propios.
- Preparar las cuentas mediante una operación idempotente solo local/testing.
- Guardar entregas de correo pendientes para poder recuperarlas si falla la cola.
- No afirmar entrega SMTP: el transportador local es log.
- Instalar Boost como solicita AGENTS.md y Livewire 4 compatible con Laravel 13.
- Composer detectó avisos de seguridad en las dependencias bloqueadas; se revisan
  versiones corregidas antes de introducir el nuevo flujo de correo.

## Bloque 1 verificado

- Comando `ligahub:prepare-demo`: prepara usuarios y asignaciones sin recrear
  equipos, partidos o jugadores; solo local/testing. La corrección del admin
  sigue limitada a la cuenta demo que identifica DemoUserSeeder.
- Pruebas dirigidas: 8 aprobadas, 104 aserciones.
- Laravel 13.35.0 pasa a 13.40.0 para corregir el aviso de Concurrency; no cambia
  de versión mayor. Livewire se fija en ^4.4.9. Se actualizan seis componentes
  Symfony relacionados; `composer audit` ya no encuentra avisos.
- Boost instalado siguiendo AGENTS.md. Fortify, PHPUnit y Vite se conservan.
- APP_URL local corregido a `http://ligahub.test`; .env no se incluye en Git.
- Preparación local ejecutada tras copia de seguridad: seis cuentas demo con
  password comprobado. Se conservan las cuentas personales y los datos deportivos.

## Bloque 2: eventos y entregas

| Acción | Evento | Listener | Job | Correo |
| --- | --- | --- | --- | --- |
| Registro público | UserJoined | QueueWelcomeMail | SendWelcomeMail | WelcomeMail |
| Crear partido | FixtureScheduled | QueueFixtureScheduledMail | SendFixtureScheduledMail | FixtureScheduledMail |
| Editar o reasignar partido | FixtureChanged | QueueFixtureChangedMail | SendFixtureChangedMail | FixtureChangedMail |
| Registrar/corregir resultado | ResultRecorded | QueueResultMail | SendResultMail | ResultMail |
| Alta/cambio de afiliación | SquadMembershipChanged | QueueSquadMail | SendSquadMail | SquadMail |

Los servicios disparan eventos dentro de su transacción. Los listeners guardan
`mail_deliveries` en esa misma transacción y los jobs esperan al commit. Si falla
el envío o la publicación en cola, el registro duradero permite recuperar el trabajo.
El registro de Fortify usa CreateNewUser; la siembra no dispara correos.

Las cinco clases concretas de jobs heredan ShouldQueue y ShouldBeUnique de
SendBusinessMail. Esa base concentra reintentos y bloqueo; cada clase construye
su propio Mailable y cada Mailable tiene asunto, datos y vista Blade propios.

La clave evento/tipo/destinatario impide volver a crear la misma entrega. Los
jobs tienen tres intentos, esperas de 10/60/180 segundos, límite de 30 segundos,
unicidad de cinco minutos y middleware de exclusión. El identificador de
unicidad usa el UUID del evento, no un ID SQL que pueda reutilizarse tras rollback.

Antes de enviar se comprueban otra vez los permisos. Un árbitro reasignado, un
responsable desvinculado o un partido retirado cancelan las entregas que ya no
proceden. No se envían avisos deportivos a todos los fans. Los resultados y
afiliaciones conservan una fotografía de cada cambio; abrir la ficha muestra el
estado vigente.

El bloqueo y la marca sent_at previenen duplicados ordinarios. No se promete
exactly-once de SMTP: si el proveedor acepta el mensaje y el proceso muere antes
de guardar sent_at, un reintento podría repetirlo. En SQLite el envío mantiene
brevemente una transacción de escritura; para mucho volumen habría que revisar
este diseño y el motor de base de datos.

El scheduler ejecuta `ligahub:recover-mail` cada cinco minutos y poda failed_jobs
con más de siete días. Las entregas agotadas no se reactivan automáticamente;
`--retry-failed` permite revisarlas para reencolado manual.

Las pruebas dirigidas del bloque inicial pasaron: 8 pruebas y 53 aserciones.
Incluyen worker database, espera a commit, rollback, deduplicación, pérdida de
permisos, plantillas y renderizado seguro de las cinco vistas de correo.

También se ha probado que un transporte que falla tres veces acaba en
failed_jobs, y que queue:retry permite completar la entrega después de restaurar
el transportador. Las cinco asociaciones propias se registran una sola vez,
sin duplicar los listeners de autenticación del framework.

## Bloque 3: calendario Livewire

`app/Livewire/FixtureCalendar.php` y su vista reemplazan el listado estático de
partidos. El controlador mantiene la validación del GET y el componente repite
autorización y validación en cada actualización. Las reglas se comparten en
FixtureFiltersRequest; las consultas siguen a cargo de FixtureQueries.

Los filtros se conservan en URL, reinician la paginación y pueden limpiarse.
Hay refresco manual, polling visible de 30 segundos, indicadores de carga y estado
sin conexión. Un filtro inválido no consulta datos ni permite saltarse el rol.
Se reutilizan los componentes Blade y la estética deportiva existente.

El primer pase completo con cobertura aprobó 80 pruebas, 596 aserciones y 92,8 %.
Después se añadió una prueba completa de fallo y reintento de transporte y la
regresión de URL. La suite definitiva aprueba **81 pruebas, 612 aserciones y
92,9 % de cobertura** sobre app/, con el mínimo del 85 % comprobado.

La prueba adicional de recarga del navegador detectó la diferencia entre
`mine=true` (URL de Livewire) y el formato booleano del FormRequest. Se normalizan
únicamente las cadenas literales true/false antes de validar. El filtro sigue
prohibido para perfiles que no sean árbitro, y se añade regresión HTTP.

## Fuentes técnicas contrastadas

- [Livewire 4, componentes](https://livewire.laravel.com/docs/4.x/components)
- [Livewire 4, parámetros en URL](https://livewire.laravel.com/docs/4.x/url)
- [Laravel 13, eventos](https://laravel.com/docs/13.x/events)
- [Laravel 13, colas](https://laravel.com/docs/13.x/queues)

## Verificación de integración realizada

- `migrate:fresh --seed` en un archivo SQLite temporal, nunca en la base personal:
  las diez migraciones y la siembra terminaron correctamente.
- Worker database con mailer log: cuatro avisos de resultado procesados,
  cuatro entregas marcadas enviadas, cero jobs pendientes y cero failed_jobs.
  Estos avisos proceden de la base de prueba, no de cambios en los partidos reales.
- Chrome: calendario a 1440 y 390 px, filtros sin recarga, limpiar, refrescar,
  iconos tras actualización y resultado actualizado desde otra sesión.
- Chrome: roles árbitro, responsable y jugador en la base aislada; en Herd real,
  admin entra a administración y fan entra al calendario pero recibe 403 en admin.
- Recarga de `?mine=true`: conserva la selección y muestra solo el partido asignado.
- Comparación con la copia previa de la base personal: se conservan competiciones,
  temporadas, categorías, sedes, equipos, jugadores, afiliaciones, partidos y eventos.
  Solo cambian las cuentas demo y sus vínculos previstos. foreign_key_check vacío.
- `npm run build`, Pint y `composer check-platform-reqs`: correctos.
  `composer audit` y `npm audit --omit=dev`: sin avisos.
- `event:list`, `schedule:list` y `route:list` ejecutados. Se conservan las 29
  rutas propias y Livewire registra sus endpoints de actualización.

## Commits

1. `b7b4e8a`: preparación no destructiva de la demo y dependencias corregidas.
2. `b855fe9`: eventos, listeners, jobs, correos y entregas recuperables.
3. Calendario Livewire, regresión de URL y cierre de documentación, confirmado
   tras la suite definitiva. Su hash se consulta con `git log -1 --oneline`.

No se hace push y no se incluyen .env, SQLite, logs, cachés, vendor, node_modules
ni el PDF de auditoría preexistente sin seguimiento.

## Límites y pendientes ajenos al sprint

- PARCIAL: CRUD generales de equipos/jugadores, editor completo de acta y gestión
  de temporadas, categorías y sedes. No se amplían módulos que no necesita el sprint.
- PENDIENTE: clasificación, estadísticas agregadas, API/Scribe, noticias, favoritos,
  Excel, PDFs de negocio, traducciones y Telegram.
- NO VERIFICADO: SMTP externo, despliegue de producción y supervisión permanente
  de los procesos. El worker y el scheduler deben arrancarse; Herd no los sustituye.
- No se implementan pagos, entradas ni simulación automática de marcadores.
