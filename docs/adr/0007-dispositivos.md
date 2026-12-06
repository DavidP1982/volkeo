# ADR 0007: Autenticación de dispositivos con código de vinculación y firma HMAC

- **Fecha:** 6 de diciembre de 2026
- **Estado:** Aceptada
- **Requerimientos:** CAP-04, CAP-05

## Contexto

Los celulares del checador y los arcos autónomos registran acarreos sin sesión de usuario, a veces horas después (sin señal). Hay que poder darlos de alta sin teclear contraseñas en campo y revocarlos al instante si se pierden. La fase 0 define `POST /pair` con código de vinculación y peticiones firmadas con `X-Device-Id`, `X-Timestamp` y `X-Signature`.

## Decisión

- **Alta:** el panel genera un código de 8 caracteres (`XXXX-XXXX`, sin caracteres confundibles) que vence en 24 horas y sirve una vez. En la base solo se guarda su HMAC con una llave derivada de `APP_KEY`.
- **Vinculación:** `POST /api/device/v1/pair` canjea el código por el identificador público (UUID) y una llave aleatoria de 256 bits. La llave se entrega una sola vez.
- **Firma:** cada petición lleva `X-Signature = hex(HMAC-SHA256(llave, ts \n MÉTODO \n ruta \n sha256(cuerpo)))`. Se rechazan relojes con más de 5 minutos de diferencia y firmas repetidas (se recuerdan 10 minutos en la caché compartida). El arco usará la variante de la fase 0 (`ts \n d \n sha256(foto)`).
- **Llave guardada cifrada, no como hash.** HMAC es simétrico: el servidor necesita la llave para verificar. Se guarda con el cifrado de Laravel (`APP_KEY`). La fase 0 decía "hash de la llave"; esto la corrige.
- **Revocación:** borra la llave. La siguiente petición del dispositivo recibe 401. Generar un código nuevo también anula la llave anterior.
- **Cliente activo:** antes de autenticar no hay cliente activo, así que `DeviceDirectory` obtiene solo el `tenant_id` del dispositivo con Query Builder. Con él se fija el cliente y el dispositivo se carga con su global scope normal. No se usa `withoutGlobalScopes()` (regla 1).

## Alternativas descartadas

- **Sanctum con token Bearer:** más simple, pero un token capturado sirve hasta revocarse y no protege el cuerpo. La firma ata cada petición a su contenido y a su hora.
- **Sesión del checador en la app:** obliga a iniciar sesión en campo y expira mientras el celular está sin señal.

## Consecuencias

- Rotar `APP_KEY` invalida las llaves de los dispositivos y los códigos pendientes: habrá que volver a vincularlos.
- El reloj del dispositivo debe estar sincronizado (NTP en el arco; la app usa la hora del servidor que recibe en `/config`).
