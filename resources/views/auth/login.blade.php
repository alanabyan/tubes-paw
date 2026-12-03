<x-layouts.base title="Masuk" class="flex items-center justify-center p-4">
    <main class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <a href="{{ url('/') }}" class="text-2xl font-semibold tracking-tight text-kopi-900">Fakoe Kopi</a>
            <p class="mt-1 text-sm text-stone-500">Masuk sebagai admin atau owner</p>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-kopi-100 sm:p-8">
            @if (session('status'))
                <div class="mb-5 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5" novalidate>
                @csrf

                <div class="flex flex-col gap-1.5">
                    <label for="email" class="text-sm font-medium text-stone-700">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        autofocus
                        required
                        @class([
                            'rounded-lg border bg-white px-3 py-2 text-sm outline-none transition focus:ring-2',
                            'border-stone-300 focus:border-kopi-500 focus:ring-kopi-200' => ! $errors->has('email'),
                            'border-red-400 focus:border-red-500 focus:ring-red-100' => $errors->has('email'),
                        ])
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p id="email-error" class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-sm font-medium text-stone-700">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        @class([
                            'rounded-lg border bg-white px-3 py-2 text-sm outline-none transition focus:ring-2',
                            'border-stone-300 focus:border-kopi-500 focus:ring-kopi-200' => ! $errors->has('password'),
                            'border-red-400 focus:border-red-500 focus:ring-red-100' => $errors->has('password'),
                        ])
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <p id="password-error" class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-stone-600">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-stone-300 accent-kopi-700" @checked(old('remember'))>
                    Ingat saya
                </label>

                <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-kopi-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-kopi-700">
                    Masuk
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-stone-400">Akun hanya dibuat oleh pengelola sistem.</p>
    </main>
</x-layouts.base>
