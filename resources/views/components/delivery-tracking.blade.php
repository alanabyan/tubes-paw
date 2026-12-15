@props(['delivery', 'forAdmin' => false])

{{-- Driver, link lacak, dan riwayat webhook Lalamove (PRD A5, C7). $delivery->trackingLogs sudah urut terbaru dulu. --}}
@php($logs = $forAdmin ? $delivery->trackingLogs : $delivery->trackingLogs->filter->isCustomerFacing())

<section class="flex flex-col gap-4 rounded-2xl bg-white p-5 text-sm ring-1 ring-kopi-100" data-delivery-tracking>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-semibold text-kopi-950">Pelacakan kurir</h3>
        <span class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800">{{ $delivery->status->label() }}</span>
    </div>

    @if ($delivery->driver_name)
        <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]" data-driver-info>
            <dt class="text-stone-500">Driver</dt>
            <dd>{{ $delivery->driver_name }}</dd>
            @if ($delivery->driver_phone)
                <dt class="text-stone-500">No. HP driver</dt>
                <dd><a href="tel:{{ $delivery->driver_phone }}" class="text-kopi-800 hover:underline">{{ $delivery->driver_phone }}</a></dd>
            @endif
            @if ($delivery->plate)
                <dt class="text-stone-500">Plat nomor</dt>
                <dd class="font-mono">{{ $delivery->plate }}</dd>
            @endif
        </dl>
    @elseif ($delivery->status === App\Enums\DeliveryStatus::AssigningDriver)
        <p class="text-stone-500">Lalamove sedang mencarikan driver.</p>
    @endif

    @if ($delivery->share_link)
        <a href="{{ $delivery->share_link }}" target="_blank" rel="noopener" class="w-fit rounded-lg bg-kopi-800 px-4 py-2 font-medium text-white transition hover:bg-kopi-900">
            Lacak posisi driver di peta
        </a>
    @endif

    @if ($logs->isNotEmpty())
        <ol class="flex flex-col gap-3 border-l-2 border-kopi-100 pl-4" aria-label="Riwayat pengiriman">
            @foreach ($logs as $log)
                <li class="relative" data-tracking-log>
                    <span @class([
                        'absolute top-1.5 -left-[1.4rem] size-2.5 rounded-full',
                        'bg-kopi-700' => $loop->first,
                        'bg-kopi-200' => ! $loop->first,
                    ]) aria-hidden="true"></span>
                    <p @class(['font-medium text-kopi-950' => $loop->first, 'text-stone-700' => ! $loop->first])>{{ $log->label() }}</p>
                    <p class="text-xs text-stone-500">
                        {{ $log->logged_at->timezone(config('app.timezone'))->translatedFormat('j M Y, H:i') }} WIB
                        @if ($forAdmin && $log->lat !== null)
                            · <a href="https://www.google.com/maps?q={{ $log->lat }},{{ $log->lng }}" target="_blank" rel="noopener" class="font-mono hover:underline">{{ $log->lat }}, {{ $log->lng }}</a>
                        @endif
                    </p>
                </li>
            @endforeach
        </ol>
    @elseif ($forAdmin)
        <p class="text-xs text-stone-500">Belum ada webhook dari Lalamove untuk order ini.</p>
    @endif
</section>
