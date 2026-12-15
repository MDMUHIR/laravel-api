<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FooterSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'about' => 'Best kids store',
            'contact' => ['phone' => '+8801700000000', 'email' => 'hello@kidspare.shop', 'address' => 'Dhaka', 'hours' => '10-8'],
            'social' => [['platform' => 'facebook', 'url' => 'https://facebook.com/kidspare']],
            'columns' => [['title' => 'Shop', 'links' => [['label' => 'All', 'url' => '/products'], ['label' => 'Mail', 'url' => 'mailto:hi@kidspare.shop']]]],
            'payment_methods' => ['bkash', 'cod', 'bkash'],
            'copyright' => '© {year} Kidspare',
        ], $overrides);
    }

    public function test_public_footer_returns_defaults_before_anything_is_saved(): void
    {
        $this->getJson('/api/settings/footer')->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['data' => ['about', 'contact' => ['phone', 'email', 'address', 'hours'], 'social', 'columns', 'payment_methods', 'copyright']]);
    }

    public function test_admin_can_update_and_public_sees_it_immediately(): void
    {
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));

        $this->getJson('/api/settings/footer')->assertOk(); // warm the cache

        $this->postJson('/api/admin/settings/footer', $this->payload())->assertOk()
            ->assertJsonPath('data.contact.email', 'hello@kidspare.shop')
            ->assertJsonPath('data.payment_methods', ['bkash', 'cod']);

        $this->getJson('/api/settings/footer')->assertOk()
            ->assertJsonPath('data.about', 'Best kids store')
            ->assertJsonPath('data.columns.0.links.1.url', 'mailto:hi@kidspare.shop')
            ->assertJsonPath('data.social.0.platform', 'facebook');

        $this->getJson('/api/admin/settings/footer')->assertOk()
            ->assertJsonPath('data.footer.about', 'Best kids store')
            ->assertJsonStructure(['data' => ['options' => ['social_platforms', 'payment_methods']]]);

        $this->postJson('/api/admin/settings/footer/reset')->assertOk();
        $this->getJson('/api/settings/footer')->assertJsonPath('data.social', []);
    }

    public function test_invalid_footer_input_is_rejected_with_clear_messages(): void
    {
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));

        $this->postJson('/api/admin/settings/footer', $this->payload(['social' => [['platform' => 'myspace', 'url' => 'https://x.com']]]))
            ->assertStatus(422)->assertJsonValidationErrors('social.0.platform');

        $this->postJson('/api/admin/settings/footer', $this->payload(['columns' => [['title' => 'X', 'links' => [['label' => 'Bad', 'url' => 'javascript:alert(1)']]]]]))
            ->assertStatus(422)->assertJsonValidationErrors('columns.0.links.0.url');

        $this->postJson('/api/admin/settings/footer', $this->payload(['social' => [['platform' => 'facebook', 'url' => 'facebook.com/kidspare']]]))
            ->assertStatus(422)->assertJsonValidationErrors('social.0.url');
    }

    public function test_only_admins_can_change_the_footer(): void
    {
        $this->postJson('/api/admin/settings/footer', $this->payload())->assertStatus(401);

        Sanctum::actingAs(User::factory()->create(['type' => 'customer']));
        $this->postJson('/api/admin/settings/footer', $this->payload())->assertStatus(403);
    }
}
