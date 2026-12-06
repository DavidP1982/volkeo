{{-- Estado de un dispositivo de captura (CAP-05). --}}
@props(['device'])
@php $status = $device->status; @endphp
<span @class([
    'rounded-full px-2 py-0.5 text-xs font-semibold',
    'bg-ok/10 text-ok' => $status === App\Domain\Capture\Enums\DeviceStatus::Active,
    'bg-brand/15 text-brand-ink' => $status === App\Domain\Capture\Enums\DeviceStatus::Pending,
    'bg-danger/10 text-danger' => $status === App\Domain\Capture\Enums\DeviceStatus::Revoked,
])>{{ $status->label() }}</span>
