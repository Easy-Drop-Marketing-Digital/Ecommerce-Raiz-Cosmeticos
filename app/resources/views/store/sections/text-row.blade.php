{{-- Colunas de texto (ex.: Curadoria premium · Produtos originais · Foco em pele madura) --}}
<section class="section">
    <div class="page-width">
        <div class="text-row">
            @foreach ($items as $it)
                <div>
                    <h3>{{ $it['title'] }}</h3>
                    @if ($it['text'])<p>{{ $it['text'] }}</p>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
