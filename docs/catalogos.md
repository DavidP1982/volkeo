# Catálogos (CAT-01, CAT-05, CAT-06, CAT-07)

Datos base de cada cliente que se eligen al registrar un acarreo. Viven en `app/Domain/Catalogs`.

| Catálogo | Modelo | Tabla | Ver | Editar |
| --- | --- | --- | --- | --- |
| Sitios (obra, banco, tiro, mina, quebradora) y sus frentes | `Site`, `Face` | `sites`, `faces` | `sites.view` | `sites.manage` |
| Rutas origen → destino | `HaulRoute` | `routes` | `sites.view` | `sites.manage` |
| Materiales (m³ o t, densidad opcional) | `Material` | `materials` | `materials.view` | `materials.manage` |
| Transportistas | `Carrier` | `carriers` | `carriers.view` | `carriers.manage` |
| Choferes | `Driver` | `drivers` | `carriers.view` | `carriers.manage` |

## Reglas

- Todos usan `BelongsToTenant`. Las reglas `exists` y `unique` de los Form Requests se limitan al cliente activo (`CatalogRequest`), así que un id de otro cliente se rechaza como si no existiera.
- `IdentifyTenant` corre antes de `SubstituteBindings` (ver `bootstrap/app.php`): un `{site}` de otro cliente da 404.
- Nada se borra: los acarreos los referencian. Se desactivan con `is_active` y dejan de ofrecerse en la captura.
- Cada alta o cambio queda en la bitácora (log `catalogs`) con los campos que cambiaron, nunca con sus valores.
- La CLABE del transportista se guarda cifrada (`encrypted`), solo la captura quien tiene `settlements.view` y en pantalla solo se muestran los últimos 4 dígitos. Si al editar llega vacía, se conserva la guardada.
- La ruta se llama `HaulRoute` en el código para no confundirse con las rutas HTTP; la tabla es `routes` y de ella colgarán las tarifas (COR-01).

## Pendiente

- CAT-02: geocerca dibujada en mapa (la columna `sites.geofence` ya existe).
- CAT-03 y CAT-04: camiones con foto y QR firmado.
- CAT-08: importación desde Excel.
