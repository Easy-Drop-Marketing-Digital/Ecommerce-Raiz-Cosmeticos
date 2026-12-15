@props(['p', 'center' => false, 'eager' => false])
@php $isKit = (bool) preg_match('/^(kit|pack|combo)\b/i', $p['title']); @endphp
<div @class(['card', 'card--center' => $center])>
    <a href="{{ $p['url'] }}" class="card__media" aria-label="{{ $p['title'] }}">
        <img src="{{ $p['image'] }}" @if ($p['srcset'] ?? null) srcset="{{ $p['srcset'] }}" sizes="(min-width: 990px) 22vw, 47vw" @endif alt="{{ $p['alt'] }}" width="600" height="600" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">
        @if ($p['image_hover'])
            <img src="{{ $p['image_hover'] }}" @if ($p['srcset_hover'] ?? null) srcset="{{ $p['srcset_hover'] }}" sizes="(min-width: 990px) 22vw, 47vw" @endif alt="" class="card__hover" width="600" height="600" loading="lazy" decoding="async">
        @endif
        @if ($p['sold_out'])
            <span class="badge-soldout">Esgotado</span>
        @elseif ($p['off'])
            <span class="badge-off">Economize {{ $p['off'] }}%</span>
        @endif
        @if ($isKit)<span class="badge-kit">Kit</span>@endif
    </a>
    <div class="card__info">
        {{-- Igual à Evora: só o nome e, embaixo, preço + preço cheio riscado --}}
        <a href="{{ $p['url'] }}"><h3 class="card__title">{{ $p['title'] }}</h3></a>
        <div class="card__price card__price--ev">
            <span class="card__now">{{ money($p['price']) }}</span>
            @if ($p['compare'])<s class="card__was">{{ money($p['compare']) }}</s>@endif
        </div>
        <div class="card__buy">
            @if ($p['sold_out'])
                <a href="{{ $p['url'] }}" class="btn btn--outline">Ver produto</a>
            @elseif ($p['single_variant_id'])
                <button type="button" class="btn btn--brand" @click.prevent="$store.cart.add({{ $p['single_variant_id'] }}, 1, { productId: {{ $p['id'] }} })" :disabled="$store.cart.busy">Adicionar ao carrinho</button>
            @else
                <a href="{{ $p['url'] }}" class="btn btn--brand">Escolher opção</a>
            @endif
        </div>
    </div>
</div>
