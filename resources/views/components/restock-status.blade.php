@props(['status'])

<span {{ $attributes->class([
    'inline-block w-fit rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-amber-100 text-amber-800' => $status === App\Enums\RestockStatus::Pending,
    'bg-sky-100 text-sky-800' => $status === App\Enums\RestockStatus::Approved,
    'bg-stone-100 text-stone-600' => $status === App\Enums\RestockStatus::Rejected,
    'bg-emerald-100 text-emerald-700' => $status === App\Enums\RestockStatus::Received,
]) }}>{{ $status->label() }}</span>
