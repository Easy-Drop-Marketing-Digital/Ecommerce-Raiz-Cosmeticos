{{-- Formulário da página Contato: salva no painel (Mensagens de contato) e avisa a loja por e-mail --}}
<section id="formulario-contato" class="panel p-5 sm:p-7 mb-10 scroll-mt-28">
    <h2 class="!mt-0 text-[20px] font-bold">Envie sua mensagem</h2>
    <p class="text-[14px] text-gray-600 mt-1 mb-5">Preencha os campos abaixo e nossa equipe responde pelo e-mail ou WhatsApp informado.</p>

    @if (session('contact_ok'))
        <div class="rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-[14px] mb-5" role="status">
            Mensagem enviada! Obrigada pelo contato, vamos responder o quanto antes.
        </div>
    @endif

    <form method="post" action="{{ route('contact.send') }}" class="grid gap-4 sm:grid-cols-2">
        @csrf
        <div class="hidden" aria-hidden="true"><label>Não preencha <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <label class="block"><span class="text-[12.5px] text-gray-600">Nome *</span>
            <input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="w-full h-12 border border-line rounded-lg px-3 outline-none focus:border-black">
            @error('name')<span class="text-danger text-[12.5px]">{{ $message }}</span>@enderror</label>
        <label class="block"><span class="text-[12.5px] text-gray-600">E-mail *</span>
            <input name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" class="w-full h-12 border border-line rounded-lg px-3 outline-none focus:border-black">
            @error('email')<span class="text-danger text-[12.5px]">{{ $message }}</span>@enderror</label>
        <label class="block"><span class="text-[12.5px] text-gray-600">WhatsApp</span>
            <input name="phone" value="{{ old('phone') }}" maxlength="30" inputmode="tel" autocomplete="tel" placeholder="(31) 90000-0000" class="w-full h-12 border border-line rounded-lg px-3 outline-none focus:border-black">
            @error('phone')<span class="text-danger text-[12.5px]">{{ $message }}</span>@enderror</label>
        <label class="block"><span class="text-[12.5px] text-gray-600">Número do pedido (se tiver)</span>
            <input name="order_number" value="{{ old('order_number') }}" maxlength="30" inputmode="numeric" class="w-full h-12 border border-line rounded-lg px-3 outline-none focus:border-black">
            @error('order_number')<span class="text-danger text-[12.5px]">{{ $message }}</span>@enderror</label>
        <label class="block sm:col-span-2"><span class="text-[12.5px] text-gray-600">Mensagem *</span>
            <textarea name="message" required minlength="5" maxlength="3000" rows="5" class="w-full border border-line rounded-lg px-3 py-2.5 outline-none focus:border-black">{{ old('message') }}</textarea>
            @error('message')<span class="text-danger text-[12.5px]">{{ $message }}</span>@enderror</label>
        <div class="sm:col-span-2"><button class="btn btn--dark !min-h-12 w-full sm:w-auto sm:px-10">Enviar mensagem</button></div>
    </form>
</section>
