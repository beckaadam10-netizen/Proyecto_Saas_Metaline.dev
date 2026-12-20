# Módulo de seguridad

Cubre la plataforma central de Metaline.dev: sus cuentas administrativas, sus accesos y la comunicación con las instalaciones. No administra usuarios ni contraseñas de los sistemas de los clientes.

## Secciones y permisos

Todas están en **Control → Seguridad**. Los permisos se definen en `App\Enums\Permission` y se reparten en `App\Enums\Role`.

| Sección            | Ruta                       | Permiso para ver           | Permiso para cambiar             |
| ------------------ | -------------------------- | -------------------------- | -------------------------------- |
| Resumen            | `/seguridad`               | `seguridad.ver`            |                                  |
| Usuarios y accesos | `/seguridad/usuarios`      | `seguridad.usuarios.ver`   | `usuarios.gestionar`             |
| Sesiones activas   | `/seguridad/sesiones`      | `seguridad.sesiones.ver`   | `seguridad.sesiones.revocar`     |
| Eventos            | `/seguridad/eventos`       | `seguridad.ver`            | `seguridad.eventos.revisar`      |
| Incidentes         | `/seguridad/incidentes`    | `seguridad.incidentes.ver` | `seguridad.incidentes.gestionar` |
| Actividades        | `/seguridad/actividades`   | `auditoria.ver`            |                                  |
| API                | `/seguridad/api`           | `seguridad.api.ver`        | `seguridad.api.gestionar`        |
| Políticas          | `/seguridad/politicas`     | `seguridad.politicas.ver`  |                                  |
| Configuración      | `/seguridad/configuracion` | `seguridad.configurar`     | `seguridad.configurar`           |

El Superadministrador tiene todos. El Administrador consulta todo menos Configuración, revisa eventos y gestiona incidentes. Soporte y Facturación no entran.

En `Role`, el Administrador recibe todos los permisos salvo los de una lista de excluidos. Si agregas un permiso que dé control sobre cuentas, credenciales o configuración, súmalo a esa lista.

## Dónde se guarda

| Tabla                                             | Contenido                                            |
| ------------------------------------------------- | ---------------------------------------------------- |
| `users.deactivated_at`                            | Cuenta sin acceso                                    |
| `sessions.started_at`                             | Inicio de la sesión; lo pone la base de datos        |
| `security_events`                                 | Accesos y cambios delicados, con gravedad y revisión |
| `audit_logs`                                      | Cambios hechos en todos los módulos                  |
| `security_incidents`, `security_incident_updates` | Incidentes y su seguimiento                          |
| `api_credentials`, `api_request_nonces`           | Credenciales y solicitudes ya atendidas              |
| `security_settings`                               | Parámetros ajustables: una sola fila                 |

`audit_logs`, `security_events` y `security_incident_updates` usan `App\Models\Concerns\AppendOnly`: el código rechaza modificarlos o borrarlos. En los eventos solo se puede anotar la revisión y el incidente.

## Cómo registrar algo nuevo

- **Un cambio en un módulo:** `AuditLogger::record($modelo, 'evento', 'descripción', $antes, $despues)`. Si el modelo es nuevo, agrégalo a `App\Support\AuditVocabulary`; una prueba falla si falta.
- **Un evento de seguridad:** agrega el tipo a `SecurityEventType` con su nombre y gravedad, y usa `SecurityLogger::record()`.
- **Algo que un superadministrador hace sobre otra cuenta:** usa los dos. Incluye `responsable` en los datos del evento, para que no aparezca repetido en Actividades.

Nunca pases contraseñas, códigos, tokens ni secretos a ninguna de las dos bitácoras.

## Gravedad

Cada tipo de evento tiene una habitual. `SecurityEventAssessor` la eleva según lo ocurrido en la última hora: fallos previos, cuentas probadas desde una IP o una IP nueva. Ningún tipo es crítico por sí solo. Los altos y críticos quedan por revisar.

## Protecciones del panel

- `AddSecurityHeaders`: impide incrustar el panel y limita los scripts a los propios y a Turnstile. Un script en línea nuevo necesita `nonce="{{ Vite::cspNonce() }}"`. Con Vite en desarrollo la parte de scripts no se aplica: comprueba los cambios con `npm run build`.
- `EnsureAccountIsActive`: expulsa a una cuenta desactivada aunque tenga la sesión abierta.
- `ApplySecuritySettings`: aplica la duración de la sesión configurada.
- Los accesos denegados (403) se anotan una vez por minuto, cuenta y ruta.

## Tareas automáticas

Necesitan el programador de Laravel (`php artisan schedule:run` cada minuto) y la cola:

- Cada día se borran los eventos más antiguos que el plazo configurado.
- Cada hora se borran los identificadores de solicitudes de la API con más de una hora.

## Antes de publicar en internet

**Seguridad → Políticas** muestra qué falta. En el archivo `.env` del servidor:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio
SESSION_SECURE_COOKIE=true
TURNSTILE_SITE_KEY=...
TURNSTILE_SECRET_KEY=...
MAIL_MAILER=smtp
```

Además:

- Si el servidor está detrás de un proxy o de Cloudflare, configura los proxies de confianza en `bootstrap/app.php` (`trustProxies`). Sin eso, todas las IP registradas serán las del proxy, y los límites por IP afectarían a todos a la vez.
- Guarda una copia de `APP_KEY` en un gestor de contraseñas. Con ella se cifran los secretos de la API y la verificación en dos pasos: si se pierde, hay que configurarlos de nuevo.
- Crea al menos dos superadministradores.

## Recuperar el acceso

Si nadie puede entrar como superadministrador, desde la terminal del servidor:

```bash
php artisan metaline:crear-superadmin
php artisan metaline:crear-superadmin --promover=correo@ejemplo.com
```

## Pruebas

```bash
php artisan test tests/Feature/Security tests/Feature/Auth
```
