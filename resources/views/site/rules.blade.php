@extends('layouts.site', ['title' => __('site.pages.rules.title').' — Izumrud', 'description' => __('site.pages.rules.description')])

@section('content')
    <article class="container-x max-w-3xl pb-24 pt-36 sm:pt-44">
        <nav class="text-sm text-ink/55" aria-label="Breadcrumb"><a href="{{ route('site.home') }}" class="hover:text-emerald">Izumrud</a> / {{ __('site.pages.rules.title') }}</nav>
        <h1 class="mt-6 text-5xl leading-tight text-emerald sm:text-6xl">{{ __('site.pages.rules.title') }}</h1>
        <p class="lead mt-6">{{ __('site.pages.rules.intro') }}</p>
        <ol class="mt-10 space-y-4">
            @foreach (__('site.pages.rules.items') as $i => $item)
                <li class="flex gap-5 rounded-2xl bg-white/70 p-5 ring-1 ring-emerald/8">
                    <span class="font-display text-2xl leading-none text-sage">{{ $i + 1 }}</span>
                    <span class="text-ink/85">{{ $item }}</span>
                </li>
            @endforeach
        </ol>
        <p class="mt-8 text-ink/65">{{ __('site.pages.rules.pending') }}</p>
        <a href="{{ route('site.home') }}#booking" data-track="booking_click" class="btn-primary mt-10">{{ __('site.hero.cta') }}</a>
    </article>
@endsection
