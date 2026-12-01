<?php

namespace Database\Seeders;

use App\Models\Category;
<<<<<<< HEAD
use App\Models\DeliveryCharge;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\VariantAttribute;
use Illuminate\Database\Seeder;

/**
 * Starter catalogue for a kids store. Idempotent: safe to run more than once
 * (existing products are updated by slug, variants by SKU, so stock is not wiped on re-seed).
 */
=======
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\VariantImage;
use App\Models\VariantAttribute;
use Illuminate\Database\Seeder;

>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
class ProductSeeder extends Seeder
{
    public function run(): void
    {
<<<<<<< HEAD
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
=======
        $category = Category::firstOrCreate(
            ['slug' => 'smart-speakers'],
            ['name' => 'Smart Speakers', 'status' => true]
        );

        $product = Product::updateOrCreate(
            ['slug' => 'hoco-hc2-wireless-bluetooth-speaker'],
            [
                'name' => 'HOCO HC2 Wireless Bluetooth Speaker',
                'description' => 'Experience powerful sound and premium design with the HOCO HC2 Wireless Bluetooth Speaker. Featuring advanced audio technology, this portable speaker delivers rich, immersive bass and crystal-clear highs. Perfect for outdoor adventures, parties, or everyday listening.',
                'short_description' => 'Portable Bluetooth speaker with rich bass',
                'price' => 2099,
                'offer_price' => 1441,
                'stock' => 23,
                'status' => 'active',
                'category_id' => $category->id,
            ]
        );

        ProductImage::where('product_id', $product->id)->delete();
        foreach ([
            ['url' => 'images/1778527736-6a022df8d8ec8.jpg', 'is_featured' => true],
            ['url' => 'images/1778599509-6a03465556aaa.jpg', 'is_featured' => false],
        ] as $image) {
            ProductImage::create(array_merge(['product_id' => $product->id], $image));
        }

        $product->variants()->delete();

        $greenVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'HOCO-HC2-GREEN',
            'price' => 1441,
            'offer_price' => 1441,
            'stock' => 0,
        ]);
        VariantAttribute::create(['variant_id' => $greenVariant->id, 'attribute' => 'Color', 'value' => 'Green']);
        VariantImage::create(['variant_id' => $greenVariant->id, 'url' => 'images/hoco-hc2-green-1.jpg', 'is_featured' => true]);
        VariantImage::create(['variant_id' => $greenVariant->id, 'url' => 'images/hoco-hc2-green-2.jpg', 'is_featured' => false]);

        $blackVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'HOCO-HC2-BLACK',
            'price' => 1499,
            'offer_price' => 1399,
            'stock' => 15,
        ]);
        VariantAttribute::create(['variant_id' => $blackVariant->id, 'attribute' => 'Color', 'value' => 'Black']);
        VariantImage::create(['variant_id' => $blackVariant->id, 'url' => 'images/hoco-hc2-black-1.jpg', 'is_featured' => true]);

        $camoVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'HOCO-HC2-CAMO',
            'price' => 1550,
            'offer_price' => 1441,
            'stock' => 8,
        ]);
        VariantAttribute::create(['variant_id' => $camoVariant->id, 'attribute' => 'Color', 'value' => 'Camouflage']);
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    }
}
