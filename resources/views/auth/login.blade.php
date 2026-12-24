<x-layouts.base title="Masuk staf" site>
    {{-- Masuk staf (desain Figma "Internal · Final", layar Masuk staf): form di latar krem, foto kopi Dampit di panel sebelahnya. --}}
    <main class="login">
        <div class="login__side">
            <x-site.logo />

            <div class="login__body">
                <div class="login__head">
                    <h1 class="login__title">Masuk staf</h1>
                    <p class="login__lead">Untuk admin dan pemilik Fakoe Kopi.</p>
                </div>

                @if (session('status'))
                    <div class="site-flash" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="login__form" novalidate>
                    @csrf

                    <x-site.field name="email" label="Email" type="email" placeholder="nama@fakoekopi.id" autocomplete="username" autofocus required />

                    <x-site.field name="password" label="Password" type="password" autocomplete="current-password" required>
                        <button type="button" class="field__toggle" data-password-toggle="password" aria-controls="password" aria-label="Lihat password" hidden>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" />
                                <circle cx="12" cy="12" r="3" />
                                <path class="field__toggle-slash" d="M4 4l16 16" />
                            </svg>
                        </button>
                    </x-site.field>

                    <label class="login__remember">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        Tetap masuk di perangkat ini
                    </label>

                    <button type="submit" class="btn btn--primary btn--block">Masuk</button>
                </form>
            </div>

            <a href="{{ route('home') }}" class="login__back">Kembali ke toko</a>
        </div>

        <div class="login__photo">
            <img
                src="{{ asset('images/produk/kemasan/dampit-1024.webp') }}"
                srcset="{{ asset('images/produk/kemasan/dampit-640.webp') }} 640w, {{ asset('images/produk/kemasan/dampit-1024.webp') }} 1024w"
                sizes="(max-width: 60rem) 100vw, 62vw"
                width="1024"
                height="1024"
                alt=""
                fetchpriority="high"
            >
        </div>
    </main>
</x-layouts.base>
