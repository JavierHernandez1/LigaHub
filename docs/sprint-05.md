# Sprint 5 - Automatización, colas, correo y Livewire

## Seguimiento del 23/11/2026

Este documento se actualiza durante la implementación. La raíz de trabajo es
`C:\Users\javi\Herd\LigaHub`. El informe PDF anterior es una fotografía previa,
no un certificado del estado posterior a este sprint.

| Bloque | Estado | Comprobación |
| --- | --- | --- |
| Cuentas y asignaciones demo | FUNCIONAL | prepare-demo probado dos veces; conserva contraseñas y cuentas personales |
| Eventos, listeners y outbox de correo | PENDIENTE | Se conectarán a acciones reales, no a un simulador |
| Cinco jobs y cinco correos | PENDIENTE | Cola database; desarrollo con mailer log |
| Calendario Livewire | PENDIENTE | Se conservarán filtros y policies existentes |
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
