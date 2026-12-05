# Diseño e identidad visual (DIS-01)

Fuente: kit de marca de Volkeo y presentación comercial V20.

## Tokens (`resources/css/app.css`, bloque `@theme`)

| Token | Valor | Uso |
|---|---|---|
| `brand` | #F2A900 Amarillo Volkeo | Botones principales, acentos, cara superior del cubo |
| `brand-hover` | #D99800 | Estado hover del botón |
| `brand-ink` | #8A6100 | Texto amarillo sobre fondo claro (cumple 4.5:1) |
| `ink` | #22252A Carbón | Texto principal, encabezado del panel |
| `ink-soft` / `steel` | #5A6069 Acero | Texto secundario, cara derecha del cubo |
| `steel-light` | #AEB3B9 | Cara derecha del cubo sobre fondo oscuro |
| `surface` | #F5F3EF Hueso | Fondo de las pantallas |
| `line` | #E4E0D8 | Bordes y divisiones |

Tipografía: **Archivo**, servida desde el propio sitio (`@fontsource/archivo`, sin llamadas a Google). ExtraBold 800 para logotipo y títulos, SemiBold 600 para etiquetas y botones, Regular 400 para texto.

## Reglas

- El amarillo nunca lleva texto blanco encima: usa `text-ink` (contraste 7.6:1).
- Para enlaces sobre fondo claro usa `text-brand-ink`, no `text-brand`.
- Logo: `<x-logo />` sobre fondo claro y `<x-logo dark />` sobre carbón. El isotipo solo es `<x-logo-cube />`; el favicon es `public/favicon.svg`.
- Tarjetas blancas con `ring-1 ring-line` y esquinas `rounded-2xl` sobre fondo hueso, como en la presentación.
- La app del checador (CAP) usará los mismos tokens con botones grandes y alto contraste.
