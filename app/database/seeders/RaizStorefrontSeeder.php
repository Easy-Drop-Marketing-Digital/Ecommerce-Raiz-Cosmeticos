<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Discount;
use App\Models\HomeSection;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Support\ImageOptimizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Vitrine da Raiz Cosméticos no padrão da Evora: identidade (logo, favicon, imagem de compartilhamento),
 * seções da página inicial, menu principal com submenus, rodapé, frete e cupom de boas-vindas.
 *
 *   php artisan db:seed --class=RaizStorefrontSeeder
 *
 * Rode depois do catálogo (php artisan raiz:catalogo). Idempotente; sobrescreve a home e os menus principal/rodapé.
 * Arquivos da marca: ../raiz-marca/arquivos (ou database/marca no pacote de publicação).
 */
class RaizStorefrontSeeder extends Seeder
{
    public function run(): void
    {
        $this->identity();
        $this->home();
        $this->menus();
        $this->shipping();
        $this->coupon();

        foreach (['home.sections', 'layout.menus', 'settings.all'] as $k) {
            Cache::forget($k);
        }
        \App\Support\PageCache::flush();
    }

    private function source(): string
    {
        foreach ([base_path('../raiz-marca/arquivos'), database_path('marca')] as $dir) {
            if (is_dir($dir)) {
                return $dir;
            }
        }
        throw new \RuntimeException('Pasta da marca não encontrada (raiz-marca/arquivos ou database/marca).');
    }

    private function put(string $file, string $to): string
    {
        Storage::disk('public')->put($to, file_get_contents($this->source().'/'.$file));

        return $to;
    }

    /** Foto da home em WebP no tamanho certo (mesmo tratamento do upload pelo admin). */
    private function photo(string $file, int $width): string
    {
        return ImageOptimizer::toWebp($this->put("home/$file", "home/raiz-$file"), $width);
    }

    private function identity(): void
    {
        Setting::set('store.logo', $this->put('logo-raiz.png', 'marca/logo-raiz.png'));
        Setting::set('store.logo_light', $this->put('logo-raiz-clara.png', 'marca/logo-raiz-clara.png'));
        Setting::set('store.share_image', $this->put('compartilhamento-1200x630.png', 'marca/compartilhamento-1200x630.png'));
        foreach (['favicon.ico', 'apple-touch-icon.png'] as $f) {
            copy($this->source()."/$f", public_path($f));
        }
        foreach (['simbolo-192.png' => 'icon-192.png', 'simbolo-512.png' => 'icon-512.png'] as $from => $to) {
            copy($this->source()."/$from", public_path($to));
        }
    }

