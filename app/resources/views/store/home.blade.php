@extends('layouts.store')

@section('title', setting('store.name').' | Skincare e dermocosméticos para pele madura')
@section('description', 'Dermocosméticos e skincare coreano originais para firmeza, rugas, manchas e hidratação: Eucerin, Medicube, Celimax e Dr. Melaxin. Desconto no PIX e envio para todo o Brasil.')

@section('content')
    @foreach ($sections as $idx => $section)
        @switch($section['type'])
            @case('slideshow')
                @include('store.sections.slideshow', ['slides' => $section['data'], 'settings' => $section['settings'], 'first' => $idx === 0])
                @break
            @case('hero')
                @include('store.sections.hero', ['data' => $section['data'], 'first' => $idx === 0])
                @break
            @case('image_tiles')
                @include('store.sections.image-tiles', ['tiles' => $section['data'], 'title' => $section['title']])
                @break
            @case('marquee')
                @include('store.sections.marquee', ['phrases' => $section['data']])
                @break
            @case('text_row')
                @include('store.sections.text-row', ['items' => $section['data']])
                @break
            @case('collection_list')
                @include('store.sections.collection-list', ['items' => $section['data'], 'title' => $section['title']])
                @break
            @case('product_list')
                @include('store.sections.product-list', ['list' => $section['data'], 'title' => $section['title']])
                @break
            @case('benefits')
                @include('store.sections.benefits', ['items' => $section['data']])
                @break
            @case('brand_list')
                @include('store.sections.brand-list', ['brands' => $section['data'], 'title' => $section['title']])
                @break
            @case('about')
                @include('store.sections.about', ['data' => $section['data'], 'title' => $section['title']])
                @break
        @endswitch
    @endforeach
@endsection
