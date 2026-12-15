<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Catálogo da Raiz Cosméticos = o mesmo da Evora Cosmetics (mesmo dono, outra empresa).
 *
 *   php artisan raiz:catalogo                       (importa da Evora, liga as marcas e troca "Evora" por "Raiz")
 *   As fotos sempre são copiadas para a hospedagem em WebP (nenhuma fica no CDN da Shopify)
 *
 * Etapas: shopify:import → marca de cada produto pelo "vendor" da Shopify → catalog:rebrand.
 * Produtos com vendor "Evora" (itens e kits próprios) ficam sem marca: no feed e no card entra o nome da loja.
 * Idempotente: pode rodar de novo para atualizar preços e produtos novos.
 */
class ImportRaizCatalog extends Command
{
    protected $signature = 'raiz:catalogo {--origem=https://evoracosmetics.com.br : Loja Shopify de origem} {--stock=1000} {--keep-stock}';

    protected $description = 'Importa o catálogo da Evora para a Raiz Cosméticos (produtos, coleções, marcas)';

    /** vendor da Shopify => [nome da marca, posição] */
    private const BRANDS = [
        'eucerin' => ['Eucerin', 0],
        'medicube' => ['Medicube', 1],
        'celimax' => ['Celimax', 2],
        'dr melaxin' => ['Dr. Melaxin', 3],
        'dr. melaxin' => ['Dr. Melaxin', 3],
    ];

    public function handle(): int
    {
        $origem = rtrim($this->option('origem'), '/');

        $this->info('1/3 Importando produtos e coleções de '.$origem);
        $args = ['store' => $origem, '--stock' => $this->option('stock')];
        if ($this->option('keep-stock')) {
            $args['--keep-stock'] = true;
        }
        if ($this->call('shopify:import', $args) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->info('2/3 Ligando cada produto à sua marca');
        $products = Http::timeout(60)->retry(3, 2000)->get("$origem/products.json", ['limit' => 250])->throw()->json('products', []);
        $semMarca = [];
        foreach ($products as $sp) {
            $vendor = Str::lower(trim((string) $sp['vendor']));
            $brandId = null;
            if (isset(self::BRANDS[$vendor])) {
                [$name, $pos] = self::BRANDS[$vendor];
                $brandId = Brand::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'position' => $pos, 'is_active' => true])->id;
            } else {
                $semMarca[] = $sp['title'];
            }
            Product::where('shopify_id', $sp['id'])->update(['brand_id' => $brandId]);
        }
        if ($semMarca) {
            $this->line('   Sem marca (itens próprios da loja): '.count($semMarca));
        }

        $this->info('3/3 Trocando "Evora" por "Raiz" nos textos e endereços');
        $this->call('catalog:rebrand', ['--trocar' => ['Evora Cosmetics=>Raiz Cosméticos', 'Evora=>Raiz']]);

        // Sempre: a Raiz não pode depender das fotos da outra loja
        $this->call('images:localize');

        $this->info('Pronto. Próximo passo: php artisan db:seed --class=RaizStorefrontSeeder');

        return self::SUCCESS;
    }
}
