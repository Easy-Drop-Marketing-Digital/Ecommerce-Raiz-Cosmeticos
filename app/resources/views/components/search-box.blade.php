{{-- Campo de busca com painel de sugestões (cabeçalho, computador e celular) --}}
@props(['id', 'placeholder', 'mobile' => false])
<form action="{{ route('search') }}" method="get" role="search"
      class="header-search {{ $mobile ? 'header-search--mobile' : '' }}"
      x-data="searchBox(@js(route('search.suggest')))" @click.outside="close()" @keydown.escape="close(); $refs.input.blur()">
    <label for="{{ $id }}" class="sr-only">Buscar produtos</label>
    <input id="{{ $id }}" x-ref="input" name="q" type="search" placeholder="{{ $placeholder }}" autocomplete="off"
           x-model="q" @focus="focus()" @input="typed()" x-init="q = @js(request()->routeIs('search') ? (string) request('q') : '')"
           aria-controls="{{ $id }}-painel" :aria-expanded="open">
    <button type="submit" aria-label="Buscar"><x-ui-icon name="search" /></button>

    <div id="{{ $id }}-painel" class="search-panel" x-cloak x-show="open" x-transition.opacity.duration.150ms>
        {{-- Visto recentemente (só com o campo vazio) --}}
        <template x-if="!q.trim() && recent.length">
            <div class="search-panel__block">
                <div class="search-panel__head"><strong>Visto recentemente</strong><button type="button" @click="clearRecent()">Limpar</button></div>
                <div class="search-panel__grid">
                    <template x-for="p in recent" :key="p.url">
                        <a :href="p.url" class="search-item">
                            <span class="search-item__img"><img :src="p.image" :alt="p.title" decoding="async"></span>
                            <span class="search-item__brand" x-text="p.brand"></span>
                            <span class="search-item__title" x-text="p.title"></span>
                            <span class="search-item__price" x-text="p.pix ? p.pix + ' no PIX' : p.price"></span>
                        </a>
                    </template>
                </div>
            </div>
        </template>

        <div class="search-panel__block">
            <div class="search-panel__head"><strong x-text="q.trim() ? 'Produtos' : 'Mais vendidos'"></strong><span x-show="loading" class="search-panel__loading">buscando…</span></div>
            <div class="search-panel__grid" :class="loading && 'opacity-60'">
                <template x-for="p in products" :key="p.url">
                    <a :href="p.url" class="search-item">
                        <span class="search-item__img"><img :src="p.image" :alt="p.title" decoding="async"></span>
                        <span class="search-item__brand" x-text="p.brand"></span>
                        <span class="search-item__title" x-text="p.title"></span>
                        <span class="search-item__price" x-text="p.pix ? p.pix + ' no PIX' : p.price"></span>
                    </a>
                </template>
            </div>
            <p class="search-panel__empty" x-show="!loading && q.trim() && !products.length">Nenhum produto encontrado para “<span x-text="q"></span>”. Tente sérum, retinol ou protetor solar.</p>
        </div>

        <div class="search-panel__foot" x-show="q.trim() && products.length">
            <a :href="url" class="btn btn--brand" x-text="total > products.length ? `Ver todos os ${total} resultados` : 'Ver tudo'"></a>
        </div>
    </div>
</form>
