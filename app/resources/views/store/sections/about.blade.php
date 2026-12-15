{{-- Sobre nós: foto da loja + texto (Admin → Página inicial → seção "Sobre nós") --}}
<section class="about-sec" aria-labelledby="sobre-nos">
    <div class="page-width">
        <div class="about-sec__grid">
            <div class="about-sec__img">
                <img src="{{ $data['image'] }}" alt="Loja {{ setting('store.name') }} por dentro" width="1200" height="525" loading="lazy" decoding="async">
            </div>
            <div class="about-sec__text">
                @if ($data['eyebrow'])<p class="about-sec__eyebrow">{{ $data['eyebrow'] }}</p>@endif
                @if ($title)<h2 id="sobre-nos" class="about-sec__title">{{ $title }}</h2>@endif
                @foreach ($data['paragraphs'] as $p)<p>{{ $p }}</p>@endforeach
                @if ($data['button'] && $data['link'])<a href="{{ $data['link'] }}" class="about-sec__btn">{{ $data['button'] }}</a>@endif
            </div>
        </div>
    </div>
</section>
