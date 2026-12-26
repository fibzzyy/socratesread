<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ruang belajar') SocratesRead</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    @if (request()->routeIs('reading') && ! request()->route('document'))
        <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600&display=swap" rel="stylesheet">
    @endif
    <!-- KaTeX Math Rendering Support for Mathematics & Sciences -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css" integrity="sha384-nB0miv6/jRmo5UMMR1wu3Gz6NLsoTkbqJghGIsx//Rlm+ZU03BU6SQNC66uf4l5+" crossorigin="anonymous" crossorigin="anonymous">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js" integrity="sha384-7zkQWkzuo3B5mTepMUcHkMB5jZaolc2xDwL6VFqjFALcbeS9Ggm/Yr2r3Dy4lfFg" crossorigin="anonymous" crossorigin="anonymous"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js" integrity="sha384-43gviWU0YVjaDtb/GhzOouOXtZMP/7XUzwPTstBeZFe/+rCMvRwr4yROQP43s0Xk" crossorigin="anonymous" crossorigin="anonymous"
        onload="renderMathInElement(document.body, {delimiters: [{left: '$$', right: '$$', display: true}, {left: '$', right: '$', display: false}, {left: '\\(', right: '\\)', display: false}, {left: '\\[', right: '\\]', display: true}], throwOnError: false});"></script>
    @yield('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @php
        $isReadingIndex = request()->routeIs('reading') && ! request()->route('document');
        $isProgressOverview = request()->routeIs('progress') && ! request()->query('classroom');
        $currentAuthUser = auth()->user();
        $studentSummary = ($isReadingIndex && $currentAuthUser && $currentAuthUser->role === 'student')
            ? rescue(fn () => app(\App\Services\GamificationService::class)->summary($currentAuthUser), ['xp' => 0, 'current_streak' => 0], false)
            : ['xp' => 0, 'current_streak' => 0];
        $headerXp = $studentSummary['xp'] ?? 0;
        $headerStreak = $studentSummary['current_streak'] ?? 0;
    @endphp
    <div class="app-shell">
        <button class="scrim" type="button" aria-label="Tutup navigasi" data-menu-close></button>
        <aside class="sidebar sidebar-theme" id="primary-navigation" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="SocratesRead, beranda"><img class="brand-logo" src="{{ asset('images/logo.png') }}" alt=""><span class="brand-name">Socrates<span>Read</span></span></a>
            <div class="nav-label">MENU UTAMA</div>
            <nav class="nav-list" aria-label="Menu utama">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="layout-dashboard" /><span>Beranda</span></a>
                <a class="nav-link {{ request()->routeIs('reading') ? 'is-active' : '' }}" href="{{ route('reading') }}" @if(request()->routeIs('reading')) aria-current="page" @endif><x-icon name="book-open-text" /><span>Ruang Baca</span></a>
                <a class="nav-link {{ request()->routeIs('classrooms.*') ? 'is-active' : '' }}" href="{{ route('classrooms.index') }}" @if(request()->routeIs('classrooms.*')) aria-current="page" @endif><x-icon name="users" /><span>Kelas saya</span></a>
            </nav>
            <div class="nav-label nav-label-spaced">BELAJAR</div>
            <nav class="nav-list" aria-label="Materi belajar">
                <a class="nav-link {{ request()->routeIs('quiz.*') ? 'is-active' : '' }}" href="{{ route('quiz.index') }}" @if(request()->routeIs('quiz.*')) aria-current="page" @endif><x-icon name="brain-circuit" /><span>Tantangan Socrates</span></a>
                <a class="nav-link {{ request()->routeIs('progress') ? 'is-active' : '' }}" href="{{ route('progress') }}" @if(request()->routeIs('progress')) aria-current="page" @endif><x-icon name="chart-no-axes-combined" /><span>Kemajuan</span></a>
                <a class="nav-link {{ request()->routeIs('achievements*') ? 'is-active' : '' }}" href="{{ route('achievements') }}" @if(request()->routeIs('achievements*')) aria-current="page" @endif><x-icon name="award" /><span>Pencapaian</span></a>
            </nav>
            <div class="sidebar-spacer"></div>
        </aside>
        <main class="main-content {{ $isReadingIndex ? 'reading-room-shell' : '' }}">
            <header class="topbar student-topbar-pill quiz-topbar">
                <button class="icon-button menu-toggle" type="button" aria-label="Buka navigasi" aria-controls="primary-navigation" aria-expanded="false" data-menu-toggle><x-icon name="menu" /></button>
                <div class="breadcrumb">
                    <a href="{{ route('dashboard') }}" class="quiz-home-link topbar-home-link" aria-label="Beranda"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-7h6v7" /></svg></a>
                    <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition-colors">Ruang belajar</a>
                    @hasSection('breadcrumb_items')
                        @yield('breadcrumb_items')
                    @else
                        <span>/</span><strong>@yield('breadcrumb', 'Halaman')</strong>
                    @endif
                </div>
                <div class="topbar-actions">
                    <span class="today-label"><x-icon name="calendar-days" />{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    @if ($isReadingIndex && $currentAuthUser?->role === 'student')
                        <span class="reading-stat-chip topbar-stat-chip stat-chip-xp" title="Total XP Anda"><x-icon name="star" /> {{ number_format($headerXp, 0, ',', '.') }} XP</span>
                        <span class="reading-stat-chip topbar-stat-chip stat-chip-streak" title="Rutinitas Belajar"><x-icon name="flame" /> Rutinitas {{ $headerStreak }} hari</span>
                    @endif
                    <x-notification-center />
                    <x-profile-dropdown />
                </div>
            </header>
            <div class="page-content stage-two-content {{ $isReadingIndex ? 'reading-page-content' : '' }}">
                @yield('content')
                <footer class="page-footer"><span>Terus bertanya, terus bertumbuh.</span><span>© 2026
                        SocratesRead</span></footer>
            </div>
        </main>
    </div>
    <script>
        (() => {
            const shell = document.querySelector('.app-shell');
            const sidebar = shell?.querySelector('.sidebar');
            const toggle = document.querySelector('[data-menu-toggle]');
            const close = document.querySelector('[data-menu-close]');
            if (!shell || !sidebar || !toggle || !close) return;
            const mobileNavigation = window.matchMedia('(max-width: 1024px)');
            const setOpen = (open, restoreFocus = true) => {
                const isOpen = mobileNavigation.matches && open;
                shell.classList.toggle('menu-open', isOpen);
                toggle.setAttribute('aria-expanded', String(isOpen));
                document.body.classList.toggle('menu-locked', isOpen);
                sidebar.inert = mobileNavigation.matches && !isOpen;
                if (isOpen && restoreFocus) sidebar.querySelector('.nav-link')?.focus({ preventScroll: true });
                else if (restoreFocus && sidebar.contains(document.activeElement) && toggle.getClientRects().length) toggle.focus({ preventScroll: true });
            };
            setOpen(false, false);
            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                setOpen(!shell.classList.contains('menu-open'));
            });
            close.addEventListener('click', () => setOpen(false));
            shell.querySelectorAll('.sidebar .nav-link, .sidebar .brand').forEach((link) => {
                link.addEventListener('click', () => {
                    if (mobileNavigation.matches) {
                        setTimeout(() => setOpen(false), 50);
                    }
                });
            });
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setOpen(false); });
            mobileNavigation.addEventListener('change', () => setOpen(false, false));
        })();
    </script>
    @stack('scripts')
</body>

</html>
