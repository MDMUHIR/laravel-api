<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DeliveryCharge;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\VariantAttribute;
use Illuminate\Database\Seeder;

/**
 * Starter catalogue for a kids store. Idempotent: safe to run more than once
 * (existing products are updated by slug, variants by SKU, so stock is not wiped on re-seed).
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [];
        foreach (['Clothing' => 'clothing', 'Toys' => 'toys', 'School & Bags' => 'school-bags'] as $name => $slug) {
            $categories[$slug] = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $name.' for kids', 'status' => true]
            );
        }

        $catalogue = [
            [
                'name' => 'Kids Cotton T-Shirt',
                'slug' => 'kids-cotton-t-shirt',
                'category' => 'clothing',
                'short' => 'Soft 100% cotton tee',
                'description' => 'Breathable, soft cotton T-shirt that is gentle on kids skin. Machine washable.',
                'price' => 600,
                'offer' => 480,
                'variants' => [
                    ['KTS-RED-4Y', 600, 480, 20, ['Color' => 'Red', 'Size' => '4Y']],
                    ['KTS-RED-6Y', 650, 520, 15, ['Color' => 'Red', 'Size' => '6Y']],
                    ['KTS-BLU-4Y', 600, null, 12, ['Color' => 'Blue', 'Size' => '4Y']],
                    ['KTS-BLU-6Y', 650, null, 0, ['Color' => 'Blue', 'Size' => '6Y']],
                ],
            ],
            [
                'name' => 'Wooden Building Blocks',
                'slug' => 'wooden-building-blocks',
                'category' => 'toys',
                'short' => 'Colourful blocks set',
                'description' => 'Non-toxic painted wooden blocks that build creativity and motor skills. Ages 3+.',
                'price' => 1200,
                'offer' => 999,
                'variants' => [
                    ['WBB-50', 1200, 999, 25, ['Pieces' => '50']],
                    ['WBB-100', 2100, 1799, 10, ['Pieces' => '100']],
                ],
            ],
            [
                'name' => 'Cartoon School Backpack',
                'slug' => 'cartoon-school-backpack',
                'category' => 'school-bags',
                'short' => 'Lightweight and water resistant',
                'description' => 'Padded straps, roomy compartments and a water-resistant finish.',
                'price' => 1500,
                'offer' => null,
                'variants' => [
                    ['CSB-PINK', 1500, null, 18, ['Color' => 'Pink']],
                    ['CSB-GREEN', 1500, 1350, 9, ['Color' => 'Green']],
                ],
            ],
        ];

        foreach ($catalogue as $item) {
            $product = Product::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'short_description' => $item['short'],
                    'price' => $item['price'],
                    'offer_price' => $item['offer'],
                    'stock' => 0,
                    'status' => 'active',
                    'category_id' => $categories[$item['category']]->id,
                ]
            );

            foreach ($item['variants'] as [$sku, $price, $offer, $stock, $attributes]) {
                $variant = ProductVariant::firstOrNew(['sku' => $sku]);
                $variant->product_id = $product->id;
                $variant->price = $price;
                $variant->offer_price = $offer;
                if (! $variant->exists) {
                    $variant->stock = $stock; // never overwrite live stock on re-seed
                }
                $variant->save();

                $variant->attributes()->delete();
                foreach ($attributes as $attribute => $value) {
                    VariantAttribute::create(['variant_id' => $variant->id, 'attribute' => $attribute, 'value' => $value]);
                }
            }
        }

        DeliveryCharge::firstOrCreate(['name' => 'Dhaka'], ['charge' => 60, 'minimum_order' => null, 'status' => true]);
        DeliveryCharge::firstOrCreate(['name' => 'Other Districts'], ['charge' => 120, 'minimum_order' => null, 'status' => true]);
    }
}
