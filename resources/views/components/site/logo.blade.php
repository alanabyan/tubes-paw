@props(['onDark' => false, 'large' => false])

{{-- Logo Fakoe Kopi dari Figma: "fa" + "koe" dengan biji kopi, di atas garis "KOPI". --}}
<a href="{{ route('home') }}" {{ $attributes->class(['logo', 'logo--on-dark' => $onDark, 'logo--lg' => $large]) }} aria-label="Fakoe Kopi, ke beranda">
    <span class="logo__word" aria-hidden="true">fa<span>koe</span><img class="logo__bean" src="{{ asset($onDark ? 'images/brand/biji-kopi-on-dark.svg' : 'images/brand/biji-kopi.svg') }}" alt=""></span>
    <span class="logo__kopi" aria-hidden="true">KOPI</span>
</a>
