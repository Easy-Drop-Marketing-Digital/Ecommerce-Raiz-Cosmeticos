{{-- Faixa com frases rolando (repete a lista para o movimento não ter emenda) --}}
<div class="marquee" aria-label="{{ implode(' · ', $phrases) }}">
    <div class="marquee__track" aria-hidden="true">
        @for ($r = 0; $r < 2; $r++)
            @foreach (array_merge($phrases, $phrases) as $phrase)<span>{{ $phrase }}</span>@endforeach
        @endfor
    </div>
</div>
