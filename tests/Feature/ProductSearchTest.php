<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\VariantAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    private Category $toys;

    private Category $clothes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toys = Category::factory()->create(['name' => 'Toys', 'slug' => 'toys']);
        $this->clothes = Category::factory()->create(['name' => 'Clothing', 'slug' => 'clothing']);

        // plain products
        $this->make('Wooden Blocks', $this->toys, 1000, 800, 5);
        $this->make('Puzzle Set', $this->toys, 500, null, 0);
        $this->make('Cotton Tee', $this->clothes, 600, null, 3);
        $this->make('Hidden Draft', $this->toys, 100, null, 9, 'draft');

        // product with variants: starting price comes from the cheapest variant
        $p = $this->make('Backpack', $this->clothes, 0, null, 0);
        $red = ProductVariant::factory()->create(['product_id' => $p->id, 'price' => 1500, 'offer_price' => 1200, 'stock' => 0]);
        $blue = ProductVariant::factory()->create(['product_id' => $p->id, 'price' => 1400, 'offer_price' => null, 'stock' => 4]);
        VariantAttribute::create(['variant_id' => $red->id, 'attribute' => 'Color', 'value' => 'Crimson']);
        VariantAttribute::create(['variant_id' => $blue->id, 'attribute' => 'Color', 'value' => 'Navy']);
    }

    private function make(string $name, Category $cat, $price, $offer, $stock, string $status = 'active'): Product
    {
        return Product::factory()->create([
            'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'category_id' => $cat->id,
            'price' => $price, 'offer_price' => $offer, 'stock' => $stock, 'status' => $status,
            'description' => '', 'short_description' => '',
        ]);
    }

    private function names(string $qs): array
    {
        return collect($this->getJson('/api/products/search?'.$qs)->assertOk()->json('data.data'))->pluck('name')->all();
    }

    public function test_only_active_products_and_default_newest_first(): void
    {
        $this->assertSame(['Backpack', 'Cotton Tee', 'Puzzle Set', 'Wooden Blocks'], $this->names(''));
    }

    public function test_category_filter_by_slug_and_id_and_multiple(): void
    {
        $this->assertEqualsCanonicalizing(['Wooden Blocks', 'Puzzle Set'], $this->names('category=toys'));
        $this->assertEqualsCanonicalizing(['Wooden Blocks', 'Puzzle Set'], $this->names('category='.$this->toys->id));
        $this->assertCount(4, $this->names('category=toys,clothing'));
        $this->assertSame([], $this->names('category=nope'));
    }

    public function test_price_filter_uses_effective_and_starting_price(): void
    {
        // Wooden Blocks is 800 (offer), Backpack starts at 1200 (cheapest variant effective price)
        $this->assertEqualsCanonicalizing(['Wooden Blocks', 'Cotton Tee', 'Puzzle Set'], $this->names('max_price=900'));
        $this->assertSame(['Backpack'], $this->names('min_price=1000'));
        $this->assertSame(['Wooden Blocks'], $this->names('min_price=700&max_price=900'));
        // swapped bounds are corrected
        $this->assertSame(['Wooden Blocks'], $this->names('min_price=900&max_price=700'));
    }

    public function test_sorting(): void
    {
        $this->assertSame(['Puzzle Set', 'Cotton Tee', 'Wooden Blocks', 'Backpack'], $this->names('sort=price_asc'));
        $this->assertSame(['Backpack', 'Wooden Blocks', 'Cotton Tee', 'Puzzle Set'], $this->names('sort=price_desc'));
        $this->assertSame(['Backpack', 'Cotton Tee', 'Puzzle Set', 'Wooden Blocks'], $this->names('sort=name_asc'));
        $this->assertSame('Wooden Blocks', $this->names('sort=oldest')[0]);
        // legacy parameters still work
        $this->assertSame(['Puzzle Set', 'Cotton Tee', 'Wooden Blocks', 'Backpack'], $this->names('sort_by=price&sort_order=asc'));
    }

    public function test_stock_and_sale_filters(): void
    {
        // Puzzle Set has no stock; Backpack is in stock through its blue variant
        $this->assertEqualsCanonicalizing(['Wooden Blocks', 'Cotton Tee', 'Backpack'], $this->names('in_stock=1'));
        $this->assertEqualsCanonicalizing(['Wooden Blocks', 'Backpack'], $this->names('on_sale=1'));
    }

    public function test_text_search_matches_name_category_and_variant_attributes(): void
    {
        $this->assertSame(['Wooden Blocks'], $this->names('q=wooden'));
        $this->assertEqualsCanonicalizing(['Cotton Tee', 'Backpack'], $this->names('q=clothing'));
        $this->assertSame(['Backpack'], $this->names('q=crimson'));
        $this->assertSame(['Wooden Blocks'], $this->names('q=block+wood'), 'every word must match');
        $this->assertSame([], $this->names('q=%25'), 'LIKE wildcards are escaped');
        // relevance: name matches first
        $this->assertSame('Cotton Tee', $this->names('q=cotton')[0]);
    }

    public function test_pagination_and_limits(): void
    {
        $res = $this->getJson('/api/products/search?per_page=2&page=2')->assertOk();
        $this->assertCount(2, $res->json('data.data'));
        $this->assertSame(4, $res->json('data.total'));
        $this->assertSame(2, $res->json('data.current_page'));
        $this->assertSame(48, $this->getJson('/api/products/search?per_page=999')->json('data.per_page'));
    }

    public function test_filters_endpoint_returns_facets(): void
    {
        $data = $this->getJson('/api/products/filters')->assertOk()->json('data');
        $this->assertSame(4, $data['total']);
        $this->assertSame(500, (int) $data['price']['min']);
        $this->assertSame(1200, (int) $data['price']['max']);
        $counts = collect($data['categories'])->pluck('products_count', 'slug')->all();
        $this->assertSame(['clothing' => 2, 'toys' => 2], $counts);
    }
}
