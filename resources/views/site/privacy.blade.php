@extends('layouts.site', ['title' => __('site.pages.privacy.title').' — Izumrud', 'description' => __('site.pages.privacy.description')])

@section('content')
    <article class="container-x max-w-3xl pb-24 pt-36 sm:pt-44">
        <nav class="text-sm text-ink/55" aria-label="Breadcrumb"><a href="{{ route('site.home') }}" class="hover:text-emerald">Izumrud</a> / {{ __('site.pages.privacy.title') }}</nav>
        <h1 class="mt-6 text-5xl leading-tight text-emerald sm:text-6xl">{{ __('site.pages.privacy.title') }}</h1>
        <p class="mt-4 text-sm text-ink/55">{{ __('site.pages.privacy.updated', ['date' => '25.11.2026']) }}</p>
        <div class="mt-12 space-y-10">
            @foreach (__('site.pages.privacy.sections', ['months' => config('izumrud.privacy.retention_months')]) as $s)
                <section>
                    <h2 class="text-3xl text-emerald">{{ $s['h'] }}</h2>
                    <p class="lead mt-3">{{ str_replace(':months', config('izumrud.privacy.retention_months'), $s['p']) }}</p>
                </section>
            @endforeach
        </div>
    </article>
@endsection
