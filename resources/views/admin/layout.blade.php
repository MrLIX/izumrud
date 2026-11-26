<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Админка') — Izumrud</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite('resources/css/admin.css')
</head>
<body class="min-h-screen bg-cream font-sans text-ink antialiased">
    @auth
        <header class="bg-forest text-cream">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-5 py-4">
                <a href="{{ route('admin.dashboard') }}" class="text-xl font-semibold tracking-wide">Izumrud · admin</a>
                <nav class="flex flex-wrap gap-4 text-sm text-cream/80">
                    <a href="{{ route('admin.bookings.index') }}" class="hover:text-cream">Заявки</a>
                    <a href="{{ route('admin.reviews.index') }}" class="hover:text-cream">Отзывы</a>
                    <a href="{{ route('admin.gallery.index') }}" class="hover:text-cream">Галерея</a>
                    <a href="{{ route('admin.games.index') }}" class="hover:text-cream">Настольные игры</a>
                    <a href="{{ url('/') }}" target="_blank" class="hover:text-cream">Сайт ↗</a>
                </nav>
                <form method="POST" action="{{ route('admin.logout') }}" class="ml-auto">@csrf
                    <button class="text-sm text-cream/70 hover:text-cream">Выйти ({{ auth()->user()->name }})</button>
                </form>
            </div>
        </header>
    @endauth
    <main class="mx-auto max-w-6xl px-5 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl bg-sage/15 px-4 py-3 text-sm font-medium text-emerald" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
