<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Página de vendas de cada produto, igual à da Evora (mesmo dono, conteúdo já validado).
 *
 *   php artisan raiz:paginas-vendas            (lê database/data/paginas-vendas/*.json)
 *
 * Os JSON foram extraídos das páginas de produto da Evora (um por produto, nome = endereço do produto).
 * O comando baixa todas as imagens para a hospedagem (nenhuma fica na Shopify), troca "Evora" por "Kaizen"
 * e grava em products.sales_page. Idempotente: pode rodar de novo.
 */
class ImportSalesPages extends Command
{
    protected $signature = 'raiz:paginas-vendas {--pasta= : pasta com os JSON (padrão database/data/paginas-vendas)}';

    protected $description = 'Importa a página de vendas de cada produto (blocos, abas, selos) com as imagens na hospedagem';

    private const TROCAS = ['Evora Cosmetics' => 'Kaizen Cosméticos', 'EVORA' => 'KAIZEN', 'Evora' => 'Kaizen', 'evora' => 'kaizen'];

    private int $baixadas = 0;

    private array $falhas = [];

    public function handle(): int
    {
        $dir = $this->option('pasta') ?: database_path('data/paginas-vendas');
        $files = glob(rtrim($dir, '/\\').'/*.json') ?: [];
        if (! $files) {
            $this->error("Nenhum JSON em $dir");

            return self::FAILURE;
        }
        $slugs = Product::withTrashed()->pluck('id', 'slug');

        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            $product = Product::withTrashed()->where('slug', $data['handle'] ?? basename($file, '.json'))->first();
            if (! $product) {
                $this->warn('Produto não encontrado: '.basename($file));

                continue;
            }

            $page = [
                'badges' => array_values(array_filter(array_map([$this, 'texto'], $data['badges'] ?? []))),
                'tabs' => array_values(array_filter(array_map(fn ($t) => [
                    'title' => $this->texto($t['title'] ?? ''),
                    'html' => $this->html($t['html'] ?? '', $product->id),
                ], $data['tabs'] ?? []), fn ($t) => $t['title'] !== '' && $t['html'] !== '')),
                'upsell' => array_values(array_filter($data['upsell'] ?? [], fn ($s) => isset($slugs[$s]) && $s !== $product->slug)),
                'sections' => $this->sections($data['sections'] ?? [], $product->id),
            ];

            $product->sales_page = $page;
            $product->save();
            $this->line(sprintf('  %-62s %2d blocos · %d abas', $product->slug, count($page['sections']), count($page['tabs'])));
        }

        $this->info("Imagens baixadas agora: {$this->baixadas}");
        if ($this->falhas) {
            $this->warn(count($this->falhas).' imagens falharam (rode de novo): '.implode(' ', array_slice($this->falhas, 0, 10)));
        }

        return $this->falhas ? self::FAILURE : self::SUCCESS;
    }

    /** Blocos abaixo da compra; acordeões seguidos viram um bloco só ("Ingredientes principais") */
    private function sections(array $raw, int $pid): array
    {
        $out = [];
        foreach ($raw as $s) {
            $type = $s['type'] ?? '';
            $scheme = (int) ($s['scheme'] ?? 1);
            switch ($type) {
                case 'rich_text':
                    $out[] = ['type' => 'rich_text', 'heading' => $this->texto($s['heading'] ?? ''), 'html' => $this->html($s['html'] ?? '', $pid), 'scheme' => $scheme];
                    break;
                case 'image_text':
                    $out[] = ['type' => 'image_text', 'image' => $this->imagem($s['image'] ?? null, $pid), 'heading' => $this->texto($s['heading'] ?? ''),
                        'html' => $this->html($s['html'] ?? '', $pid), 'image_right' => (bool) ($s['image_right'] ?? false), 'scheme' => $scheme];
                    break;
                case 'columns':
                    $out[] = ['type' => 'columns', 'heading' => $this->texto($s['heading'] ?? ''), 'html' => $this->html($s['html'] ?? '', $pid), 'scheme' => $scheme,
                        'items' => array_map(fn ($i) => ['image' => $this->imagem($i['image'] ?? null, $pid), 'heading' => $this->texto($i['heading'] ?? ''), 'html' => $this->html($i['html'] ?? '', $pid)], $s['items'] ?? [])];
                    break;
                case 'accordion':
                    $item = ['title' => $this->texto($s['title'] ?? ''), 'html' => $this->html($s['html'] ?? '', $pid)];
                    $last = array_key_last($out);
                    if ($last !== null && $out[$last]['type'] === 'accordions') {
                        $out[$last]['items'][] = $item;
                    } else {
                        $out[] = ['type' => 'accordions', 'items' => [$item]];
                    }
                    break;
                case 'faq':
                    $out[] = ['type' => 'faq', 'heading' => $this->texto($s['heading'] ?? ''), 'scheme' => $scheme,
                        'items' => array_map(fn ($i) => ['q' => $this->texto($i['q'] ?? ''), 'html' => $this->html($i['html'] ?? '', $pid)], $s['items'] ?? [])];
                    break;
                case 'proof':
                    $out[] = ['type' => 'proof', 'scheme' => $scheme, 'tags' => array_map([$this, 'texto'], $s['tags'] ?? []),
                        'stats' => array_map(fn ($i) => ['value' => $this->texto($i['value'] ?? ''), 'text' => $this->texto($i['text'] ?? '')], $s['stats'] ?? [])];
                    break;
                case 'compare':
                    $out[] = ['type' => 'compare', 'heading' => $this->texto($s['heading'] ?? ''), 'scheme' => $scheme,
                        'cols' => array_map([$this, 'texto'], $s['cols'] ?? []),
                        'rows' => array_map(fn ($r) => array_map([$this, 'texto'], $r), $s['rows'] ?? [])];
                    break;
            }
        }

        return $out;
    }

    private function texto(string $s): string
    {
        return trim(strtr(preg_replace('/\s+/u', ' ', $s), self::TROCAS));
    }

    /** HTML da descrição: sem divs de layout do tema, imagens na hospedagem, links da loja antiga viram links daqui */
    private function html(string $html, int $pid): string
    {
        $html = preg_replace('#</?div>#i', '', $html);
        $html = preg_replace_callback('#<img\b[^>]*\bsrc="([^"]+)"[^>]*>#i', function ($m) use ($pid) {
            $path = $this->imagem(html_entity_decode($m[1]), $pid);

            // endereço relativo: vale no link de prévia e no domínio final
            return $path ? '<img src="/storage/'.e(ImageOptimizer::sized($path, 1200)).'" alt="">' : '';
        }, $html);
        $html = preg_replace('#https?://(www\.)?evoracosmetics\.com\.br#i', '', $html);
        $html = strtr($html, self::TROCAS);
        $html = preg_replace(['#(<br>\s*){3,}#i', '#\s+#u'], ['<br><br>', ' '], $html);

        return trim(preg_replace('#<p>\s*</p>#', '', $html));
    }

    /** Baixa a imagem (tamanho original) e devolve o caminho no disco public */
    private function imagem(?string $url, int $pid): ?string
    {
        if (! $url) {
            return null;
        }
        $url = str_starts_with($url, '//') ? 'https:'.$url : $url;
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $q);
        unset($q['width'], $q['height'], $q['crop']);
        $orig = ($parts['scheme'] ?? 'https').'://'.$parts['host'].($parts['path'] ?? '').($q ? '?'.http_build_query($q) : '');
        $base = "products/pagina/$pid/".substr(md5($parts['host'].($parts['path'] ?? '')), 0, 16);
        $disk = Storage::disk('public');

        foreach (["$base-r1200.webp", "$base.webp", "$base.gif"] as $done) {
            if ($disk->exists($done)) {
                return $done;
            }
        }

        $res = Http::timeout(60)->retry(3, 1500, throw: false)->get($orig);
        if (! $res->successful()) {
            $this->falhas[] = $orig;

            return null;
        }
        $bin = $res->body();
        $this->baixadas++;

        // Animadas (GIF/WebP com vários quadros) ficam como vieram, para não perder o movimento
        if (self::animada($bin)) {
            $ext = str_starts_with($bin, 'GIF') ? 'gif' : 'webp';
            $disk->put("$base.$ext", $bin);

            return "$base.$ext";
        }
        $r = ImageOptimizer::responsive($bin, $base);
        if ($r) {
            return $r['path'];
        }
        $this->falhas[] = $orig;

        return null;
    }

    private static function animada(string $bin): bool
    {
        if (str_starts_with($bin, 'RIFF') && substr($bin, 8, 4) === 'WEBP') {
            return str_contains(substr($bin, 0, 64), 'ANIM') || str_contains(substr($bin, 12, 40), 'VP8X') && (ord($bin[20] ?? "\0") & 0x02);
        }
        if (str_starts_with($bin, 'GIF')) {
            return preg_match_all('#\x00\x21\xF9\x04#', $bin) > 1;
        }

        return false;
    }
}
