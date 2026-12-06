{{-- Estado de revisión de un acarreo (ACA-03). --}}
@props(['status'])
<span @class([
    'whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold',
    'bg-brand/15 text-brand-ink' => $status === App\Domain\Hauls\Enums\HaulStatus::Pending,
    'bg-ok/10 text-ok' => $status === App\Domain\Hauls\Enums\HaulStatus::Validated,
    'bg-danger/10 text-danger' => $status === App\Domain\Hauls\Enums\HaulStatus::Rejected,
])>{{ $status->label() }}</span>
