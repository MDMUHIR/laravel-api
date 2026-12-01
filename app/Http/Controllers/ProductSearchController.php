<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\CatalogCache;
use Illuminate\Http\Request;

/**
 * Public product browsing: server-side search, filtering, sorting and pagination.
 *
 * GET /api/products/search   q, category (slug|id, comma separated), min_price, max_price,
 *                            in_stock, on_sale, sort, page, per_page
 * GET /api/products/filters  facets for the filter UI (categories with counts, price range)
 */
class ProductSearchController extends Controller
{
    private const SORTS = ['relevance', 'newest', 'oldest', 'price_asc', 'price_desc', 'name_asc', 'name_desc'];

    /** Price a customer actually pays for a row of the given table alias. */
    private static function effective(string $t): string
    {
        return "CASE WHEN {$t}.offer_price IS NOT NULL AND {$t}.offer_price > 0 AND {$t}.offer_price < {$t}.price "
            ."THEN {$t}.offer_price ELSE {$t}.price END";
    }

    /** "Starting at" price: cheapest variant if the product has variants, else its own price. */
    private static function startingPrice(): string
    {
        return '(CASE WHEN EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = products.id) '
            .'THEN (SELECT MIN('.self::effective('pv').') FROM product_variants pv WHERE pv.product_id = products.id) '
            .'ELSE '.self::effective('products').' END)';
    }

    private static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    public function search(Request $request)
    {
        $params = $this->normalise($request);
        $key = 'search:'.md5(json_encode($params));

        $result = CatalogCache::remember($key, 120, function () use ($params) {
            $query = Product::active()
                ->select('products.*')
                ->selectRaw(self::startingPrice().' as min_price')
                ->with('category', 'images', 'variants.images', 'variants.attributes');

            $this->applyFilters($query, $params);
            $this->applySort($query, $params);

            $page = $query->paginate($params['per_page'], ['*'], 'page', $params['page']);

            return $page->toArray();
        });

        return $this->success('Products retrieved successfully', $result);
    }

    public function filters()
    {
        $data = CatalogCache::remember('search-filters', 300, function () {
            $categories = Category::query()
                ->withCount(['products as products_count' => fn ($q) => $q->where('status', 'active')])
                ->orderBy('name')
                ->get(['id', 'name', 'slug'])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'products_count' => (int) $c->products_count,
                ])->all();

            $prices = Product::active()->selectRaw(self::startingPrice().' as p')->pluck('p')->map(fn ($v) => (float) $v);

            return [
                'categories' => $categories,
                'price' => [
                    'min' => $prices->isEmpty() ? 0 : floor($prices->min()),
                    'max' => $prices->isEmpty() ? 0 : ceil($prices->max()),
                ],
                'total' => $prices->count(),
            ];
        });

        return $this->success('Filters retrieved successfully', $data);
    }

    /** Validate and canonicalise the query string (also makes the cache key stable). */
    private function normalise(Request $request): array
    {
        $q = trim((string) ($request->query('q') ?? $request->query('search') ?? ''));
        $q = mb_substr($q, 0, 100);

        $categories = collect(explode(',', (string) ($request->query('category') ?? $request->query('category_id') ?? '')))
            ->map(fn ($c) => trim($c))->filter()->unique()->take(10)->sort()->values()->all();

        $min = is_numeric($request->query('min_price')) ? max((float) $request->query('min_price'), 0) : null;
        $max = is_numeric($request->query('max_price')) ? max((float) $request->query('max_price'), 0) : null;
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $sort = (string) $request->query('sort', '');
        if (! in_array($sort, self::SORTS, true)) {
            // legacy sort_by / sort_order support
            $by = $request->query('sort_by');
            $dir = $request->query('sort_order') === 'asc' ? 'asc' : 'desc';
            $sort = match ($by) {
                'price' => "price_{$dir}",
                'name' => "name_{$dir}",
                'created_at' => $dir === 'asc' ? 'oldest' : 'newest',
                default => $q !== '' ? 'relevance' : 'newest',
            };
        }
        if ($sort === 'relevance' && $q === '') {
            $sort = 'newest';
        }

        return [
            'q' => $q,
            'categories' => $categories,
            'min_price' => $min,
            'max_price' => $max,
            'in_stock' => filter_var($request->query('in_stock'), FILTER_VALIDATE_BOOLEAN),
            'on_sale' => filter_var($request->query('on_sale'), FILTER_VALIDATE_BOOLEAN),
            'sort' => $sort,
            'page' => max((int) $request->query('page', 1), 1),
            'per_page' => min(max((int) $request->query('per_page', 12), 1), 48),
        ];
    }

    private function applyFilters($query, array $p): void
    {
        foreach (array_slice(preg_split('/\s+/', $p['q'], -1, PREG_SPLIT_NO_EMPTY), 0, 5) as $word) {
            $like = '%'.self::escapeLike($word).'%';
            $query->where(function ($w) use ($like) {
                $w->where('products.name', 'like', $like)
                    ->orWhere('products.short_description', 'like', $like)
                    ->orWhere('products.description', 'like', $like)
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like))
                    ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $like)
                        ->orWhereHas('attributes', fn ($a) => $a->where('value', 'like', $like)));
            });
        }

        if ($p['categories']) {
            $ids = array_filter($p['categories'], 'is_numeric');
            $slugs = array_diff($p['categories'], $ids);
            $query->where(function ($w) use ($ids, $slugs) {
                if ($ids) {
                    $w->orWhereIn('products.category_id', $ids);
                }
                if ($slugs) {
                    $w->orWhereHas('category', fn ($c) => $c->whereIn('slug', $slugs));
                }
            });
        }

        if ($p['min_price'] !== null) {
            $query->whereRaw(self::startingPrice().' >= CAST(? AS DECIMAL(12,2))', [$p['min_price']]);
        }
        if ($p['max_price'] !== null) {
            $query->whereRaw(self::startingPrice().' <= CAST(? AS DECIMAL(12,2))', [$p['max_price']]);
        }

        if ($p['in_stock']) {
            $query->where(function ($w) {
                $w->where(fn ($own) => $own->whereDoesntHave('variants')->where('products.stock', '>', 0))
                    ->orWhereHas('variants', fn ($v) => $v->where('stock', '>', 0));
            });
        }

        if ($p['on_sale']) {
            $query->where(function ($w) {
                $w->whereRaw('products.offer_price > 0 AND products.offer_price < products.price')
                    ->orWhereHas('variants', fn ($v) => $v->whereRaw('product_variants.offer_price > 0 AND product_variants.offer_price < product_variants.price'));
            });
        }
    }

    private function applySort($query, array $p): void
    {
        match ($p['sort']) {
            'price_asc' => $query->orderByRaw('min_price asc')->orderByDesc('products.id'),
            'price_desc' => $query->orderByRaw('min_price desc')->orderByDesc('products.id'),
            'name_asc' => $query->orderBy('products.name'),
            'name_desc' => $query->orderByDesc('products.name'),
            'oldest' => $query->orderBy('products.id'),
            'relevance' => $query
                ->orderByRaw('CASE WHEN products.name LIKE ? THEN 0 ELSE 1 END', ['%'.self::escapeLike($p['q']).'%'])
                ->orderByDesc('products.id'),
            default => $query->orderByDesc('products.id'),
        };
    }
}
