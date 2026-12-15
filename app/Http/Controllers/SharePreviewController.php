<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\CatalogCache;
use Illuminate\Support\Str;

/**
 * Link-preview pages for social sharing.
 *
 * The storefront is a single-page app, so WhatsApp / Facebook / Telegram crawlers (which do not run
 * JavaScript) would only see the generic page. The storefront's .htaccess sends those crawlers here
 * instead: a tiny HTML page carrying the product's title, description, price and image as Open Graph
 * tags. Real visitors who land here are redirected to the product page straight away.
 */
class SharePreviewController extends Controller
{
    public function product(string $identifier)
    {
        $frontend = rtrim((string) config('app.frontend_url'), '/');

        $data = CatalogCache::remember('share:product:'.md5($identifier), 600, function () use ($identifier) {
            $query = Product::active()->with(['images', 'variants.images']);
            $product = is_numeric($identifier) ? $query->find($identifier) : $query->where('slug', $identifier)->first();
            if (! $product) {
                return null;
            }

            $image = $product->images->firstWhere('is_featured', true)?->url
                ?? $product->images->first()?->url
                ?? $product->variants->flatMap->images->first()?->url;

            $prices = $product->variants->map(fn ($v) => (float) ($v->offer_price ?: $v->price))->filter();
            $price = $prices->isNotEmpty() ? $prices->min() : (float) ($product->offer_price ?: $product->price);

            return [
                'slug' => $product->slug ?: (string) $product->id,
                'name' => $product->name,
                'description' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) ($product->short_description ?: $product->description)))), 200),
                'image' => $image,
                'price' => $price,
                'in_stock' => $product->variants->isNotEmpty()
                    ? $product->variants->sum('stock') > 0
                    : (int) $product->stock > 0,
            ];
        });

        if (! $data) {
            return redirect()->away($frontend.'/products', 302);
        }

        $pageUrl = $frontend.'/products/'.$data['slug'];
        $image = $data['image'] ? url('/'.ltrim($data['image'], '/')) : $frontend.'/logo-horizontal.webp';
        $priceText = $data['price'] > 0 ? '৳'.rtrim(rtrim(number_format($data['price'], 2, '.', ''), '0'), '.') : null;
        $description = trim(($priceText ? "{$priceText} · " : '').($data['description'] ?: 'Shop kids toys, clothes and essentials at Kidspare.'));
        $title = $data['name'].' | Kidspare';

        $html = view('share.product', compact('title', 'description', 'image', 'pageUrl', 'data', 'priceText'))->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
