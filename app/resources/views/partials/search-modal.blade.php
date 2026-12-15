<div x-cloak x-show="$store.ui.search" class="overlay" x-transition.opacity @click="$store.ui.search = false"></div>
<div x-cloak x-show="$store.ui.search" x-transition class="fixed top-0 inset-x-0 z-[75] bg-white shadow-lg"
     @keydown.escape.window="$store.ui.search = false"
     x-effect="if ($store.ui.search) $nextTick(() => document.getElementById('q-modal')?.focus())">
    <div class="page-width flex items-center gap-3 py-4">
        <x-search-box id="q-modal" placeholder="O que você procura? Ex.: sérum, retinol, colágeno" />
        <button type="button" class="icon-btn" @click="$store.ui.search = false" aria-label="Fechar busca"><x-ui-icon name="close" /></button>
    </div>
</div>
