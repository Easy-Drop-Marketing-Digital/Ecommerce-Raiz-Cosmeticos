<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Review;
use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Importa as avaliações publicadas do app AReviews (o mesmo que a Evora usa), produto por produto,
 * pelo mesmo endereço que o widget da loja usa. As fotos das clientes vêm para a hospedagem em WebP.
 * Ordem igual à da página de origem. Idempotente: reimportar atualiza (external_id = "arv:<id>").
 *
 *   php artisan reviews:import-areviews
 *   php artisan reviews:import-areviews --product=kit-retinol-retinal-vita-a-firmador
 */
class ImportAreviews extends Command
{
    protected $signature = 'reviews:import-areviews {--origem=https://evoracosmetics.com.br : loja Shopify com o AReviews} {--product= : só um produto (endereço)}';

    protected $description = 'Importa as avaliações (texto, nota e fotos) do app AReviews da loja de origem';

    public function handle(): int
    {
        $origem = rtrim($this->option('origem'), '/');
        $products = Product::whereNotNull('shopify_id')
            ->when($this->option('product'), fn ($q, $slug) => $q->where('slug', $slug))
            ->orderBy('id')->get(['id', 'slug', 'shopify_id']);

        $total = 0;
        $fotos = 0;
        foreach ($products as $product) {
            $reviews = [];
            for ($page = 1; $page <= 300; $page++) {
                $html = $this->pagina($origem, $product->shopify_id, $page);
                $novas = 0;
                foreach (self::parse($html) as $r) {
                    if (! isset($reviews[$r['id']])) {
                        $reviews[$r['id']] = $r;
                        $novas++;
                    }
                }
                if ($novas === 0) {
                    break;
                }
                usleep(300_000);
            }

            // created_at decrescente na ordem da página de origem: a lista aqui fica na mesma ordem
            $i = 0;
            foreach ($reviews as $r) {
                $media = [];
                foreach ($r['images'] as $n => $url) {
                    if ($path = $this->foto($url, "reviews/{$product->id}/{$r['id']}-$n")) {
                        $media[] = ['type' => 'image', 'url' => $path];
                        $fotos++;
                    }
                }
                Review::firstOrNew(['external_id' => 'arv:'.$r['id']])->forceFill([
                    'product_id' => $product->id,
                    'author' => mb_substr($r['author'] ?: 'Cliente', 0, 120),
                    'rating' => $r['rating'],
                    'body' => $r['body'] ?: null,
                    'media' => $media ?: null,
                    'status' => 'approved',
                    'source' => 'import',
                    'verified' => false,
                    'created_at' => now()->subMinutes(++$i),
                ])->saveQuietly();
            }
            Review::refreshProduct($product->id);
            $total += count($reviews);
            $this->line(sprintf('  %-62s %4d avaliações', $product->slug, count($reviews)));
        }
        $this->info("$total avaliações importadas/atualizadas · $fotos fotos na hospedagem.");

        return self::SUCCESS;
    }

    private function pagina(string $origem, string $shopifyId, int $page): string
    {
        $res = Http::asForm()->timeout(40)->retry(3, 2000, throw: false)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->post("$origem/apps/aliexpress_reviews?page=$page", ['product_id' => $shopifyId, 'page' => $page]);

        return $res->successful() ? $res->body() : '';
    }

    /** @return list<array{id:string,author:string,rating:int,body:string,images:list<string>}> */
    public static function parse(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xp = new \DOMXPath($dom);
        $has = fn (string $c) => "contains(concat(' ', normalize-space(@class), ' '), ' $c ')";

        $out = [];
        foreach ($xp->query("//div[{$has('item')} and {$has('cell')}]") as $item) {
            $name = $xp->query(".//span[{$has('areviews_user_name')}]", $item)->item(0);
            $like = $xp->query('.//*[@data-review-id]', $item)->item(0);
            if (! $name || ! $like) {
                continue;
            }
            $stars = 0;
            foreach ($xp->query(".//span[{$has('main_container_review_stars')}]//i", $item) as $i) {
                $c = ' '.$i->getAttribute('class').' ';
                $stars += str_contains($c, ' fas ') ? (str_contains($c, 'half') ? 0.5 : 1) : 0;
            }
            $body = $xp->query(".//p[{$has('comment')}]", $item)->item(0);
            $images = [];
            foreach ($xp->query('.//a[@href]', $item) as $a) {
                $href = $a->getAttribute('href');
                if (preg_match('#^https://[^/]+/.+\.(jpe?g|png|webp)(\?.*)?$#i', $href)) {
                    $images[] = $href;
                }
            }
            $out[] = [
                'id' => $like->getAttribute('data-review-id'),
                'author' => trim(preg_replace('/\s+/u', ' ', $name->textContent)),
                'rating' => max(1, min(5, (int) round($stars))),
                'body' => trim(preg_replace('/\s+/u', ' ', $body?->textContent ?? '')),
                'images' => array_values(array_unique($images)),
            ];
        }

        return $out;
    }

    private function foto(string $url, string $base): ?string
    {
        $disk = Storage::disk('public');
        if ($disk->exists("$base-r1200.webp")) {
            return "$base-r1200.webp";
        }
        $res = Http::timeout(40)->retry(2, 1500, throw: false)->get($url);
        if (! $res->successful()) {
            return null;
        }

        return ImageOptimizer::responsive($res->body(), $base)['path'] ?? null;
    }
}
