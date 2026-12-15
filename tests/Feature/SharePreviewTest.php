<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharePreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_preview_page_carries_open_graph_tags_with_the_product_image(): void
    {
        config(['app.frontend_url' => 'https://kidspare.shop']);
        $product = Product::factory()->create([
            'name' => 'Science "EX" <KIT>',
            'slug' => 'science-ex-kit',
            'short_description' => '<p>Fun   focus game</p>',
            'price' => 590,
            'offer_price' => 450,
            'stock' => 3,
        ]);
        ProductImage::create(['product_id' => $product->id, 'url' => 'images/other.jpg', 'is_featured' => false]);
        ProductImage::create(['product_id' => $product->id, 'url' => 'images/featured.jpg', 'is_featured' => true]);

        $res = $this->get('/api/share/products/science-ex-kit')->assertOk();
        $html = $res->getContent();

        $this->assertStringContainsString('<meta property="og:image" content="'.url('/images/featured.jpg').'">', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://kidspare.shop/products/science-ex-kit">', $html);
        $this->assertStringContainsString('৳450 · Fun focus game', $html);
        $this->assertStringContainsString('content="product:availability"', str_replace('property="product:availability"', 'content="product:availability"', $html));
        // name is escaped, never raw HTML
        $this->assertStringContainsString('Science &quot;EX&quot; &lt;KIT&gt; | Kidspare', $html);
        $this->assertStringNotContainsString('<KIT>', $html);
        $res->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_lookup_by_id_works_and_missing_image_falls_back_to_the_logo(): void
    {
        config(['app.frontend_url' => 'https://kidspare.shop']);
        $product = Product::factory()->create(['slug' => 'no-photo']);

        $this->get('/api/share/products/'.$product->id)->assertOk()
            ->assertSee('https://kidspare.shop/logo-horizontal.webp', false)
            ->assertSee('https://kidspare.shop/products/no-photo', false);
    }

    public function test_unknown_or_inactive_products_redirect_to_the_shop(): void
    {
        config(['app.frontend_url' => 'https://kidspare.shop']);
        Product::factory()->create(['slug' => 'hidden', 'status' => 'draft']);

        $this->get('/api/share/products/nope')->assertRedirect('https://kidspare.shop/products');
        $this->get('/api/share/products/hidden')->assertRedirect('https://kidspare.shop/products');
    }
}
