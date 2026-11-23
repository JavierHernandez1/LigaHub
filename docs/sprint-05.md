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
| Calendario Livewire | PARCIAL | Implementado y con pruebas aprobadas; pendiente navegador |
| Pruebas, worker y navegador | PENDIENTE | Referencia anterior: 68 pruebas y cobertura del 90,8 % |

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
