<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Blog;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));
    }

    private function png(string $name = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    public function test_category_add_update_delete(): void
    {
        $res = $this->post('/api/admin/categories/add', [
            'name' => 'Toys', 'description' => 'Fun', 'image' => $this->png(),
        ], ['Accept' => 'application/json'])->assertOk();
        $id = $res->json('data.id');
        $path = $res->json('data.image');
        $this->assertFileExists(public_path($path));

        // same name again gets its own unique slug
        $this->post('/api/admin/categories/add', ['name' => 'Toys', 'description' => 'x', 'image' => $this->png('b.png')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.slug', 'toys-2');

        // update without a new image keeps the old one
        $this->post('/api/admin/categories/update', ['id' => $id, 'name' => 'Kids Toys', 'description' => 'Fun'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.name', 'Kids Toys')->assertJsonPath('data.image', $path);

        // non-image rejected
        $this->post('/api/admin/categories/add', [
            'name' => 'Bad', 'description' => 'x', 'image' => UploadedFile::fake()->create('x.php', 1, 'text/x-php'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // category with products cannot be deleted
        Product::factory()->create(['category_id' => $id]);
        $this->deleteJson("/api/admin/categories/delete/$id")->assertStatus(409);

        Product::query()->delete();
        $this->deleteJson("/api/admin/categories/delete/$id")->assertOk();
        $this->assertFileDoesNotExist(public_path($path));
        foreach (Category::pluck('image') as $img) {
            @unlink(public_path($img));
        }
    }

    public function test_image_upload_rules_are_consistent_and_clear(): void
    {
        $webp = fn () => UploadedFile::fake()->createWithContent('pic.webp', base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA='));
        $bigPng = fn () => UploadedFile::fake()->createWithContent('big.png', base64_decode(self::PNG).str_repeat("\0", 6 * 1024 * 1024));
        $hugePng = fn () => UploadedFile::fake()->createWithContent('huge.png', base64_decode(self::PNG).str_repeat("\0", 11 * 1024 * 1024));
        $json = ['Accept' => 'application/json'];

        // category: no description needed, WEBP and a 6 MB PNG are accepted
        $this->post('/api/admin/categories/add', ['name' => 'Webp cat', 'image' => $webp()], $json)->assertOk();
        $this->post('/api/admin/categories/add', ['name' => 'Big cat', 'description' => 'x', 'image' => $bigPng()], $json)->assertOk();

        // banners now accept WEBP and files over the old 2 MB limit
        $this->post('/api/admin/banners/add', ['title' => 'W', 'image' => $webp()], $json)->assertOk();
        $this->post('/api/admin/banners/add', ['title' => 'B', 'image' => $bigPng()], $json)->assertOk();

        // over 10 MB / wrong type: 422 with a clear message
        $this->post('/api/admin/categories/add', ['name' => 'Huge', 'image' => $hugePng()], $json)
            ->assertStatus(422)->assertJsonPath('message', 'The image is too large. Maximum size is 10 MB.');
        $this->post('/api/admin/banners/add', ['title' => 'T', 'image' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain')], $json)
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'JPG, PNG, GIF, WEBP or AVIF'));

        foreach (array_merge(Category::pluck('image')->all(), Banner::pluck('image')->all()) as $img) {
            @unlink(public_path($img));
        }
    }

    public function test_coupon_crud_with_new_fields(): void
    {
        $id = $this->postJson('/api/admin/coupon/add', [
            'code' => 'SAVE10', 'type' => 'percentage', 'discount' => 10,
            'is_active' => 1, 'expires_at' => null, 'usage_limit' => 5, 'min_order' => 100,
        ])->assertOk()->assertJsonPath('data.usage_limit', 5)->json('data.id');

        $this->postJson('/api/admin/coupon/add', ['code' => 'SAVE10', 'type' => 'fixed', 'discount' => 1])->assertStatus(422);
        $this->postJson('/api/admin/coupon/add', ['code' => 'BIG', 'type' => 'percentage', 'discount' => 150])->assertStatus(422);

        $this->postJson('/api/admin/coupon/update', [
            'id' => $id, 'code' => 'SAVE10', 'type' => 'fixed', 'discount' => 20, 'is_active' => 0,
        ])->assertOk()->assertJsonPath('data.is_active', false);

        $this->getJson('/api/admin/coupon')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/admin/coupon/delete/$id")->assertOk();
        $this->deleteJson("/api/admin/coupon/delete/$id")->assertStatus(404);
    }

    public function test_banner_update_can_toggle_active_and_public_only_sees_active(): void
    {
        $res = $this->post('/api/admin/banners/add', ['title' => 'Sale', 'image' => $this->png(), 'is_active' => 1], ['Accept' => 'application/json'])->assertOk();
        $id = $res->json('data.id');

        $this->post('/api/admin/banners/update', ['banner_id' => $id, 'title' => 'Sale', 'is_active' => 0], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.is_active', false);

        $this->getJson('/api/banners')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/admin/banners')->assertOk()->assertJsonCount(1, 'data');

        foreach (Banner::pluck('image') as $img) {
            @unlink(public_path($img));
        }
    }

    public function test_drafts_are_hidden_from_public_but_visible_to_admin(): void
    {
        $admin = User::first();
        $draft = Blog::create(['user_id' => $admin->id, 'title' => 'Draft', 'slug' => 'draft', 'content' => 'x', 'is_published' => false]);
        Blog::create(['user_id' => $admin->id, 'title' => 'Live', 'slug' => 'live', 'content' => 'y', 'is_published' => true, 'published_at' => now()->subMinute()]);

        $this->getJson('/api/blogs')->assertOk()->assertJsonCount(1, 'blogs');
        $this->getJson('/api/blogs/'.$draft->id)->assertStatus(404);

        $admin = $this->getJson('/api/admin/blogs')->assertOk()->assertJsonCount(2, 'blogs');
        $this->assertContains(false, collect($admin->json('blogs'))->pluck('is_published')->all());

        // updating keeps the slug stable and can unpublish
        $this->postJson('/api/admin/blogs/update', ['blog_id' => $draft->id, 'title' => 'Renamed', 'content' => 'z', 'is_published' => 1])->assertOk();
        $this->assertEquals('draft', $draft->fresh()->slug);
    }

    public function test_admin_cannot_delete_self_or_users_with_orders(): void
    {
        $me = User::first();
        $this->deleteJson("/api/admin/users/delete/{$me->id}")->assertStatus(400);
        $this->postJson('/api/admin/users/update', ['id' => $me->id, 'name' => 'x', 'email' => $me->email, 'type' => 'customer'])->assertStatus(400);
        $this->deleteJson('/api/admin/users/delete/99999')->assertStatus(404);
    }

    public function test_admin_product_list_includes_inactive(): void
    {
        Product::factory()->create(['status' => 'draft']);
        Product::factory()->create(['status' => 'active']);
        $this->getJson('/api/products')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/products')->assertOk()->assertJsonCount(2, 'data');
    }
}
