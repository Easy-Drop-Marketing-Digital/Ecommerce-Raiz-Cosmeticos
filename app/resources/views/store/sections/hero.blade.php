{{-- Banner grande com título, texto e botão (padrão Evora). Imagem do computador e do celular separadas. --}}
@php $h = $data; @endphp
<section @class(['hero', 'hero--center' => ($h['align'] ?? '') === 'center', 'hero--short' => ! $first])>
    <picture class="hero__media">
        @if ($h['mobile'])<source media="(max-width: 749px)" srcset="{{ $h['mobile'] }}">@endif
        <img src="{{ $h['desktop'] }}" alt="{{ $h['title'] }}" width="1920" height="1080" @if ($first) fetchpriority="high" loading="eager" @else loading="lazy" @endif decoding="async">
    </picture>
    <div class="page-width hero__inner">
        <div class="hero__content">
            @if ($h['title'])@if ($first)<h1>{{ $h['title'] }}</h1>@else<h2>{{ $h['title'] }}</h2>@endif @endif
            @if ($h['text'])<p>{{ $h['text'] }}</p>@endif
            @if ($h['button'] && $h['link'])<a href="{{ $h['link'] }}" class="btn btn--dark">{{ $h['button'] }}</a>@endif
        </div>
    </div>
</section>
