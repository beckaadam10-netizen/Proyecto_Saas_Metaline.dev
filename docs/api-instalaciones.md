# API de instalaciones

Los sistemas que Metaline instala para sus clientes usan esta API para avisar que están activos. La llaman desde su servidor, nunca desde el navegador.

## Credenciales

Se crean en **Seguridad → API y credenciales**. Cada instalación tiene la suya:

- **Clave** (`mtl_…`): identifica a la instalación. Puede verse en el panel.
- **Secreto**: firma las solicitudes. Se muestra una sola vez, al crearlo.

Guarda las dos como variables de entorno en el servidor de la instalación:

```dotenv
METALINE_URL=https://tu-dominio
METALINE_INSTALACION=INS-000001
METALINE_CLAVE=mtl_...
METALINE_SECRETO=...
```

No las pongas en el código, en el repositorio ni en el navegador.

## Firma

Cada solicitud lleva cuatro cabeceras:

| Cabecera               | Contenido                                                        |
| ---------------------- | ---------------------------------------------------------------- |
| `X-Metaline-Key`       | La clave                                                         |
| `X-Metaline-Timestamp` | Fecha actual en segundos (Unix)                                  |
| `X-Metaline-Nonce`     | Texto único por solicitud, de 16 a 64 letras, números, `-` o `_` |
| `X-Metaline-Signature` | Firma en hexadecimal                                             |

La firma es un HMAC SHA-256, con el secreto, de estas cinco líneas unidas por un salto de línea (`\n`):

1. El método en mayúsculas, por ejemplo `POST`.
2. La ruta, por ejemplo `/api/v1/instalacion/estado`.
3. El mismo valor de `X-Metaline-Timestamp`.
4. El mismo valor de `X-Metaline-Nonce`.
5. El SHA-256 en hexadecimal del cuerpo, tal como se envía.

## `POST /api/v1/instalacion/estado`

Avisa que la instalación está activa. Permiso necesario: `estado.informar`.

Cuerpo:

| Campo         |             |                                                        |
| ------------- | ----------- | ------------------------------------------------------ |
| `instalacion` | Obligatorio | Código de la instalación. Debe ser el de la credencial |
| `version`     | Opcional    | Versión instalada, hasta 30 caracteres y sin espacios  |

Respuesta:

```json
{
    "ok": true,
    "instalacion": "INS-000001",
    "recibido": "2026-12-19T15:00:00-04:00",
    "credencial_vence": "2027-06-17T23:59:59-04:00"
}
```

### Ejemplo en Laravel

```php
$ruta = '/api/v1/instalacion/estado';
$cuerpo = json_encode(['instalacion' => config('services.metaline.instalacion'), 'version' => '1.4.2']);
$fecha = (string) time();
$unico = Str::random(32);
$firma = hash_hmac('sha256', implode("\n", ['POST', $ruta, $fecha, $unico, hash('sha256', $cuerpo)]), config('services.metaline.secreto'));

Http::withBody($cuerpo, 'application/json')
    ->acceptJson()
    ->withHeaders([
        'X-Metaline-Key' => config('services.metaline.clave'),
        'X-Metaline-Timestamp' => $fecha,
        'X-Metaline-Nonce' => $unico,
        'X-Metaline-Signature' => $firma,
    ])
    ->timeout(10)
    ->post(config('services.metaline.url').$ruta);
```

Con un aviso cada 5 minutos es suficiente.

## Errores

| Código | Significado                                                             |
| ------ | ----------------------------------------------------------------------- |
| `401`  | No autorizado. El motivo no se dice: aparece en **Seguridad → Eventos** |
| `403`  | La credencial no tiene ese permiso, o la llamada no usa HTTPS           |
| `413`  | El cuerpo supera 16 KB                                                  |
| `422`  | Falta un dato, no es válido o la credencial es de otra instalación      |
| `429`  | Más de 60 solicitudes por minuto. Espera lo que indique `Retry-After`   |

Causas habituales de un `401`: el reloj del servidor está desfasado más de 5 minutos, se repitió el mismo `X-Metaline-Nonce`, la credencial venció o fue revocada, o la llamada sale de una IP que no está autorizada.

Si Metaline no responde, la instalación debe seguir funcionando con normalidad y volver a intentarlo después.

## Cambiar una credencial

En la ficha de la credencial, **Rotar** crea otra con los mismos permisos. La anterior puede seguir sirviendo 24 o 72 horas, para cambiarla en la instalación sin cortes. Si crees que alguien la conoce, usa **Revocar**: deja de servir al instante.

Los secretos se guardan cifrados con `APP_KEY`. Si se cambia esa clave en Metaline, hay que crear todas las credenciales de nuevo.
