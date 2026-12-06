{{-- Marcas para revisión de un acarreo: fuera de geocerca, tag desconocido... --}}
@props(['flags'])
@foreach ($flags ?? [] as $flag)
    @php $case = App\Domain\Hauls\Enums\HaulFlag::tryFrom($flag); @endphp
    @if ($case)
        <span class="whitespace-nowrap rounded-full bg-danger/10 px-2 py-0.5 text-xs font-semibold text-danger">{{ $case->label() }}</span>
    @endif
@endforeach
