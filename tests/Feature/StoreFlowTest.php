<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\DeliveryCharge;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\VariantAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StoreFlowTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create(['type' => 'customer']);
    }

    private function admin(): User
    {
        return User::factory()->create(['type' => 'admin']);
    }

    /** Product with two variants: Small (stock 5, 100, offer 80) and Large (stock 2, 120). */
    private function product(): array
    {
        $product = Product::factory()->create(['price' => 100, 'offer_price' => null, 'stock' => 0, 'status' => 'active']);
        $small = ProductVariant::factory()->create(['product_id' => $product->id, 'price' => 100, 'offer_price' => 80, 'stock' => 5]);
        $large = ProductVariant::factory()->create(['product_id' => $product->id, 'price' => 120, 'offer_price' => null, 'stock' => 2]);
        VariantAttribute::create(['variant_id' => $small->id, 'attribute' => 'Size', 'value' => 'Small']);
        VariantAttribute::create(['variant_id' => $large->id, 'attribute' => 'Size', 'value' => 'Large']);

        return [$product, $small, $large];
    }

    private function checkoutPayload(array $extra = []): array
    {
        return array_merge([
            'payment_method' => 'cod',
            'customer' => ['name' => 'Jane', 'phone' => '01700000000', 'email' => 'jane@example.com'],
            'shipping_address' => ['line1' => '1 Road', 'city' => 'Dhaka', 'country' => 'BD'],
        ], $extra);
    }

    public function test_register_login_and_me(): void
    {
        $this->postJson('/api/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret1', 'type' => 'admin'])
            ->assertOk()->assertJsonPath('data.type', 'customer');

        $res = $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'secret1'])->assertOk();
        $token = $res->json('data.accessToken');

        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('email', 'a@example.com');
        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertStatus(401);
    }

    public function test_admin_routes_are_protected(): void
    {
        $this->getJson('/api/admin/orders')->assertStatus(401);
        Sanctum::actingAs($this->customer());
        $this->getJson('/api/admin/orders')->assertStatus(403);
    }

    public function test_public_catalogue_hides_inactive_products(): void
    {
        [$product] = $this->product();
        $hidden = Product::factory()->create(['status' => 'draft']);

        $ids = collect($this->getJson('/api/products')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($product->id));
        $this->assertFalse($ids->contains($hidden->id));
        $this->getJson('/api/products/'.$hidden->id)->assertStatus(404);
        $this->getJson('/api/products/'.$product->slug)->assertOk()->assertJsonCount(2, 'data.variants');
    }

    public function test_cart_requires_variant_and_respects_stock_and_ignores_client_price(): void
    {
        [$product, $small, $large] = $this->product();
        Sanctum::actingAs($this->customer());

        $this->postJson('/api/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertStatus(400);
        $this->postJson('/api/cart/add', ['product_id' => $product->id, 'variant_id' => $large->id, 'quantity' => 3])->assertStatus(400);

        $this->postJson('/api/cart/add', ['items' => [['product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 2, 'price' => 1]]])
            ->assertOk();
        $this->assertEquals(80, Cart::first()->price);
        $this->assertEquals(160, Cart::first()->total);
    }

    public function test_full_checkout_from_cart_with_coupon_and_delivery(): void
    {
        [$product, $small, $large] = $this->product();
        DeliveryCharge::create(['name' => 'Standard', 'charge' => 60, 'minimum_order' => null, 'status' => true]);
        Coupon::create(['code' => 'TEN', 'type' => 'percentage', 'discount' => 10]);
        Sanctum::actingAs($this->customer());

        $this->postJson('/api/cart/add', ['items' => [
            ['product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 2],
            ['product_id' => $product->id, 'variant_id' => $large->id, 'quantity' => 1],
        ]])->assertOk();
        $this->postJson('/api/cart/select-all')->assertOk();

        // Client tries to cheat on pricing; server must ignore it.
        $res = $this->postJson('/api/orders/add', $this->checkoutPayload([
            'pricing' => ['delivery_charge' => 0, 'discount' => 9999, 'discount_type' => 'fixed', 'coupon_code' => 'TEN'],
        ]))->assertOk();

        // subtotal = 2*80 + 120 = 280; 10% off = 28; delivery 60 -> 312
        $res->assertJsonPath('data.pricing.subtotal', 280)
            ->assertJsonPath('data.pricing.discount_amount', 28)
            ->assertJsonPath('data.pricing.delivery_charge', 60)
            ->assertJsonPath('data.pricing.total', 312)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonCount(2, 'data.items');

        $this->assertEquals(3, $small->fresh()->stock);
        $this->assertEquals(1, $large->fresh()->stock);
        $this->assertEquals(1, Coupon::first()->times_used);
        $this->assertEquals(0, Cart::count());
        $this->assertStringStartsWith('ORD-', $res->json('data.order_number'));
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_direct_order_checks_stock_and_validates_checkout_fields(): void
    {
        [$product, , $large] = $this->product();
        Sanctum::actingAs($this->customer());

        $this->postJson('/api/orders/direct', ['product_id' => $product->id, 'variant_id' => $large->id, 'quantity' => 1, 'payment_method' => 'cod'])
            ->assertStatus(422);

        $this->postJson('/api/orders/direct', $this->checkoutPayload(['product_id' => $product->id, 'variant_id' => $large->id, 'quantity' => 3]))
            ->assertStatus(400);
        $this->assertEquals(2, $large->fresh()->stock);

        $this->postJson('/api/orders/direct', $this->checkoutPayload(['product_id' => $product->id, 'quantity' => 1]))
            ->assertStatus(400); // variant required

        $this->postJson('/api/orders/direct', $this->checkoutPayload(['product_id' => $product->id, 'variant_id' => $large->id, 'quantity' => 2]))
            ->assertOk()->assertJsonPath('data.pricing.total', 240);
        $this->assertEquals(0, $large->fresh()->stock);
    }

    public function test_invalid_and_expired_coupons_are_rejected(): void
    {
        [$product, $small] = $this->product();
        Coupon::create(['code' => 'OLD', 'type' => 'fixed', 'discount' => 5, 'expires_at' => now()->subDay()]);
        Sanctum::actingAs($this->customer());

        $this->postJson('/api/verify-coupon', ['code' => 'OLD'])->assertStatus(400);
        $this->postJson('/api/verify-coupon', ['code' => 'NOPE'])->assertStatus(400);
        $this->postJson('/api/orders/direct', $this->checkoutPayload([
            'product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 1, 'coupon_code' => 'OLD',
        ]))->assertStatus(400);
        $this->assertEquals(5, $small->fresh()->stock, 'failed order must roll back stock');
    }

    public function test_cancelling_restores_stock_once(): void
    {
        [$product, $small] = $this->product();
        Sanctum::actingAs($this->customer());

        $id = $this->postJson('/api/orders/direct', $this->checkoutPayload([
            'product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 4,
        ]))->assertOk()->json('data.id');
        $this->assertEquals(1, $small->fresh()->stock);

        $this->postJson("/api/orders/$id/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertEquals(5, $small->fresh()->stock);
        $this->postJson("/api/orders/$id/cancel")->assertStatus(400);
        $this->assertEquals(5, $small->fresh()->stock);
    }

    public function test_admin_can_manage_order_status_and_stock_is_restored_on_cancel(): void
    {
        [$product, $small] = $this->product();
        Sanctum::actingAs($this->customer());
        $id = $this->postJson('/api/orders/direct', $this->checkoutPayload([
            'product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 2,
        ]))->json('data.id');

        Sanctum::actingAs($this->admin());
        $this->postJson('/api/admin/orders/update', ['id' => $id, 'status' => 'bogus'])->assertStatus(422);
        $this->postJson('/api/admin/orders/update', ['id' => $id, 'status' => 'shipped', 'payment_status' => 'paid'])
            ->assertOk()->assertJsonPath('data.status', 'shipped');
        $this->postJson('/api/admin/orders/update', ['id' => $id, 'status' => 'cancelled'])->assertOk();
        $this->assertEquals(5, $small->fresh()->stock);
        $this->postJson('/api/admin/orders/update', ['id' => $id, 'status' => 'pending'])->assertStatus(400);
        $this->getJson('/api/admin/orders')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_admin_product_crud_with_variants(): void
    {
        Sanctum::actingAs($this->admin());

        $res = $this->postJson('/api/admin/products/add', [
            'name' => 'Toy Car',
            'price' => 50,
            'variants' => [
                ['sku' => 'CAR-RED', 'price' => 50, 'stock' => 4, 'attributes' => [['attribute' => 'Color', 'value' => 'Red']]],
                ['sku' => 'CAR-BLUE', 'price' => 55, 'offer_price' => 45, 'stock' => 6, 'attributes' => [['attribute' => 'Color', 'value' => 'Blue']]],
            ],
        ])->assertOk();
        $this->assertEquals('toy-car', $res->json('data.slug'));
        $this->assertCount(2, $res->json('data.variants'));

        // Same name again must not crash on the unique slug
        $this->postJson('/api/admin/products/add', ['name' => 'Toy Car'])->assertOk()->assertJsonPath('data.slug', 'toy-car-2');
        // Duplicate SKU rejected cleanly
        $this->postJson('/api/admin/products/add', ['name' => 'X', 'variants' => [['sku' => 'CAR-RED']]])->assertStatus(422);

        $this->getJson('/api/admin/products')->assertOk()->assertJsonCount(2, 'data');
        $this->deleteJson('/api/admin/products/delete/'.$res->json('data.id'))->assertOk();
        $this->assertDatabaseMissing('products', ['id' => $res->json('data.id')]);
    }

    public function test_ordered_product_is_discontinued_not_deleted(): void
    {
        [$product, $small] = $this->product();
        Sanctum::actingAs($this->customer());
        $this->postJson('/api/orders/direct', $this->checkoutPayload([
            'product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 1,
        ]))->assertOk();

        Sanctum::actingAs($this->admin());
        $this->deleteJson('/api/admin/products/delete/'.$product->id)->assertOk();
        $this->assertEquals('discontinued', $product->fresh()->status);
        $this->assertDatabaseCount('order_products', 1);
    }

    public function test_image_upload_accepts_images_and_rejects_scripts(): void
    {
        Sanctum::actingAs($this->admin());

        $res = $this->post('/api/admin/products/add', [
            'name' => 'Pic Toy',
            'images' => [['url' => \Illuminate\Http\UploadedFile::fake()->createWithContent('a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')), 'is_featured' => true]],
        ], ['Accept' => 'application/json'])->assertOk();
        $path = $res->json('data.images.0.url');
        $this->assertFileExists(public_path($path));
        @unlink(public_path($path));

        $this->post('/api/admin/products/add', [
            'name' => 'Bad Toy',
            'images' => [['url' => \Illuminate\Http\UploadedFile::fake()->create('shell.php', 1, 'text/x-php')]],
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_public_catalogue_is_cached_but_invalidated_on_change(): void
    {
        [$product, $small] = $this->product();

        $first = $this->getJson('/api/products')->assertOk();
        $first->assertHeader('Cache-Control');
        $this->assertTrue($first->json('data.0.has_variants'));
        $this->assertEquals(5, collect($first->json('data.0.variants'))->firstWhere('id', $small->id)['stock']);

        // A stock change through an order must be visible immediately (cache version bumped).
        Sanctum::actingAs($this->customer());
        $this->postJson('/api/orders/direct', $this->checkoutPayload([
            'product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 2,
        ]))->assertOk();
        $after = $this->getJson('/api/products')->json('data.0.variants');
        $this->assertEquals(3, collect($after)->firstWhere('id', $small->id)['stock']);

        // Admin edits are visible immediately too.
        $product->update(['name' => 'Renamed']);
        $this->assertEquals('Renamed', $this->getJson('/api/products/'.$product->slug)->json('data.name'));
    }

    public function test_delivery_charge_follows_the_shipping_district(): void
    {
        [$product, $small] = $this->product();
        DeliveryCharge::create(['name' => 'Dhaka', 'charge' => 60, 'status' => true]);
        DeliveryCharge::create(['name' => 'Other Districts', 'charge' => 120, 'status' => true]);
        Sanctum::actingAs($this->customer());

        $order = fn (string $district) => $this->postJson('/api/orders/direct', $this->checkoutPayload([
            'shipping_address' => ['line1' => '1 Road', 'city' => 'X', 'district' => $district],
            'pricing' => ['delivery_charge' => 0], // client claims free delivery: ignored
            'product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 1,
        ]))->assertOk();

        $order('dhaka')->assertJsonPath('data.pricing.delivery_charge', 60);
        $order('Sylhet')->assertJsonPath('data.pricing.delivery_charge', 120);
    }

    public function test_wishlist_flow(): void
    {
        [$product, $small] = $this->product();
        Sanctum::actingAs($this->customer());
        $id = $this->postJson('/api/wishlist/add', ['product_id' => $product->id, 'variant_id' => $small->id])->assertOk()->json('data.id');
        $this->postJson('/api/wishlist/add', ['product_id' => $product->id, 'variant_id' => $small->id])->assertStatus(400);
        $this->getJson('/api/wishlist')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson('/api/wishlist/delete/'.$id)->assertOk();
    }
}
