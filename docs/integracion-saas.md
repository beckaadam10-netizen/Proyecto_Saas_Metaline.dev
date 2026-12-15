# Integración con las aplicaciones SaaS

Cómo se enterará cada producto (por ejemplo, un sistema jurídico) de qué empresas tienen acceso, hasta cuándo y con qué límites.

**Estado actual:** Metaline.dev ya registra los avisos en `subscription_events`. No los envía: no hay API abierta, credenciales ni trabajos de envío. Este documento es el diseño para construirlo cuando el primer producto multi-tenant esté listo.

## Principios

- **Metaline.dev es la fuente de la verdad** sobre contratos. El producto guarda una copia local y decide con ella.
- **La base de datos central no se comparte.** Todo pasa por HTTP autenticado.
- **Un fallo de conexión no cambia una suscripción.** El envío solo modifica su propio registro en `subscription_events`. Solo suspenden un acceso la fecha de vencimiento o una persona.
- **Laravel autoriza en cada producto.** Los límites y funcionalidades recibidos se comprueban en el servidor del producto, no en su interfaz.

## Identificadores

| Dato              | Origen                         | Uso                                                     |
| ----------------- | ------------------------------ | ------------------------------------------------------- |
| `subscription.id` | `subscriptions.uuid`           | Identifica el contrato. No cambia.                      |
| `tenant.id`       | `subscriptions.tenant_uuid`    | Identifica a la empresa dentro del producto. No cambia. |
| `event_id`        | `subscription_events.uuid`     | Clave de idempotencia de cada aviso.                    |
| `sequence`        | `subscription_events.sequence` | Orden de los avisos de una misma suscripción.           |

Una contratación nueva después de una cancelación genera otro `tenant.id`. Si el producto debe conservar los datos anteriores, habrá que definir cómo se vinculan.

## Avisos

| Tipo                         | Cuándo                                                     |
| ---------------------------- | ---------------------------------------------------------- |
| `subscription.activated`     | Se registra el primer período                              |
| `subscription.renewed`       | Se registra un período nuevo                               |
| `subscription.grace_started` | Terminó el período sin renovación                          |
| `subscription.expired`       | Terminó la gracia                                          |
| `subscription.suspended`     | Alguien la suspendió                                       |
| `subscription.reactivated`   | Se reactivó                                                |
| `subscription.cancelled`     | Se canceló (definitivo)                                    |
| `subscription.terms_changed` | Cambió el plan, un límite, la empresa o los días de gracia |

Cada aviso lleva el **estado completo**, no solo la diferencia, así que basta con aplicar el más reciente:

```json
{
    "schema": 1,
    "event_id": "0b0c…",
    "sequence": 4,
    "type": "subscription.renewed",
    "occurred_at": "2026-12-15T10:00:00-04:00",
    "subscription": {
        "id": "6f1d…",
        "status": "activa",
        "access": true,
        "period_ends_on": "2027-01-14",
        "grace_ends_on": null
    },
    "tenant": { "id": "a93e…", "name": "Estudio Vidal" },
    "product": "PRD-000001",
    "plan": "PLN-000001",
    "features": [
        { "key": "expedientes.registrar", "mode": "incluida", "values": {} }
    ],
    "limits": [
        {
            "key": "usuarios",
            "unlimited": false,
            "value": "5",
            "unit": "usuarios"
        }
    ]
}
```

No incluye precios, pagos, motivos internos ni datos del cliente. `period_ends_on` y `grace_ends_on` son días incluidos, en la zona horaria `America/La_Paz`.

En `features`, `incluida` viene con el plan. `opcional` es algo que se puede contratar aparte: el producto no debe habilitarla solo por aparecer en la lista. Hoy Metaline.dev no registra qué opcionales contrató cada cliente.

## Envío

Metaline.dev hará `POST` a una dirección HTTPS de cada producto, con estas cabeceras:

| Cabecera               | Contenido                         |
| ---------------------- | --------------------------------- |
| `X-Metaline-Event`     | `event_id`                        |
| `X-Metaline-Timestamp` | Hora del envío                    |
| `X-Metaline-Signature` | HMAC-SHA256 de `timestamp.cuerpo` |

La clave de la firma es distinta para cada producto y vive en variables de entorno de ambos lados, nunca en la base de datos ni en el navegador.

El producto debe:

1. Rechazar una firma inválida o una hora con más de 5 minutos de diferencia.
2. Si ya procesó ese `event_id`, responder `200` sin hacer nada.
3. Si `sequence` es menor o igual a la última aplicada, responder `200` y descartarlo.
4. Aplicar el estado en una transacción y responder `200`.

## Reintentos

Cualquier respuesta distinta de `2xx`, o la falta de respuesta, llama a `SubscriptionEvent::markFailed()`. Reintenta después de 1, 5, 30, 120 y 720 minutos (`config/subscriptions.php`). Al agotarlos, el aviso queda como `fallido` para revisión manual. Una respuesta correcta llama a `markDelivered()`.

El trabajo de envío debe tomar los avisos con `SubscriptionEvent::due()` y bloquear cada uno mientras lo procesa, para que dos procesos no lo envíen a la vez.

## Consulta de respaldo

Además de recibir avisos, cada producto consultará una vez al día el estado de sus suscripciones:

```
GET /api/v1/subscriptions/{uuid}
```

Devolverá el mismo cuerpo que un aviso. Requiere un token propio de cada producto, que solo permita leer sus suscripciones, con límite de peticiones. Así se corrige cualquier aviso perdido.

Si el producto no logra conectarse, sigue usando su copia local: permite el acceso hasta `grace_ends_on` o, si es nulo, hasta `period_ends_on`.

## Consumo

Las reducciones de límites quedan pendientes hasta comprobar el consumo, que hoy se escribe a mano. Cuando exista la integración, el producto podrá informar su consumo, y Metaline.dev deberá seguir usando `SubscriptionTermsService::confirmReduction()` para aplicar la reducción.

## Pendiente de construir

- [ ] Dirección de envío y credenciales por producto.
- [ ] Trabajo de envío programado, con bloqueo por aviso.
- [ ] Ruta de consulta con token por producto.
- [ ] Pantalla para revisar y reenviar los avisos fallidos.
- [ ] Informe de consumo desde el producto.
- [ ] Registro de las funcionalidades opcionales contratadas.