    private function home(): void
    {
        $id = fn (string $slug) => Category::where('slug', $slug)->value('id');
        $url = fn (string $slug) => '/collections/'.$slug;

        // Mesma sequência da home da Evora, com banners próprios (raiz-marca/gerar-banners.js)
        $sections = [
            ['hero', 'Os favoritos da rotina anti-idade', [
                'image_desktop' => $this->photo('hero-favoritos.png', 1920),
                'image_mobile' => $this->photo('hero-favoritos-mobile.png', 828),
                'text' => 'Os produtos mais desejados para uma pele mais firme, luminosa e saudável.',
                'button' => 'Ver mais vendidos', 'link' => $url('mais-vendidos'), 'align' => 'left',
            ]],
            ['product_list', 'Mais vendidos', ['category_id' => $id('mais-vendidos'), 'limit' => 12, 'view_all_label' => 'Ver todos']],
            ['image_tiles', null, ['tiles' => [
                ['image' => $this->photo('bloco-eucerin.png', 1100), 'title' => 'Tecnologia dermocosmética para pele madura',
                    'text' => 'Fórmulas desenvolvidas para hidratação profunda, firmeza e cuidado diário da pele.', 'button' => 'Explorar Eucerin', 'link' => $url('eucerin')],
                ['image' => $this->photo('bloco-celimax.png', 1100), 'title' => 'Retinol coreano com alta performance',
                    'text' => 'Cuidados avançados para textura, firmeza e luminosidade da pele.', 'button' => 'Conhecer Celimax', 'link' => $url('celimax')],
            ]]],
            ['marquee', null, ['phrases' => "Skincare premium para pele madura\nBeleza, ciência e sofisticação\nTecnologia e autocuidado em cada detalhe"]],
            ['product_list', 'Eucerin', ['category_id' => $id('eucerin'), 'limit' => 12, 'view_all_label' => 'Ver todos']],
            ['product_list', 'Medicube', ['category_id' => $id('medicube'), 'limit' => 12, 'view_all_label' => 'Ver todos']],
            ['text_row', null, ['items' => [
                ['title' => 'Curadoria premium', 'text' => 'Marcas reconhecidas mundialmente em skincare e dermocosméticos.'],
                ['title' => 'Produtos originais', 'text' => 'Selecionamos produtos importados com qualidade e autenticidade garantidas.'],
                ['title' => 'Foco em pele madura', 'text' => 'Cuidados desenvolvidos para firmeza, luminosidade e bem-estar da pele.'],
            ]]],
            ['hero', 'Os dermocosméticos mais desejados da Raiz', [
                'image_desktop' => $this->photo('hero-desejados.png', 1920),
                'image_mobile' => $this->photo('hero-desejados-mobile.png', 828),
                'text' => 'Conheça os produtos favoritos para firmeza, hidratação e glow saudável.',
                'button' => 'Ver mais vendidos', 'link' => $url('mais-vendidos'), 'align' => 'left',
            ]],
            ['product_list', 'Celimax', ['category_id' => $id('celimax'), 'limit' => 12, 'view_all_label' => 'Ver todos']],
            ['image_tiles', null, ['tiles' => [
                ['image' => $this->photo('bloco-retinol.png', 1100), 'title' => 'Retinol coreano para uma pele mais uniforme',
                    'text' => 'Fórmulas desenvolvidas para suavizar textura, melhorar a firmeza e revelar luminosidade.', 'button' => 'Explorar Celimax', 'link' => $url('celimax')],
                ['image' => $this->photo('bloco-kbeauty.png', 1100), 'title' => 'Skincare avançado inspirado na K-beauty',
                    'text' => 'Tecnologia e ativos poderosos para transformar sua rotina de cuidados.', 'button' => 'Conhecer Medicube', 'link' => $url('medicube')],
            ]]],
            ['product_list', 'Dr. Melaxin', ['category_id' => $id('dr-melaxin'), 'limit' => 12, 'view_all_label' => 'Ver todos']],
            ['about', 'Conheça a Raiz Cosméticos', [
                'image' => $this->photo('loja-interna.jpg', 1800),
                'eyebrow' => 'Sobre nós',
                'about_text' => "A Raiz Cosméticos nasceu em Belo Horizonte para levar dermocosméticos e skincare originais a quem quer cuidar da pele com confiança.\n\nSelecionamos marcas reconhecidas, como Eucerin, Medicube, Celimax e Dr. Melaxin, e acompanhamos cada pedido de perto, da separação à entrega.\n\nNa loja ou no site, o atendimento é o mesmo: próximo, sincero e feito por quem entende de beleza.",
                'about_button' => 'Fale com a gente', 'about_link' => '/policies/contact-information',
            ]],
            ['benefits', null, []],
        ];
        HomeSection::query()->delete();
        foreach ($sections as $pos => [$type, $title, $settings]) {
            HomeSection::create(['type' => $type, 'title' => $title, 'settings' => $settings, 'position' => $pos, 'is_active' => true]);
        }
    }

