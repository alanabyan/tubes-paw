@props(['name', 'sizes' => '100vw', 'priority' => false])

{{--
    Foto contoh dari Wikimedia Commons untuk halaman publik, sampai foto asli Fakoe Kopi tersedia.
    Ganti foto: ubah entri di $photos, atau isi slot lewat window.hallmarkSlots({ hero: '/img/gudang.jpg' }).
    Kredit tiap foto otomatis masuk ke footer lewat @stack('photo-credits').
--}}
@php
    $commons = 'https://upload.wikimedia.org/wikipedia/commons/thumb/';
    $photos = [
        'hero' => [
            'path' => '3/38/Roasted_coffee_beans_on_the_surface._01.jpg',
            'width' => 4898, 'height' => 3265, 'position' => '50% 50%',
            'alt' => 'Biji kopi sangrai berserakan di atas permukaan hitam',
            'credit' => ['A S M Jobaer', 'https://commons.wikimedia.org/wiki/File:Roasted_coffee_beans_on_the_surface._01.jpg', 'CC BY-SA 4.0'],
        ],
        'karung' => [
            'path' => 'c/c5/Green_Bean_Coffee.jpg',
            'width' => 3456, 'height' => 2298, 'position' => '55% 60%',
            'alt' => 'Karung goni berisi biji kopi hijau yang tumpah di atas meja kayu',
            'credit' => ['DeaPeaJay', 'https://commons.wikimedia.org/wiki/File:Green_Bean_Coffee.jpg', 'CC BY-SA 2.0'],
        ],
        'arabika' => [
            'path' => '6/66/D%C3%BClmen%2C_Privatr%C3%B6sterei_Schr%C3%B6er%2C_Kaffeebohnen_--_2018_--_0547.jpg',
            'width' => 6720, 'height' => 4480, 'position' => '50% 50%',
            'alt' => 'Biji kopi sangrai tingkat medium memenuhi bingkai',
            'credit' => ['Dietmar Rabich', 'https://commons.wikimedia.org/wiki/File:D%C3%BClmen,_Privatr%C3%B6sterei_Schr%C3%B6er,_Kaffeebohnen_--_2018_--_0547.jpg', 'CC BY-SA 4.0'],
        ],
        'robusta' => [
            'path' => '3/3b/Cooling_time_for_coffee.jpg',
            'width' => 5699, 'height' => 4000, 'position' => '50% 50%',
            'alt' => 'Biji kopi sangrai diaduk di nampan pendingin baja',
            'credit' => ['Jameswasswa', 'https://commons.wikimedia.org/wiki/File:Cooling_time_for_coffee.jpg', 'CC BY-SA 4.0'],
        ],
    ];
    $photo = $photos[$name];
    $file = basename($photo['path']);
    $url = fn (int $width): string => $commons.$photo['path'].'/'.$width.'px-'.$file;
@endphp

<figure {{ $attributes->class('photo') }} data-slot="{{ $name }}" data-alt="{{ $photo['alt'] }}">
    <img
        src="{{ $url(1280) }}"
        srcset="{{ $url(960) }} 960w, {{ $url(1280) }} 1280w, {{ $url(1920) }} 1920w"
        sizes="{{ $sizes }}"
        width="{{ $photo['width'] }}"
        height="{{ $photo['height'] }}"
        alt="{{ $photo['alt'] }}"
        style="object-position: {{ $photo['position'] }}"
        @if ($priority) fetchpriority="high" @else loading="lazy" @endif
    >
</figure>

@pushOnce('photo-credits', 'photo-'.$name)
    <span class="site-footer__credit"><a href="{{ $photo['credit'][1] }}">{{ $photo['credit'][0] }}</a> ({{ $photo['credit'][2] }}, Wikimedia Commons)</span>
@endPushOnce
