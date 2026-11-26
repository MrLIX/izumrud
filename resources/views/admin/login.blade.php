@extends('admin.layout')
@section('title', 'Вход')
@section('content')
    <div class="mx-auto mt-16 max-w-sm">
        <h1 class="text-center text-3xl font-semibold text-emerald">Izumrud</h1>
        <p class="mt-1 text-center text-sm text-ink/60">Вход для администратора</p>
        <form method="POST" action="{{ route('admin.login.attempt') }}" class="a-card mt-8 space-y-4">
            @csrf
            <div><label class="a-label" for="email">Email</label><input id="email" name="email" type="email" class="a-input" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
            <div><label class="a-label" for="password">Пароль</label><input id="password" name="password" type="password" class="a-input" required autocomplete="current-password"></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Запомнить меня</label>
            <button class="a-btn w-full">Войти</button>
        </form>
    </div>
@endsection
