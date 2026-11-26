@php
    $seg = request()->segment(1);
    $loc = in_array($seg, config('izumrud.locales'), true) ? $seg : (in_array(request()->cookie('locale'), config('izumrud.locales'), true) ? request()->cookie('locale') : config('izumrud.default_locale'));
    app()->setLocale($loc);
    \Illuminate\Support\Facades\URL::defaults(['locale' => $loc]);
@endphp
@extends('layouts.site', ['title' => __('site.pages.not_found.title').' — Izumrud', 'description' => __('site.pages.not_found.text'), 'canonical' => route('site.home')])

@section('content')
    <section class="container-x flex min-h-[70vh] flex-col items-start justify-center pb-24 pt-36">
        <p class="font-display text-8xl text-sage/60">404</p>
        <h1 class="mt-4 text-5xl text-emerald">{{ __('site.pages.not_found.title') }}</h1>
        <p class="lead mt-4 max-w-xl">{{ __('site.pages.not_found.text') }}</p>
        <a href="{{ route('site.home') }}" class="btn-primary mt-8">{{ __('site.nav.home') }} <x-icon name="arrow" class="size-4" /></a>
    </section>
@endsection
