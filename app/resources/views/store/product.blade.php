@extends('layouts.store')

{{--
    Página de produto no formato da Evora (validado pelo cliente):
    galeria | selos, nome, nota, preço, quantidade, comprar, abas da descrição e "Complete seu ritual";
    abaixo, a página de vendas do produto (products.sales_page), avaliações, dúvidas e "Você também pode gostar".
--}}

@php
    $first = $images[0]['src'] ?? null;
    $price = $selected['price'] ?? $product->min_price;
    $compare = $selected['compare'] ?? null;
    $off = discount_percent($price, $compare);
    $desc = trim(strip_tags((string) $product->description));
    $pixPct = pix_percent();
    $pix = pix_price($price);
    $brand = $product->brand;
    $page = $salesPage ?? [];
    $tabs = $page['tabs'] ?? [];
    if (! $tabs && $product->description) {
        $tabs = [['title' => 'Descrição', 'html' => $product->description]];
    }
    $sections = collect($page['sections'] ?? []);
    $faqs = $sections->where('type', 'faq');
    $blocks = $sections->reject(fn ($s) => $s['type'] === 'faq');
@endphp

@section('title', ($product->seo_title ?: $product->title).' | '.setting('store.name'))
@section('description', $product->seo_description ?: \Illuminate\Support\Str::limit($desc, 160))
@section('canonical', route('product.show', $product->slug))
@section('og_type', 'product')
@if ($first)@section('og_image', $first)@endif

