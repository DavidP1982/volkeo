# Documentación de Volkeo

Esta carpeta es el manual técnico del proyecto: lo que alguien necesita para entender, mantener y crecer Volkeo. Se actualiza en el mismo pull request que cambia el código.

| Documento | Contenido | Estado |
| --- | --- | --- |
| [Fase 0: requerimientos y diseño](https://claude.ai/artifact/1B4WxtGbfEShKwPFwfDtPm) | Requerimientos con código y prioridad, matriz de roles y permisos, modelo de datos, contratos de API, modelo de cobro, migración de LogiObra | En revisión. Se copia a esta carpeta al cerrar la fase 0 |
| [arquitectura.md](arquitectura.md) | Módulos, capas, flujo de una petición y aislamiento por cliente | Inicial |
| [accesos.md](accesos.md) | Niveles de acceso, roles, permisos, 2FA, invitaciones y contraseñas | Fase 1 |
| [desarrollo.md](desarrollo.md) | Cómo instalar el proyecto en tu computadora y el flujo de trabajo con GitHub | Inicial |
| [despliegue-pruebas.md](despliegue-pruebas.md) | Servidor de pruebas en Google Cloud: cómo se arma, cuánto cuesta y cómo se opera | Inicial |
| [dispositivos.md](dispositivos.md) | Alta, vinculación y revocación de celulares y arcos; cómo firmar la API de dispositivos | Fase 2 |
| [tarifas.md](tarifas.md) | Tarifas por ruta, transportista, material o sitio y cómo se calcula el importe | Fase 4 |
| [cortes.md](cortes.md) | Cómo se genera un corte, descuentos, flujo de revisión, autorización y pago, relación de pago, portal del transportista y permisos | Fase 4 |
| [registro.md](registro.md) | Registro en línea, confirmación de correo, prueba gratuita y primeros pasos | Fase 5 |
| [cobro.md](cobro.md) | Plan, créditos, pago con Stripe, webhook, portal de facturación, CFDI con Facturama, límite negativo y cómo encenderlo en pruebas | Fase 5 |
| [plataforma.md](plataforma.md) | Panel de plataforma: clientes, suspensión, ajuste de créditos y catálogo comercial; cómo crear usuarios MASTER y soporte | Fase 5 |
| [adr/](adr/) | Registro de decisiones técnicas (por qué se eligió cada cosa) | 12 decisiones |
| `seguridad.md` | Controles de seguridad y cómo se prueban | Fase 1 |
| `modelo-de-datos.md` | Tablas, relaciones y diagrama | Fase 1 |
| `api.md` | Referencia de las APIs (generada con Scribe) | Fase 2 |
| `despliegue.md` | Servidores, variables de entorno, respaldos y operación | Fase 5 |