    private function menus(): void
    {
        $cat = fn (string $slug) => Category::where('slug', $slug)->value('id');
        $page = fn (string $slug) => Page::where('slug', $slug)->value('id');

        // Menu principal igual ao da Evora: Início · Marcas ▾ · Mais Vendidos · Tratamentos ▾ · Rastreamento · Contato
        $main = Menu::updateOrCreate(['handle' => 'main'], ['name' => 'Menu principal']);
        $main->allItems()->delete();
        $tree = [
            ['Início', 'home', null, []],
            ['Marcas', 'category', $cat('marcas'), [['Eucerin', 'eucerin'], ['Medicube', 'medicube'], ['Celimax', 'celimax'], ['Dr. Melaxin', 'dr-melaxin']]],
            ['Mais Vendidos', 'category', $cat('mais-vendidos'), []],
            ['Tratamentos', 'category', $cat('anti-idade'), [
                ['Anti-idade', 'anti-idade'], ['Firmeza e Elasticidade', 'firmeza-e-elasticidade'], ['Rugas e Linhas Finas', 'linhas-finas-e-rugas'],
                ['Manchas e Uniformização', 'manchas-escuras'], ['Poros e Oleosidade', 'poros-e-cravos'], ['Hidratação', 'hidratacao'],
            ]],
            ['Rastreamento', 'page', $page('rastrear-pedido'), []],
            ['Contato', 'page', $page('contact-information'), []],
        ];
        foreach ($tree as $pos => [$title, $type, $target, $children]) {
            if ($type !== 'home' && ! $target) {
                continue; // coleção/página ainda não existe
            }
            $data = ['title' => $title, 'link_type' => $type, 'position' => $pos, 'link_id' => $type === 'home' ? null : $target];
            $item = $main->allItems()->create($data);
            foreach ($children as $cpos => [$ctitle, $cslug]) {
                if ($cid = $cat($cslug)) {
                    $main->allItems()->create(['title' => $ctitle, 'link_type' => 'category', 'link_id' => $cid, 'position' => $cpos, 'parent_id' => $item->id]);
                }
            }
        }

        $footer = Menu::updateOrCreate(['handle' => 'footer-colecoes'], ['name' => 'Tratamentos']);
        $footer->items()->delete();
        foreach ([['Mais Vendidos', 'mais-vendidos'], ['Anti-idade', 'anti-idade'], ['Firmeza e Elasticidade', 'firmeza-e-elasticidade'],
            ['Rugas e Linhas Finas', 'linhas-finas-e-rugas'], ['Manchas e Uniformização', 'manchas-escuras'], ['Poros e Oleosidade', 'poros-e-cravos']] as $pos => [$title, $slug]) {
            if ($cid = $cat($slug)) {
                $footer->items()->create(['title' => $title, 'link_type' => 'category', 'link_id' => $cid, 'position' => $pos]);
            }
        }
    }

    private function shipping(): void
    {
        // Mesmo modelo da Evora: frete grátis para todo o Brasil (prazo de fornecedores parceiros)
        ShippingMethod::query()->update(['is_active' => false]);
        ShippingMethod::updateOrCreate(['name' => 'Frete Grátis'], [
            'description' => 'Entrega para todo o Brasil com código de rastreio', 'price' => 0, 'free_above' => null,
            'min_days' => 10, 'max_days' => 20, 'position' => 0, 'is_active' => true,
        ]);
        ShippingMethod::updateOrCreate(['name' => 'Entrega Expressa'], [
            'description' => 'Envio prioritário', 'price' => 2990, 'free_above' => null, 'min_days' => 6, 'max_days' => 12, 'position' => 1, 'is_active' => false,
        ]);
    }

    private function coupon(): void
    {
        Discount::updateOrCreate(['code' => 'RAIZ10'], [
            'title' => 'Boas-vindas: 10% na primeira compra', 'type' => 'percentage', 'value' => 10, 'is_active' => true,
            'min_subtotal' => 9900, 'usage_limit_per_customer' => 1,
        ]);
    }
}