@push('head')
    @php $viewItem = ['items' => [['variant_id' => $selected['id'] ?? null, 'content_id' => $selected['content_id'] ?? null, 'name' => $product->title, 'price' => $price, 'quantity' => 1]]]; @endphp
    <script>sdq.push(['view_item', @json($viewItem)]);</script>
    {{-- "Visto recentemente" (busca e fim da página; fica só no navegador do cliente) --}}
    <script>window.addEventListener('load', () => window.rememberProduct && window.rememberProduct(@js([
        'title' => $product->title, 'brand' => $product->brand?->name, 'url' => route('product.show', $product->slug),
        'image' => $images[0]['thumb'] ?? img_url(null), 'price' => money($price), 'pix' => $pix ? money($pix) : null,
        'compare' => $compare ? money($compare) : null,
    ])));</script>
    <meta property="product:price:amount" content="{{ number_format($price / 100, 2, '.', '') }}">
    <meta property="product:price:currency" content="BRL">
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->title,
        'description' => \Illuminate\Support\Str::limit($desc, 5000),
        'image' => array_column(array_slice($images, 0, 10), 'src'),
        'sku' => $selected['sku'] ?? (string) $product->id,
        'brand' => ['@type' => 'Brand', 'name' => $brand?->name ?? setting('store.name')],
        'aggregateRating' => $reviews['count'] > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => round($reviews['avg'], 1), 'reviewCount' => $reviews['count'], 'bestRating' => 5, 'worstRating' => 1] : null,
        'review' => array_map(fn ($r) => ['@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $r['author']], 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r['rating'], 'bestRating' => 5], 'reviewBody' => $r['body']], array_slice($reviews['items'], 0, 5)) ?: null,
        'offers' => array_map(fn ($v) => [
            '@type' => 'Offer',
            'url' => route('product.show', $product->slug).'?variant='.$v['id'],
            'sku' => $v['sku'] ?: (string) $v['id'],
            'priceCurrency' => 'BRL',
            'price' => number_format($v['price'] / 100, 2, '.', ''),
            'availability' => $v['available'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => ['@type' => 'Organization', 'name' => setting('store.name')],
        ], array_slice($variants, 0, 100)),
    ], fn ($v) => $v !== null), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div x-data="productPage(@js([
    'productId' => $product->id,
    'options' => $options,
    'variants' => $variants,
    'selected' => $selected,
    'fallbackPrice' => $product->min_price,
]))">
    <div class="page-width">
        <div class="evp">
            {{-- Galeria: foto grande + miniaturas embaixo --}}
            <div class="evp__gallery">
                <div class="evp__slides" x-ref="slides" @scroll.debounce.80ms="onScrollSlides">
                    @foreach ($images as $k => $img)
                        <div class="evp__slide">
                            <img src="{{ $img['src'] }}" @if ($img['srcset'] ?? null) srcset="{{ $img['srcset'] }}" sizes="(min-width: 990px) 50vw, 100vw" @endif alt="{{ $img['alt'] }}" width="1200" height="1200"
                                 @if ($k === 0) fetchpriority="high" loading="eager" @else loading="lazy" @endif decoding="async">
                        </div>
                    @endforeach
                </div>
                @if (count($images) > 1)
                    <div class="evp__thumbs" role="tablist" aria-label="Fotos do produto">
                        @foreach ($images as $k => $img)
                            <button type="button" @click="img = {{ $k }}" :aria-current="img === {{ $k }}" aria-label="Foto {{ $k + 1 }}">
                                <img src="{{ $img['thumb'] }}" alt="" width="90" height="90" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Informações e compra --}}
            <div class="evp__info">
                @if (! empty($page['badges']))
                    <div class="evp__badges">@foreach ($page['badges'] as $b)<span>{{ $b }}</span>@endforeach</div>
                @endif
                <h1 class="evp__title">{{ $product->title }}</h1>
                @if ($reviews['count'] > 0)
                    <a href="#avaliacoes" class="evp__rating"><x-stars :value="$reviews['avg']" :size="15" /> {{ number_format($reviews['avg'], 1, ',', '') }} ( {{ number_format($reviews['count'], 0, ',', '.') }} avaliações )</a>
                @endif

                <span class="evp__off" x-show="off" x-text="off + '% OFF'" @if (! $off) x-cloak @endif>{{ $off ? $off.'% OFF' : '' }}</span>
                <div class="evp__price">
                    <span x-text="money(price)">{{ money($price) }}</span>
                    <s x-show="compare" x-text="compare ? money(compare) : ''" @if (! $compare) x-cloak @endif>{{ $compare ? money($compare) : '' }}</s>
                </div>
                @if ($pix)
                    <p class="evp__pix"><x-ui-icon name="pix" /> <b x-text="money(Math.round(price * {{ (100 - $pixPct) / 100 }}))">{{ money($pix) }}</b> no PIX ({{ rtrim(rtrim(number_format($pixPct, 1, ',', ''), '0'), ',') }}% OFF)</p>
                @endif
                {{-- Parcelas conforme Admin → Configurações → Pagamentos (Nixfy) --}}
                @php
                    $instCfg = [
                        'max' => (int) setting('nixfy.max_installments', 12),
                        'free' => (int) setting('nixfy.interest_free_installments', 1),
                        'rate' => (float) str_replace(',', '.', (string) setting('nixfy.installment_rate', '2.9')),
                        'min' => (int) round((float) str_replace(',', '.', (string) setting('nixfy.min_installment_value', '5')) * 100),
                    ];
                    $freePlan = collect($plan)->where('interest', false)->last();
                    $topPlan = end($plan);
                    if ($freePlan && $freePlan['n'] > 1) {
                        $cardLine = 'ou em até <b>'.$freePlan['n'].'x de '.money($freePlan['value']).'</b> sem juros';
                    } elseif ($topPlan['interest'] ?? false) {
                        $cardLine = 'ou até <b>'.$topPlan['n'].'x de '.money($topPlan['value']).'</b> no cartão';
                    } else {
                        $cardLine = 'ou <b>'.money($price).'</b> no cartão de crédito';
                    }
                @endphp
                <p class="evp__pix evp__card" x-data="{ cfg: @js($instCfg), get line() {
                        const p = window.parcelas(price, this.cfg);
                        if (p.free) return 'ou em até <b>' + p.free.n + 'x de ' + money(p.free.value) + '</b> sem juros';
                        if (p.top && p.top.interest) return 'ou até <b>' + p.top.n + 'x de ' + money(p.top.value) + '</b> no cartão';
                        return 'ou <b>' + money(price) + '</b> no cartão de crédito';
                    } }"><x-ui-icon name="card" /> <span x-html="line">{!! $cardLine !!}</span></p>

                @foreach ($options as $oi => $opt)
                    <div class="evp__opt">
                        <p class="evp__opt-label">{{ $opt['name'] }} <span x-text="selected[{{ $oi }}]"></span></p>
                        <div class="evp__opt-values" role="radiogroup" aria-label="{{ $opt['name'] }}">
                            @foreach ($opt['values'] as $val)
                                <button type="button" role="radio" @click="pick({{ $oi }}, @js($val))"
                                        :aria-checked="selected[{{ $oi }}] === @js($val)"
                                        :class="!isAvailable({{ $oi }}, @js($val)) && 'is-unavailable'">{{ $val }}</button>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="evp__buy" x-ref="buy">
                    <div class="evp__qty" aria-label="Quantidade">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" aria-label="Diminuir quantidade"><x-ui-icon name="minus" /></button>
                        <input type="number" min="1" max="99" x-model.number="qty" aria-label="Quantidade" inputmode="numeric">
                        <button type="button" @click="qty = Math.min(99, qty + 1)" aria-label="Aumentar quantidade"><x-ui-icon name="plus" /></button>
                    </div>
                    <button type="button" class="evp__add" @click="buy" :disabled="$store.cart.busy || !available">
                        <span x-show="available">Adicionar ao carrinho</span>
                        <span x-show="!available" x-cloak>Esgotado</span>
                    </button>
                </div>

                @if ($tabs)
                    <div class="evp__tabs">
                        @foreach ($tabs as $t)
                            <details class="evp-acc">
                                <summary>{{ $t['title'] }} <x-ui-icon name="chevron-down" /></summary>
                                <div class="evp-acc__body rte">{!! lazy_media($t['html']) !!}</div>
                            </details>
                        @endforeach
                    </div>
                @endif

                @if ($upsell->isNotEmpty())
                    <div class="evp__upsell" x-data="{ i: 0, n: {{ $upsell->count() }} }">
                        <div class="evp__upsell-head">
                            <p>Complete seu ritual:</p>
                            @if ($upsell->count() > 1)
                                <div class="evp__upsell-nav">
                                    <button type="button" @click="i = (i + n - 1) % n" aria-label="Anterior"><x-ui-icon name="chevron-left" /></button>
                                    <button type="button" @click="i = (i + 1) % n" aria-label="Próximo"><x-ui-icon name="chevron-right" /></button>
                                </div>
                            @endif
                        </div>
                        @foreach ($upsell as $k => $u)
                            <div class="evp__upsell-item" x-show="i === {{ $k }}" @if ($k > 0) x-cloak @endif>
                                <a href="{{ $u['url'] }}" class="evp__upsell-img"><img src="{{ $u['image'] }}" alt="{{ $u['alt'] }}" width="120" height="120" loading="lazy"></a>
                                <div class="evp__upsell-info">
                                    <a href="{{ $u['url'] }}">{{ $u['title'] }}</a>
                                    <p>{{ money($u['price']) }} @if ($u['compare'])<s>{{ money($u['compare']) }}</s>@endif</p>
                                </div>
                                @if ($u['single_variant_id'] && ! $u['sold_out'])
                                    <button type="button" class="evp__upsell-add" @click="$store.cart.add({{ $u['single_variant_id'] }}, 1, { productId: {{ $u['id'] }}, price: {{ $u['price'] }} })" :disabled="$store.cart.busy" aria-label="Adicionar {{ $u['title'] }} ao carrinho"><x-ui-icon name="cart" /></button>
                                @else
                                    <a href="{{ $u['url'] }}" class="evp__upsell-add" aria-label="Ver {{ $u['title'] }}"><x-ui-icon name="chevron-right" /></a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Página de vendas do produto --}}
    @foreach ($blocks as $s)
        @include('store.partials.sales-section', ['s' => $s])
    @endforeach

    {{-- Avaliações --}}
    @if ($reviews['count'] > 0)
        <section id="avaliacoes" class="evr scroll-mt-32" x-data="reviewsPages(@js($reviews))">
            <div class="page-width">
                <h2 class="evr__title">Opiniões dos Clientes</h2>
                <div class="evr__bar">
                    <span class="evr__tab">Avaliações ({{ number_format($reviews['count'], 0, ',', '.') }})</span>
                    <span class="evr__range" x-text="range"></span>
                </div>
                <div class="evr__grid">
                    <aside class="evr__summary">
                        <p class="evr__avg">{{ number_format($reviews['avg'], 1, ',', '') }}<small>/5</small></p>
                        <x-stars :value="$reviews['avg']" :size="22" />
                        <p class="evr__count">De {{ number_format($reviews['count'], 0, ',', '.') }} avaliações</p>
                        <p class="evr__dist-title">Avaliações dos Clientes</p>
                        @foreach ($reviews['dist'] as $star => $n)
                            <button type="button" class="evr__dist" @click="filter({{ $star }})" :class="rating === {{ $star }} && 'is-on'">
                                <span>{{ $star }} ★</span>
                                <span class="evr__dist-bar"><span style="width: {{ $reviews['count'] ? round($n * 100 / $reviews['count']) : 0 }}%"></span></span>
                                <span>{{ $n }}</span>
                            </button>
                        @endforeach
                        <button type="button" class="evr__all" x-show="rating" x-cloak @click="filter(null)">Ver todas as notas</button>
                    </aside>
                    <div>
                        <div class="evr__list" :class="loading && 'opacity-50'">
                            <template x-for="r in items" :key="r.id">
                                <article class="evr__card">
                                    <p class="evr__author"><span x-text="r.author"></span> <span class="evr__verified" x-show="r.verified">Verificado ✓</span></p>
                                    <span class="stars" style="--size: 15px"><span class="stars__fill" :style="`width: ${r.rating * 20}%`"></span></span>
                                    <p class="evr__body" x-show="r.body" x-text="r.body"></p>
                                    <template x-if="r.images.length">
                                        <a :href="r.images[0]" target="_blank" rel="noopener" class="evr__photo">
                                            <img :src="r.thumbs[0]" alt="Foto enviada pela cliente" loading="lazy">
                                            <span x-show="r.images.length > 1" x-text="r.images.length"></span>
                                        </a>
                                    </template>
                                    <time class="evr__date" x-show="r.date" x-text="r.date"></time>
                                    <div class="review__reply" x-show="r.reply"><strong>Resposta da {{ setting('store.name') }}:</strong> <span x-text="r.reply"></span></div>
                                </article>
                            </template>
                            <p class="evr__empty" x-show="!items.length && !loading">Nenhuma avaliação com essa nota.</p>
                        </div>
                        <nav class="evr__pages" x-show="last > 1" aria-label="Páginas das avaliações">
                            <button type="button" @click="go(page - 1)" :disabled="page <= 1" aria-label="Anterior">«</button>
                            <template x-for="p in pages" :key="p">
                                <button type="button" @click="go(p)" :aria-current="p === page" x-text="p"></button>
                            </template>
                            <button type="button" @click="go(page + 1)" :disabled="page >= last" aria-label="Próxima">»</button>
                        </nav>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @foreach ($faqs as $s)
        @include('store.partials.sales-section', ['s' => $s])
    @endforeach

    {{-- Você também pode gostar! | Recém visto --}}
    @if ($related->isNotEmpty())
        <section class="evp-related" x-data="recentTabs(@js(route('product.show', $product->slug)))">
            <div class="page-width">
                <div class="evp-related__tabs" role="tablist">
                    <button type="button" role="tab" :aria-selected="tab === 'rel'" @click="tab = 'rel'">Você também pode gostar!</button>
                    <button type="button" role="tab" :aria-selected="tab === 'recent'" @click="tab = 'recent'" x-show="recent.length" x-cloak>Recém visto</button>
                </div>
                <div class="scroller-wrap" x-data="scroller" x-show="tab === 'rel'">
                    <button type="button" class="scroller-arrow scroller-arrow--prev" @click="scroll(-1)" aria-label="Anteriores"><x-ui-icon name="chevron-left" class="w-4 h-4" /></button>
                    <div class="scroller scroller--products" x-ref="track">
                        @foreach ($related as $p)<x-product-card :p="$p" />@endforeach
                    </div>
                    <button type="button" class="scroller-arrow scroller-arrow--next" @click="scroll(1)" aria-label="Próximos"><x-ui-icon name="chevron-right" class="w-4 h-4" /></button>
                </div>
                <div class="evp-recent" x-show="tab === 'recent'" x-cloak>
                    <template x-for="p in recent" :key="p.url">
                        <a :href="p.url" class="evp-recent__item">
                            <img :src="p.image" :alt="p.title" loading="lazy">
                            <span x-text="p.title"></span>
                            <b x-text="p.price"></b>
                        </a>
                    </template>
                </div>
            </div>
        </section>
    @endif

    {{-- Barra fixa de compra --}}
    <div class="sticky-atc evp-sticky" x-cloak x-show="showSticky" x-transition.opacity>
        <div class="flex-1 min-w-0">
            <p class="evp-sticky__title">{{ $product->title }}</p>
            <p class="evp-sticky__price"><span x-text="money(price)"></span> <s x-show="compare" x-text="compare ? money(compare) : ''"></s></p>
        </div>
        <button type="button" class="evp-sticky__btn" @click="buy" :disabled="$store.cart.busy || !available">Adicionar ao carrinho</button>
    </div>
</div>
@endsection
