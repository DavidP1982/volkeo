# Panel de plataforma (MAS-01, MAS-02)

El panel de plataforma es para el equipo de Volkeo, no para los clientes. Vive en `/plataforma` y solo lo abren usuarios sin cliente que tengan un rol de plataforma. Igual que el panel de clientes, pide la verificación en dos pasos.

## Quién puede qué

| Acción | MASTER | Soporte |
|---|---|---|
| Ver la lista de clientes, su ficha, plan, saldo y acarreos del mes | Sí | Sí |
| Ver el catálogo de planes y paquetes | Sí | Sí |
| Suspender o reactivar un cliente | Sí | No |
| Ajustar créditos de un cliente | Sí | No |
| Dar de alta o editar planes y paquetes | Sí | No |

Los permisos se revisan en el servidor con los Gates `platform.view` y `platform.manage` (`AppServiceProvider`). Un administrador de cliente recibe 403 en cualquier ruta de `/plataforma`.

## Crear un usuario de plataforma

```bash
php artisan volkeo:crear-plataforma correo@ejemplo.com "Nombre Apellido"            # MASTER
php artisan volkeo:crear-plataforma correo@ejemplo.com "Nombre Apellido" --soporte  # Soporte
```

El comando crea el usuario con una contraseña al azar que nadie ve y le manda un enlace para definir la suya. Al entrar por primera vez, el sistema le pide activar la verificación en dos pasos.

## Clientes (MAS-01)

- **Lista:** busca por nombre o RFC y filtra por estatus. Muestra el plan, el saldo de créditos, los usuarios y los acarreos del mes.
- **Suspender:** pide un motivo. Desde ese momento los dispositivos del cliente reciben 403 al enviar acarreos y el panel del cliente muestra un aviso. Sus datos no se borran.
- **Reactivar:** pide un motivo y regresa el cliente al estatus que tenía antes (por ejemplo, en prueba gratuita).
- **Ajustar créditos:** suma o resta créditos con un motivo. Queda en el historial de créditos del cliente.

Suspender, reactivar y ajustar créditos quedan en la bitácora con quién lo hizo y el motivo.

## Catálogo comercial (MAS-02)

Cada plan o paquete se liga a un precio que se crea primero en Stripe (`price_...`). Para cambiar el precio no se edita el id: se crea un plan o paquete nuevo y se desactiva el anterior, así los clientes que ya pagaron conservan su precio. Los planes y paquetes no se borran, solo se desactivan. El importe que se captura aquí debe ser igual al de Stripe, porque es el que se muestra al cliente y el que se usa en la factura CFDI.

El comando `volkeo:catalogo-cobro` sigue sirviendo para cargar el catálogo desde la terminal.
