@extends('layouts.site', ['isHome' => true, 'preload' => $heroPreload ?? null])

@section('content')
    @include('site.sections.hero')
    @if (config('izumrud.season.new_year'))
        @include('site.sections.new-year')
    @endif
    @include('site.sections.air')
    @include('site.sections.about')
    @include('site.sections.house')
    @include('site.sections.gallery')
    @include('site.sections.family')
    @include('site.sections.reviews')
    @include('site.sections.faq')
    @include('site.sections.social')
    @include('site.sections.location')
    @include('site.sections.booking')
@endsection
