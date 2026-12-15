{{-- Um bloco da página de vendas do produto (products.sales_page.sections). scheme 1 = fundo da página, 2 = escuro, 3 = rosado. --}}
@php $scheme = 'evs--s'.($s['scheme'] ?? 1); @endphp
@switch($s['type'])
    @case('rich_text')
        <section class="evs evs-text {{ $scheme }}">
            <div class="page-width evs-text__inner">
                @if ($s['heading'])<h2 class="evs__h">{{ $s['heading'] }}</h2>@endif
                @if ($s['html'])<div class="rte evs-text__body">{!! lazy_media($s['html']) !!}</div>@endif
            </div>
        </section>
        @break

    @case('image_text')
        <section class="evs evs-split {{ $scheme }} {{ $s['image_right'] ? 'evs-split--right' : '' }}">
            <div class="evs-split__img">
                @if ($s['image'])<img src="{{ img_url($s['image'], 1200) }}" alt="{{ $s['heading'] ?: $product->title }}" loading="lazy" decoding="async">@endif
            </div>
            <div class="evs-split__text">
                @if ($s['heading'])<h2 class="evs__h evs__h--left">{{ $s['heading'] }}</h2>@endif
                <div class="rte">{!! lazy_media($s['html']) !!}</div>
            </div>
        </section>
        @break

    @case('columns')
        <section class="evs evs-cols {{ $scheme }}">
            <div class="page-width {{ $s['heading'] ? 'evs-cols--narrow' : '' }}">
                @if ($s['heading'])<h2 class="evs__h evs__h--left">{{ $s['heading'] }}</h2>@endif
                @if ($s['html'])<div class="rte evs-cols__desc">{!! $s['html'] !!}</div>@endif
                <div class="evs-cols__grid" style="--cols: {{ min(3, max(1, count($s['items']))) }}">
                    @foreach ($s['items'] as $it)
                        <div class="evs-cols__item">
                            @if ($it['image'])<img src="{{ img_url($it['image'], 900) }}" alt="{{ $it['heading'] }}" loading="lazy" decoding="async">@endif
                            @if ($it['heading'])<h3>{{ $it['heading'] }}</h3>@endif
                            <div class="rte">{!! $it['html'] !!}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @break

    @case('accordions')
        <section class="evs evs-acc">
            <div class="evs-narrow">
                @foreach ($s['items'] as $it)
                    <details class="evp-acc evp-acc--caps">
                        <summary>{{ $it['title'] }} <x-ui-icon name="chevron-down" /></summary>
                        <div class="evp-acc__body rte">{!! lazy_media($it['html']) !!}</div>
                    </details>
                @endforeach
            </div>
        </section>
        @break

    @case('faq')
        <section class="evs evs-faq {{ $scheme }}">
            <div class="evs-narrow">
                <h2 class="evs__h evs__h--left">{{ $s['heading'] ?: 'Perguntas frequentes' }}</h2>
                @foreach ($s['items'] as $it)
                    <details class="evp-acc evp-acc--caps evp-acc--faq">
                        <summary>{{ $it['q'] }} <x-ui-icon name="chevron-down" /></summary>
                        <div class="evp-acc__body rte">{!! $it['html'] !!}</div>
                    </details>
                @endforeach
            </div>
        </section>
        @break

    @case('proof')
        <section class="evs evs-proof {{ $scheme }}">
            <div class="page-width evs-proof__grid">
                @foreach ($s['stats'] as $st)
                    @php $pct = (int) preg_replace('/\D/', '', $st['value']); @endphp
                    <div class="evs-proof__item">
                        <span class="evs-proof__ring" style="--p: {{ min(100, $pct) }}">{{ $st['value'] }}</span>
                        <p>{{ $st['text'] }}</p>
                    </div>
                @endforeach
            </div>
            @if ($s['tags'])
                <div class="evs-proof__marquee" aria-hidden="true">
                    <div class="evs-proof__track">
                        @for ($r = 0; $r < 4; $r++)@foreach ($s['tags'] as $t)<span>{{ $t }}</span>@endforeach @endfor
                    </div>
                </div>
            @endif
        </section>
        @break

    @case('compare')
        <section class="evs evs-cmp {{ $scheme }}">
            <div class="evs-narrow evs-narrow--sm">
                <h2 class="evs__h evs__h--left">{{ $s['heading'] }}</h2>
                <div class="evs-cmp__scroll">
                    <table>
                        <thead><tr><th></th>@foreach ($s['cols'] as $k => $c)<th class="{{ $k === 0 ? 'is-us' : '' }}">{{ $c }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($s['rows'] as $row)
                                <tr>@foreach ($row as $k => $cell)@if ($k === 0)<th scope="row">{{ $cell }}</th>@else<td class="{{ $k === 1 ? 'is-us' : '' }}">{{ $cell }}</td>@endif @endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        @break
@endswitch
