@props(['status'])

<span {{ $attributes->class([
    'badge',
    'badge--orange' => $status === App\Enums\RestockStatus::Pending,
    'badge--gold' => $status === App\Enums\RestockStatus::Approved,
    'badge--cream' => $status === App\Enums\RestockStatus::Received,
]) }}>{{ $status->label() }}</span>
