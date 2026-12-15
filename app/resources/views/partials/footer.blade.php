@php
    $social = array_filter([
        'instagram' => setting('store.instagram'),
        'facebook' => setting('store.facebook'),
        'tiktok' => setting('store.tiktok'),
    ]);
    $legal = setting('store.legal_name');
    $cnpj = setting('store.cnpj');
    $wa = setting('store.whatsapp');
@endphp
<footer class="site-footer">
    <div class="page-width">
        <div class="site-footer__top">
            <div>
                <h3>Sobre a {{ setting('store.name') }}</h3>
                <p class="text-[14px] max-w-[320px] leading-relaxed">{{ setting('store.about', 'Selecionamos dermocosméticos e skincare reconhecidos mundialmente para uma rotina de cuidados sofisticada, focada em firmeza, luminosidade e beleza real.') }}</p>
                @if ($social)
                    <div class="site-footer__social">
                        @foreach ($social as $net => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ setting('store.name') }} no {{ ucfirst($net) }}"><x-ui-icon :name="$net" /></a>
                        @endforeach
                    </div>
                @endif
            </div>

            @foreach ($menus['footer'] ?? [] as $col)
                <div x-data="{ open: false }">
                    <h3>
                        <button type="button" class="w-full flex justify-between items-center md:pointer-events-none" @click="open = !open" :aria-expanded="open">
                            {{ $col['title'] }} <x-ui-icon name="chevron-down" class="w-4 h-4 md:hidden transition" ::class="open && 'rotate-180'" />
                        </button>
                    </h3>
                    <ul class="max-md:hidden" :class="open && '!block'">
                        @foreach ($col['items'] as $item)
                            <li><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            <div>
                <h3>Atendimento</h3>
                <ul class="site-footer__contact">
                    <li><x-ui-icon name="clock" /> {{ setting('store.hours') }}</li>
                    <li><x-ui-icon name="mail" /> <a href="mailto:{{ setting('store.email') }}">{{ setting('store.email') }}</a></li>
                    @if ($wa)
                        <li><x-ui-icon name="whatsapp" /> <a href="https://wa.me/55{{ preg_replace('/\D/', '', $wa) }}" target="_blank" rel="noopener">{{ $wa }}</a></li>
                    @endif
                    @if ($addr = setting('store.address'))<li><x-ui-icon name="pin" /> {{ $addr }}</li>@endif
                </ul>
            </div>
        </div>

        @php $site = preg_replace('/^www\./', '', parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost()); @endphp
        <div class="site-footer__mid">
            <div class="site-footer__pay">
                <h3>Formas de pagamento</h3>
                @include('partials.payment-icons')
            </div>

            <div class="footer-seals">
                <h3>Loja segura</h3>
                <div class="footer-seals__row">
                    <a class="footer-seal" href="https://transparencyreport.google.com/safe-browsing/search?url={{ $site }}&amp;hl=pt_BR" target="_blank" rel="noopener noreferrer">
                        <img src="{{ asset('images/selos/google-safe-browsing.webp') }}" alt="Google Safe Browsing" width="140" height="40" loading="lazy">
                    </a>
                    <a class="footer-seal" href="https://safeweb.norton.com/report?url={{ $site }}" target="_blank" rel="noopener noreferrer">
                        <img src="{{ asset('images/selos/norton-safe-web.webp') }}" alt="Norton Safe Web" width="123" height="28" loading="lazy">
                    </a>
                </div>
            </div>

            <div class="footer-ssl">
                <svg viewBox="0 0 32 32" aria-hidden="true"><rect x="6" y="14" width="20" height="14" rx="3.5" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M10.5 14v-3.5a5.5 5.5 0 0 1 11 0V14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><circle cx="16" cy="21" r="1.8" fill="currentColor"/></svg>
                <div>
                    <strong>Compra segura</strong>
                    <span>Site protegido por certificado SSL.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="site-footer__bottom">
        <div class="page-width">
            © {{ now()->year }} {{ setting('store.name') }}. Todos os direitos reservados.
            @if ($legal || $cnpj)
                <br>{{ $legal }}@if ($legal && $cnpj) · @endif @if ($cnpj)CNPJ {{ $cnpj }}@endif
            @endif
        </div>
    </div>
</footer>
