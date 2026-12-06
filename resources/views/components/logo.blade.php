{{--
    Logotipo de Volkeo: "v", cubo isométrico y "lkeo" en Archivo ExtraBold.
    El texto y la cara izquierda del cubo toman el color del texto (currentColor),
    así sirve sobre fondo claro (text-ink) y oscuro (text-white).
    $dark = true aclara la cara derecha del cubo para fondos oscuros.
--}}
@props(['dark' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-baseline font-extrabold leading-none tracking-tight']) }} aria-label="Volkeo" role="img">
    <span aria-hidden="true">v</span><x-logo-cube :dark="$dark" class="mx-[0.02em] h-[0.72em] w-auto self-center translate-y-[0.06em]" /><span aria-hidden="true">lkeo</span>
</span>
