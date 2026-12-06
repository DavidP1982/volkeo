# Catálogos (CAT-01 a CAT-08)

Datos base de cada cliente que se eligen al registrar un acarreo. Viven en `app/Domain/Catalogs`.

| Catálogo | Modelo | Tabla | Ver | Editar |
| --- | --- | --- | --- | --- |
| Sitios (obra, banco, tiro, mina, quebradora) y sus frentes | `Site`, `Face` | `sites`, `faces` | `sites.view` | `sites.manage` |
| Rutas origen → destino | `HaulRoute` | `routes` | `sites.view` | `sites.manage` |
| Camiones (con foto y QR firmado) | `Truck` | `trucks` | `trucks.view` | `trucks.manage` |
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

## Camiones y QR (CAT-03, CAT-04)

- Placa, número económico y tag se guardan en mayúsculas sin espacios ni guiones, y son únicos por cliente.
- Capacidad en m³ más un ajuste opcional (positivo o negativo); `effectiveCapacity()` da la suma.
- Foto: disco privado `local`, carpeta `trucks/<cliente>/`, nombre UUID, validada por contenido (JPG, PNG o WebP, 5 MB) y servida con URL temporal de 5 minutos. Al reemplazarla se borra la anterior. En el servidor de pruebas (Cloud Run) las fotos se pierden al publicar; se pasarán a Cloud Storage.
- QR: el contenido es `VK1.<cliente>.<camión>.<versión>.<firma>`, con firma HMAC-SHA256 (128 bits) y llave derivada de `APP_KEY` (`TruckQrCode`). "Generar QR nuevo" sube `qr_version` e invalida los impresos. **Si cambia `APP_KEY`, todos los QR impresos dejan de valer.**
- La hoja imprimible está en `/catalogos/camiones/{id}/qr`.

## Geocerca (CAT-02)

- En el formulario del sitio, un mapa de Leaflet con mapas de OpenStreetMap y Geoman permite dibujar, editar o borrar un polígono (`resources/js/geofence-map.js`, cargado solo en esa pantalla).
- Se guarda en `sites.geofence` como lista de pares `[lat, lng]` (no GeoJSON, que usa `[lng, lat]`), redondeados a 6 decimales. Se valida: de 3 a 200 puntos, latitud entre -90 y 90 y longitud entre -180 y 180.
- `Site::containsPoint($lat, $lng)` dice si un punto GPS cae dentro (nulo si el sitio no tiene geocerca). La usará la captura (CAP) para alertar acarreos registrados fuera del sitio.
- Los mosaicos de OpenStreetMap son gratuitos para uso moderado (su política pide no hacer uso intensivo). Si el uso crece, cambiar a un proveedor con cuenta (MapTiler, Google Maps) en `geofence-map.js`.

## Importación desde Excel (CAT-08)

- Pantalla en `/catalogos/importar` (pestaña "Importar"), para materiales, transportistas, choferes y camiones. Sitios y rutas se capturan en pantalla porque necesitan la geocerca y dos sitios.
- Cada catálogo tiene plantilla descargable solo con encabezados (`CatalogTemplate`). Las columnas y su ayuda viven en `CatalogImportType::columns()`; los encabezados se comparan sin acentos ni mayúsculas.
- `ImportCatalog` es todo o nada: lee la primera hoja, valida todas las filas con las mismas reglas que los formularios y solo si no hay errores guarda en una transacción. Los errores se muestran por fila de Excel (máximo 100).
- Cada fila se busca por su llave sin distinguir mayúsculas (nombre; número económico en camiones). Si existe se actualiza y las celdas vacías conservan lo guardado; si no, se crea. Placas y tags no pueden repetirse ni chocar con otro camión.
- Choferes y camiones mencionan transportista y material por nombre; deben existir en el mismo cliente.
- Cada alta o cambio pasa por la Action del catálogo (bitácora `catalogs`), más un registro `catalog_imported` con los totales.
- Límites: solo `.xlsx`, 2 MB y 1,000 renglones. El archivo no se guarda: se lee del temporal de la subida. La cuenta bancaria del transportista no se importa.
- Permiso: el mismo que para dar de alta en ese catálogo (`create` de su Policy).
