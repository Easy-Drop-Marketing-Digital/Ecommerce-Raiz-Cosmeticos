{{-- Blocos lado a lado com imagem, título, texto e botão --}}
<section class="section">
    <div class="page-width">
        @if ($title)<div class="section-title"><h2>{{ $title }}</h2></div>@endif
        <div class="tiles">
            @foreach ($tiles as $t)
                <div class="tile">
                    <img src="{{ $t['image'] }}" alt="{{ $t['title'] }}" width="900" height="900" loading="lazy" decoding="async">
                    <div class="tile__content">
                        @if ($t['title'])<h3>{{ $t['title'] }}</h3>@endif
                        @if ($t['text'])<p>{{ $t['text'] }}</p>@endif
                        @if ($t['button'] && $t['link'])<a href="{{ $t['link'] }}" class="btn btn--dark">{{ $t['button'] }}</a>@endif
                    </div>
                    @if ($t['link'])<a href="{{ $t['link'] }}" class="absolute inset-0 z-0" aria-label="{{ $t['title'] ?: $t['button'] }}"></a>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
