# Dispositivos de captura (CAP-05)

Celulares con la app del checador y arcos o postes autónomos. Decisión técnica en [ADR 0007](adr/0007-dispositivos.md).

## Alta y baja desde el panel

1. **Catálogos > Dispositivos > Nuevo dispositivo:** nombre, tipo, sitio y (para celulares) checador asignado.
2. El panel muestra un código como `K7QF-3MZP`. Sirve una vez y vence en 24 horas. No se vuelve a mostrar.
3. En el dispositivo se teclea el código. Desde ese momento el dispositivo aparece como **Vinculado**.
4. **Revocar** lo da de baja al instante. **Generar código nuevo** anula la llave actual (para cambiar un celular perdido o reinstalar un arco).

Permisos: ver con `devices.view` (residente, gerente); administrar con `devices.manage` (gerente, administrador).

## App del checador

- Dirección: `https://<dominio>/checador`. Es pública y no muestra datos hasta vincularse.
- En Android (Chrome) o iPhone (Safari) se agrega a la pantalla de inicio y abre como app.
- Flujo: escanear el QR del camión (o elegirlo de la lista si no se lee) → sentido (entrada o salida, obligatorio; se recuerda el último) → material → llenado → ruta → foto → Registrar.
- **Sin señal:** cada acarreo se guarda en el celular (IndexedDB) con su `client_uuid` y su foto, y se envía al volver la señal, cada minuto o con "Enviar ahora". El servidor ignora reenvíos, así que no se duplica.
- La llave del dispositivo se guarda como `CryptoKey` no exportable: JavaScript puede firmar con ella pero no leerla.
- La hora se corrige con la del servidor, así que un celular con el reloj mal no falla la firma.
- El service worker (`resources/js/checker/sw.js`) guarda la página y sus archivos para abrirla sin señal. Al cambiar la app de forma importante, sube `VERSION` en `sw.js` y `CACHE_NAME` en `app.js`.
- Si el celular se revoca, la app regresa a la pantalla de vincular y conserva los acarreos pendientes.

## API

Base: `https://<dominio>/api/device/v1`. Respuestas en JSON.

| Método y ruta | Firma | Qué hace |
| --- | --- | --- |
| `POST /pair` | No | Canjea `{"code": "K7QF-3MZP", "app_version": "1.0.0"}` por `device_id` y `key`. 201 o 422. Máximo 10 intentos por minuto. |
| `GET /config` | Sí | Sitio con geocerca, materiales y camiones activos, hora del servidor. |
| `POST /heartbeat` | Sí | `{"app_version": "1.0.0", "pending": 3}`. Avisa que está en línea. |
| `POST /arco` | Sí (variante del arco) | Registro del arco o poste. Ver abajo. |
| `POST /hauls` | Sí | Registra hasta 50 acarreos (solo celulares). Ver abajo. |
| `POST /hauls/{client_uuid}/photo` | Sí | Sube la foto: el cuerpo es la imagen tal cual (`image/jpeg`, `image/png` o `image/webp`, máximo 5 MB, hasta 3 por acarreo). 201 nueva, 200 ya estaba. |

### Registrar acarreos (CAP-01, 02, 03)

```json
{"hauls": [{
  "client_uuid": "0b9c6f1e-6a8e-4c1f-9b7e-2f1d3c4b5a69",
  "occurred_at": "2026-12-06T08:15:00-06:00",
  "qr": "VK1.4.17.1.Xb3…",
  "material_id": 3,
  "fill_percentage": 75,
  "route_id": 2,
  "direction": "exit",
  "latitude": 20.6597, "longitude": -103.3496, "accuracy": 8,
  "notes": null
}]}
```

- `client_uuid` lo genera el celular al capturar. Reenviar el mismo acarreo devuelve `duplicate` con el mismo `id`: la cola sin señal puede reintentarse sin duplicar.
- Si el QR no se lee, se manda `truck_id` en lugar de `qr` y el acarreo queda marcado "Camión elegido a mano".
- Volumen = capacidad efectiva del camión × `fill_percentage` / 100, a dos decimales.
- Fuera de la geocerca o sin ubicación: se registra con la marca `outside_geofence` o `no_location` para que el residente lo revise.
- Respuesta 200 con un resultado por acarreo, en el mismo orden: `created`, `duplicate` o `invalid` con `errors`. Un acarreo inválido no detiene a los demás.

### Cómo firmar

Cabeceras:

- `X-Device-Id`: el `device_id` que devolvió `/pair`.
- `X-Timestamp`: segundos Unix (UTC). Máximo 5 minutos de diferencia con el servidor.
- `X-Signature`: HMAC-SHA256 en hexadecimal, con la `key` como llave, de este texto:

```
<X-Timestamp>\n<MÉTODO>\n<ruta>\n<sha256 hex del cuerpo>
```

Ejemplo en Python:

```python
import hashlib, hmac, json, time, requests

device_id, key = "...", "..."  # guardados al vincular, nunca en el código
body = json.dumps({"app_version": "1.0.0"})
ts = str(int(time.time()))
text = "\n".join([ts, "POST", "/api/device/v1/heartbeat", hashlib.sha256(body.encode()).hexdigest()])
sig = hmac.new(key.encode(), text.encode(), hashlib.sha256).hexdigest()
requests.post(f"{base}/api/device/v1/heartbeat", data=body, headers={
    "Content-Type": "application/json", "Accept": "application/json",
    "X-Device-Id": device_id, "X-Timestamp": ts, "X-Signature": sig,
})
```

Respuestas de error: 401 (firma inválida, reloj desfasado, petición repetida, dispositivo revocado) y 403 (cuenta del cliente suspendida). Cada firma vale una sola vez: para reintentar, firma de nuevo con la hora actual.

### Arco o poste (CAP-04)

Mismo formato que LogiObra, con firma:

- `POST /api/device/v1/arco`, multipart: campo `d` y archivo `foto` (JPG, opcional, máximo 5 MB).
- `d` = `id_checador,tag,fecha_hora,sentido,porcentaje_volumen`, por ejemplo `0190a0b0-…,AB3102F,2026-12-12 05:03:41,ENTRADA,100`.
  - `id_checador` es el `device_id` que el arco recibió al vincularse.
  - `fecha_hora` va en la zona horaria del cliente (la de su cuenta).
  - `sentido`: `ENTRADA` o `SALIDA`.
- Firma: `X-Signature = hex(HMAC-SHA256(llave, X-Timestamp \n d \n sha256 hex de la foto))`. Sin foto, el sha256 de la cadena vacía.
- Respuestas: **201** registrado, **200** ya registrado (mismo arco, tag, fecha y sentido), **401** firma inválida, **422** datos inválidos.
- Un tag que no está en el catálogo se registra sin camión, con la marca "Tag desconocido".
- El volumen es la capacidad efectiva del camión × `porcentaje_volumen`; el material es el predeterminado del camión.

```python
d = f"{device_id},{tag},{fecha_hora},{sentido},100"
foto = open("captura.jpg", "rb").read()
ts = str(int(time.time()))
text = "\n".join([ts, d, hashlib.sha256(foto).hexdigest()])
sig = hmac.new(key.encode(), text.encode(), hashlib.sha256).hexdigest()
requests.post(f"{base}/api/device/v1/arco", data={"d": d}, files={"foto": ("captura.jpg", foto, "image/jpeg")},
              headers={"Accept": "application/json", "X-Device-Id": device_id, "X-Timestamp": ts, "X-Signature": sig})
```
