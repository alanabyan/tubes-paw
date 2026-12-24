@props(['delivery'])

{{-- Riwayat webhook Lalamove untuk admin (PRD A5). $delivery->trackingLogs sudah urut terbaru dulu. --}}
<section class="order-section" aria-labelledby="tracking-heading" data-delivery-tracking>
    <div class="order-section__head">
        <h2 id="tracking-heading">Perjalanan kurir</h2>
        @if ($delivery->share_link)
            <a href="{{ $delivery->share_link }}" target="_blank" rel="noopener">Lacak di Lalamove</a>
        @endif
    </div>

    @if ($delivery->trackingLogs->isEmpty())
        <p class="order-section__empty">Belum ada kabar dari Lalamove untuk kurir ini.</p>
    @else
        <ol class="courier-log">
            @foreach ($delivery->trackingLogs as $log)
                <li data-tracking-log>
                    <time datetime="{{ $log->logged_at->toIso8601String() }}">{{ $log->logged_at->timezone(config('app.timezone'))->translatedFormat('j M, H.i') }}</time>
                    <span class="courier-log__event">{{ $log->label() }}</span>
                    @if ($log->lat !== null)
                        <a href="https://www.google.com/maps?q={{ $log->lat }},{{ $log->lng }}" target="_blank" rel="noopener">{{ $log->lat }}, {{ $log->lng }}</a>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
