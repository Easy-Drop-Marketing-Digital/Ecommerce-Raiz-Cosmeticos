{{--
    Página "Sobre Nós" completa. O texto de "Nossa história" vem do Admin → Páginas → Sobre Nós (editável);
    os dados da empresa abaixo são os do cadastro público do CNPJ (Receita Federal).
--}}
@php
    $empresa = [
        'razao' => 'FL - Comércio de Cosméticos e Perfumaria Ltda',
        'cnpj' => '08.038.966/0001-20',
        'fundacao' => \Illuminate\Support\Carbon::create(2006, 5, 26),
        'gestor' => 'Flávio Wires da Costa',
        'endereco' => 'Rua Obi, 96 – Betânia',
        'cidade' => 'Belo Horizonte – MG',
        'cep' => '30590-330',
    ];
    $anos = (int) $empresa['fundacao']->diffInYears(now());
    $mapa = 'https://www.google.com/maps/search/?api=1&query='.urlencode('Rua Obi, 96, Betânia, Belo Horizonte - MG, 30590-330');
    $foto = img_url('home/raiz-loja-interna-w1800.webp', 1800);
    $email = setting('store.email');
    $valores = [
        ['Originalidade', 'Trabalhamos só com produtos originais, de fornecedores e marcas de confiança.'],
        ['Transparência', 'Informação clara sobre cada produto, preço, prazo e política de troca.'],
        ['Cuidado', 'Cada pedido é conferido e embalado com atenção, como se fosse para alguém da família.'],
        ['Conhecimento', 'Indicamos produtos com base em ativos e necessidades reais da pele, sem promessas milagrosas.'],
        ['Respeito', 'Atendimento próximo e sincero, antes, durante e depois da compra.'],
        ['Responsabilidade', 'Respeitamos as indicações de uso de cada produto e orientamos procurar um dermatologista quando for o caso.'],
    ];
@endphp

<div class="ab">
    {{-- Topo --}}
    <section class="ab-hero">
        <img src="{{ $foto }}" alt="Loja {{ setting('store.name') }} por dentro" width="1800" height="788" fetchpriority="high">
        <div class="ab-hero__shade"></div>
        <div class="page-width ab-hero__text">
            <p class="ab__eyebrow ab__eyebrow--light">Sobre nós</p>
            <h1>Cuidado que começa na raiz</h1>
            <p>Há {{ $anos }} anos em Belo Horizonte, levando dermocosméticos e skincare originais a quem cuida da pele com seriedade.</p>
        </div>
    </section>

    {{-- Números --}}
    <section class="ab-facts">
        <div class="page-width ab-facts__grid">
            <div><b>{{ $empresa['fundacao']->year }}</b><span>ano de fundação</span></div>
            <div><b>{{ $anos }} anos</b><span>de mercado</span></div>
            <div><b>100%</b><span>produtos originais</span></div>
            <div><b>BH · MG</b><span>envio para todo o Brasil</span></div>
        </div>
    </section>

    {{-- História (editável no admin) --}}
    <section class="ab-sec">
        <div class="page-width ab-story">
            <div>
                <p class="ab__eyebrow">Nossa história</p>
                <h2 class="ab__h">De Belo Horizonte para todo o Brasil</h2>
            </div>
            <div class="rte ab-story__text">{!! $page->renderedContent() !!}</div>
        </div>
    </section>

    {{-- Propósito, missão, visão --}}
    <section class="ab-sec ab-sec--soft">
        <div class="page-width">
            <p class="ab__eyebrow ab__center">O que nos move</p>
            <h2 class="ab__h ab__center">Propósito, missão e visão</h2>
            <div class="ab-pillars">
                <article>
                    <h3>Propósito</h3>
                    <p>Ajudar cada pessoa a cuidar da própria pele com confiança, em qualquer idade, com produtos que realmente entregam o que prometem.</p>
                </article>
                <article>
                    <h3>Missão</h3>
                    <p>Selecionar os melhores dermocosméticos e o melhor do skincare coreano, com procedência garantida, preço justo e um atendimento que orienta de verdade.</p>
                </article>
                <article>
                    <h3>Visão</h3>
                    <p>Ser referência em skincare para pele madura no Brasil, reconhecida pela seriedade, pela curadoria e pela relação de confiança com cada cliente.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Valores --}}
    <section class="ab-sec">
        <div class="page-width">
            <p class="ab__eyebrow ab__center">Nossos valores</p>
            <h2 class="ab__h ab__center">No que acreditamos</h2>
            <div class="ab-values">
                @foreach ($valores as $i => [$titulo, $texto])
                    <div class="ab-values__item">
                        <span class="ab-values__n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3>{{ $titulo }}</h3>
                        <p>{{ $texto }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Quem está à frente + onde estamos --}}
    <section class="ab-sec ab-sec--soft">
        <div class="page-width ab-team">
            <div class="ab-card">
                <p class="ab__eyebrow">Gestão</p>
                <h2 class="ab__h ab__h--sm">Quem está à frente</h2>
                <p>A {{ setting('store.name') }} é administrada desde a fundação, em {{ $empresa['fundacao']->year }}, pelo sócio-administrador <b>{{ $empresa['gestor'] }}</b>.</p>
                <p>A mesma gestão acompanha de perto a escolha dos produtos, a relação com os fornecedores e o atendimento, para que a experiência seja a mesma na loja e no site.</p>
            </div>
            <div class="ab-card">
                <p class="ab__eyebrow">Onde estamos</p>
                <h2 class="ab__h ab__h--sm">Endereço</h2>
                <address>
                    {{ $empresa['endereco'] }}<br>
                    {{ $empresa['cidade'] }}<br>
                    CEP {{ $empresa['cep'] }}
                </address>
                <a href="{{ $mapa }}" target="_blank" rel="noopener" class="ab-btn ab-btn--outline">Ver no mapa</a>
                <dl class="ab-company">
                    <div><dt>Razão social</dt><dd>{{ $empresa['razao'] }}</dd></div>
                    <div><dt>CNPJ</dt><dd>{{ $empresa['cnpj'] }}</dd></div>
                    @if ($email)<div><dt>E-mail</dt><dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd></div>@endif
                </dl>
            </div>
        </div>
    </section>

    {{-- Chamada final --}}
    <section class="ab-cta">
        <div class="page-width">
            <h2>Encontre a rotina certa para a sua pele</h2>
            <p>Conheça os produtos mais escolhidos pelas nossas clientes ou fale com a nossa equipe.</p>
            <div class="ab-cta__btns">
                <a href="{{ url('/collections/mais-vendidos') }}" class="ab-btn">Ver mais vendidos</a>
                <a href="{{ url('/policies/contact-information') }}" class="ab-btn ab-btn--light">Fale com a gente</a>
            </div>
        </div>
    </section>
</div>
