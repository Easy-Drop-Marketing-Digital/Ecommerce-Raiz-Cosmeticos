@php
    $logo = setting('store.logo');
    $nav = $menus['main'] ?? [];
    $here = url()->current();
    // faixa do topo: texto livre do admin (Configurações → Dados da loja) ou mensagens montadas com as regras reais da loja
    $freeAbove = \App\Models\ShippingMethod::where('is_active', true)->whereNotNull('free_above')->min('free_above');
    $pix = pix_percent();
    $parcelas = (int) setting('nixfy.interest_free_installments', 1);
    $announce = array_values(array_filter(array_map('trim', explode('|', (string) setting('store.announcement')))));
    if (! $announce) {
        $announce = array_values(array_filter([
            \App\Models\ShippingMethod::where('is_active', true)->where('price', 0)->exists() ? 'FRETE GRÁTIS para todo o Brasil'
                : ($freeAbove ? 'FRETE GRÁTIS acima de '.money((int) $freeAbove) : null),
            $pix > 0 ? rtrim(rtrim(number_format($pix, 1, ',', ''), '0'), ',').'% OFF no PIX' : null,
            $parcelas > 1 ? "Até {$parcelas}x sem juros no cartão" : null,
        ]));
    }
@endphp
@if ($announce)
    <div class="topbar" x-data="{ i: 0, n: {{ count($announce) }} }" x-init="n > 1 && setInterval(() => i = (i + 1) % n, 4500)">
        <div class="page-width topbar__inner">
            @foreach ($announce as $k => $msg)
                <span class="topbar__msg" x-show="i === {{ $k }}" @if ($k) x-cloak @endif>{{ $msg }}</span>
            @endforeach
        </div>
    </div>
@endif

<header class="site-header">
    <div class="page-width site-header__inner">
        {{-- Esquerda: menu + busca (celular) | logo (computador) --}}
        <div class="site-header__left">
            <button type="button" class="icon-btn site-header__burger" @click="$store.ui.menu = true" aria-label="Abrir menu"><x-ui-icon name="menu" /></button>
            <button type="button" class="icon-btn lg:!hidden" @click="$store.ui.search = true" aria-label="Buscar"><x-ui-icon name="search" /></button>
            <a href="{{ route('home') }}" class="site-header__logo hidden lg:block" aria-label="{{ setting('store.name') }} — página inicial">
                @if ($logo)<img src="{{ img_url($logo) }}" alt="{{ setting('store.name') }}" width="190" height="48">@else<span class="logo-text">{{ setting('store.name') }}</span>@endif
            </a>
        </div>

        {{-- Centro: logo (celular) | menu (computador) --}}
        <div class="site-header__center">
            <a href="{{ route('home') }}" class="site-header__logo lg:hidden" aria-label="{{ setting('store.name') }} — página inicial">
                @if ($logo)<img src="{{ img_url($logo) }}" alt="{{ setting('store.name') }}" width="150" height="38">@else<span class="logo-text">{{ setting('store.name') }}</span>@endif
            </a>
            <nav class="site-nav" aria-label="Menu principal">
                @foreach ($nav as $item)
                    @if ($item['children'])
                        <div class="site-nav__item" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @keydown.escape="open = false">
                            <a href="{{ $item['url'] }}" class="site-nav__link" @focus="open = true" @if ($item['url'] === $here) aria-current="page" @endif>{{ $item['title'] }} <x-ui-icon name="chevron-down" class="!w-3 !h-3" /></a>
                            <div class="site-nav__drop" x-cloak x-show="open" x-transition.opacity>
                                @foreach ($item['children'] as $child)
                                    <a href="{{ $child['url'] }}" @if ($child['url'] === $here) aria-current="page" @endif>{{ $child['title'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ $item['url'] }}" class="site-nav__link" @if ($item['url'] === $here) aria-current="page" @endif>{{ $item['title'] }}</a>
                    @endif
                @endforeach
            </nav>
        </div>

        {{-- Direita: conta, busca (computador), carrinho --}}
        <div class="site-header__right">
            <a href="{{ route('account.index') }}" class="icon-btn" aria-label="Minha conta"><x-ui-icon name="user" /></a>
            <button type="button" class="icon-btn !hidden lg:!inline-flex" @click="$store.ui.search = true" aria-label="Buscar"><x-ui-icon name="search" /></button>
            <button type="button" class="icon-btn" @click="$store.cart.open = true" aria-label="Abrir carrinho">
                <x-ui-icon name="bag" />
                <span class="cart-count" x-cloak x-show="$store.cart.data.count > 0" x-text="$store.cart.data.count"></span>
            </button>
        </div>
    </div>
</header>
