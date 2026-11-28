@extends('layouts.landing')

@section('title', 'Pesan Taksi Online')

@section('content')
    @include('landing.partials.hero')
    @include('landing.partials.stats')
    @include('landing.partials.fleet')
    @include('landing.partials.features')
    @include('landing.partials.how-to')

    @if ($testimonials->isNotEmpty())
        @include('landing.partials.testimonials')
    @endif

    @include('landing.partials.cta')
@endsection
