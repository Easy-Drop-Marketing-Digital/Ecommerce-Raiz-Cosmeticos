<div x-cloak x-show="$store.ui.menu" class="overlay" x-transition.opacity @click="$store.ui.menu = false"></div>
<aside x-cloak x-show="$store.ui.menu" class="drawer drawer--left menu-drawer"
       x-transition:enter="transition ease-out duration-250" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
       x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
       @keydown.escape.window="$store.ui.menu = false" aria-label="Menu">
    <div class="drawer__head">
        <span class="drawer__title">Menu</span>
        <button type="button" class="icon-btn" @click="$store.ui.menu = false" aria-label="Fechar menu"><x-ui-icon name="close" /></button>
    </div>
    <nav class="drawer__body">
        @foreach ($menus['main'] ?? [] as $item)
            @if ($item['children'])
                <div x-data="{ open: false }">
                    <button type="button" class="menu-drawer__toggle" @click="open = !open" :aria-expanded="open">
                        {{ $item['title'] }} <x-ui-icon name="chevron-down" class="w-4 h-4 transition" ::class="open && 'rotate-180'" />
                    </button>
                    <div x-show="open" x-collapse.duration.200ms class="menu-drawer__sub">
                        <a href="{{ $item['url'] }}">Ver tudo</a>
                        @foreach ($item['children'] as $child)
                            <a href="{{ $child['url'] }}">{{ $child['title'] }}</a>
                        @endforeach
                    </div>
                </div>
            @else
                <a href="{{ $item['url'] }}" class="flex items-center justify-between">{{ $item['title'] }} <x-ui-icon name="chevron-right" class="w-4 h-4 text-muted" /></a>
            @endif
        @endforeach
    </nav>
    <div class="drawer__foot">
        <a href="{{ route('account.index') }}" class="btn btn--dark btn--block"><x-ui-icon name="user" class="w-5 h-5" /> Minha conta</a>
    </div>
</aside>
