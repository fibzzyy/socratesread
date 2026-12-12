<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2563eb">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Perbarui Kata Sandi — SocratesRead</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('auth.partials.anywhere-styles')
</head>
<body class="min-h-screen bg-white font-sans text-[#0f172a] antialiased overflow-x-hidden">
    <div data-slot="auth" class="sr-auth-layout sr-auth-wave">
        <!-- KIRI: Hero Visual & Inspirasi -->
        @include('auth.partials.anywhere-right-panel')

        <!-- KANAN: Form Reset Kata Sandi -->
        <div data-slot="auth-reset-password" class="sr-form-panel animate-auth-enter">
            <div class="mx-auto w-full max-w-[400px]">
                <div class="mb-7">
                    <div class="mb-5 flex items-center">
                        <a href="{{ route('login') }}" class="group inline-flex items-center gap-2.5 text-decoration-none">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo SocratesRead" class="h-10 w-10 object-contain">
                            <span class="font-display text-xl font-extrabold tracking-tight text-slate-900">
                                Socrates<span class="text-blue-600">Read</span>
                            </span>
                        </a>
                    </div>
                    <h1 class="text-[1.8rem] font-bold tracking-tight text-slate-900">Perbarui kata sandi</h1>
                    <p class="mt-2 text-sm text-slate-500">
                        Buat kata sandi baru untuk <strong class="text-slate-800">{{ $user->email }}</strong>
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-4 text-sm text-emerald-700" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div data-slot="auth-error" class="mb-5 rounded-xl border border-red-500/20 bg-red-500/10 p-4 text-sm text-red-600" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST" data-slot="auth-form" class="space-y-4">
                    @csrf
                    <div class="space-y-1.5">
                        <label for="password" class="text-xs font-semibold text-slate-700">Kata Sandi Baru</label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Minimal 8 karakter"
                                autocomplete="new-password"
                                required
                                autofocus
                                class="sr-input-field flex h-11 w-full rounded-xl border border-slate-200/90 bg-white px-3.5 pr-11 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none @error('password') border-red-500 bg-red-50/20 @enderror"
                            >
                            <button
                                type="button"
                                id="togglePasswordBtn"
                                aria-label="Tampilkan kata sandi"
                                class="absolute right-1.5 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
                            >
                                <x-icon name="eye" class="h-4 w-4 eye-open" />
                                <x-icon name="eye-off" class="h-4 w-4 eye-closed hidden" />
                            </button>
                        </div>
                        @error('password')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="password_confirmation" class="text-xs font-semibold text-slate-700">Ulangi Kata Sandi Baru</label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                placeholder="••••••••"
                                autocomplete="new-password"
                                required
                                class="sr-input-field flex h-11 w-full rounded-xl border border-slate-200/90 bg-white px-3.5 pr-11 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none"
                            >
                            <button
                                type="button"
                                id="toggleConfirmBtn"
                                aria-label="Tampilkan konfirmasi kata sandi"
                                class="absolute right-1.5 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
                            >
                                <x-icon name="eye" class="h-4 w-4 eye-open" />
                                <x-icon name="eye-off" class="h-4 w-4 eye-closed hidden" />
                            </button>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="sr-btn-primary mt-2 inline-flex h-11 w-full items-center justify-center whitespace-nowrap rounded-xl text-sm font-semibold tracking-wide text-white"
                    >
                        Simpan kata sandi
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const passwordFields = [
                {
                    input: document.getElementById('password'),
                    button: document.getElementById('togglePasswordBtn'),
                    showLabel: 'Tampilkan kata sandi',
                    hideLabel: 'Sembunyikan kata sandi',
                },
                {
                    input: document.getElementById('password_confirmation'),
                    button: document.getElementById('toggleConfirmBtn'),
                    showLabel: 'Tampilkan konfirmasi kata sandi',
                    hideLabel: 'Sembunyikan konfirmasi kata sandi',
                },
            ];

            passwordFields.forEach((field) => {
                field.button.addEventListener('click', (e) => {
                    e.preventDefault();
                    field.input.type = field.input.type === 'password' ? 'text' : 'password';
                    const shown = field.input.type === 'text';
                    field.button.setAttribute('aria-label', shown ? field.hideLabel : field.showLabel);
                    const openIcon = field.button.querySelector('.eye-open');
                    const closedIcon = field.button.querySelector('.eye-closed');
                    if (openIcon) openIcon.classList.toggle('hidden', shown);
                    if (closedIcon) closedIcon.classList.toggle('hidden', !shown);
                });
            });
        })();
    </script>
</body>
</html>
