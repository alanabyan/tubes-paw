<x-layouts.base title="Masuk staf" site>
    {{-- Masuk staf (desain Figma "Internal · Masuk staf"): kartu kaca di atas latar krem dengan biji kopi dari logo. --}}
    <main class="login">
        <div class="login__backdrop" aria-hidden="true">
            @foreach (range(1, 14) as $bean)
                <img class="login__bean login__bean--{{ $bean }}" src="{{ asset('images/brand/biji-kopi-besar.svg') }}" alt="" width="7" height="9">
            @endforeach
        </div>

        <div class="login__card">
            <x-site.logo />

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
                <x-site.field name="password" label="Password" type="password" autocomplete="current-password" required />

                <label class="login__remember">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    Tetap masuk di perangkat ini
                </label>

                <button type="submit" class="btn btn--primary btn--block">Masuk</button>
            </form>
        </div>

        <a href="{{ route('home') }}" class="login__back">Kembali ke toko</a>
    </main>
</x-layouts.base>
