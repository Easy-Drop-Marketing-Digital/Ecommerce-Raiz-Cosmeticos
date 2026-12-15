<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ReviewSwitchTest extends TestCase
{
    use DatabaseTransactions;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Setting::set('reviews.enabled', '1');
        $this->product = Product::create(['title' => 'Sérum Teste Avaliação', 'slug' => 'serum-teste-avaliacao-'.uniqid(), 'is_active' => true]);
        $this->product->variants()->create(['title' => 'Padrão', 'price' => 99.9, 'stock' => 10, 'is_active' => true]);
        Review::create(['product_id' => $this->product->id, 'author' => 'Ana Paula', 'rating' => 5, 'body' => 'Comentário de teste maravilhoso', 'status' => 'approved', 'source' => 'admin']);
    }

    private function page()
    {
        Cache::flush();

        return $this->get('/products/'.$this->product->slug);
    }

    public function test_reviews_show_when_everything_is_on(): void
    {
        $this->page()->assertOk()->assertSee('Comentário de teste maravilhoso')->assertSee('AggregateRating', false);
        $this->getJson('/products/'.$this->product->slug.'/avaliacoes')->assertOk()->assertJsonPath('total', 1);
    }

    public function test_product_switch_hides_reviews_of_that_product(): void
    {
        $this->product->update(['reviews_enabled' => false]);

        $this->page()->assertOk()->assertDontSee('Comentário de teste maravilhoso')->assertDontSee('AggregateRating', false);
        $this->getJson('/products/'.$this->product->slug.'/avaliacoes')->assertNotFound();
        $this->assertDatabaseHas('reviews', ['product_id' => $this->product->id]); // continua guardada
    }

    public function test_store_switch_hides_reviews_everywhere(): void
    {
        Setting::set('reviews.enabled', '0');

        $this->page()->assertOk()->assertDontSee('Comentário de teste maravilhoso');
        $this->getJson('/products/'.$this->product->slug.'/avaliacoes')->assertNotFound();
    }
}
