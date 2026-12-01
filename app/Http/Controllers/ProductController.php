<?php

namespace App\Http\Controllers;

<<<<<<< HEAD
use App\Models\OrderProduct;
=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\VariantImage;
use App\Models\VariantAttribute;
<<<<<<< HEAD
use App\Support\CatalogCache;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    /** Move an uploaded image into public/images after checking it really is an image. */
    private function storeImage($file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (! $file->isValid() || ! in_array($ext, self::IMAGE_EXTENSIONS, true) || ! str_starts_with((string) $file->getMimeType(), 'image/')) {
            throw ValidationException::withMessages(['images' => 'Only image files (jpg, png, gif, webp, avif) are allowed']);
        }
        $name = time().'-'.uniqid().'.'.$ext;
        $file->move(public_path('images'), $name);

        return 'images/'.$name;
    }

    /** Delete a stored upload; refuses anything outside public/images (external URLs, traversal). */
    private function deleteImageFile(?string $url): void
    {
        if ($url && str_starts_with($url, 'images/') && ! str_contains($url, '..')) {
            @unlink(public_path($url));
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getAdminProducts()
    {
        $products = Product::with('category', 'images', 'variants.images', 'variants.attributes')->latest('id')->get();

        return $this->success('Products retrieved successfully', $products);
    }

    public function getProducts(Request $request)
    {
        $products = CatalogCache::remember('products:all', 300, fn () => Product::active()
            ->with('category', 'images', 'variants.images', 'variants.attributes')
            ->latest('id')->get()->toArray());
=======
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function getProducts(Request $request)
    {
        $products = Product::with('category', 'images', 'variants.images', 'variants.attributes')->get();
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

        return $this->success('Products retrieved successfully', $products);
    }

    public function addProduct(Request $request)
    {
        if ($request->has('slug') && $request->slug === '') {
            $request->merge(['slug' => null]);
        }

        $rules = [
            'name' => 'required',
            'slug' => 'nullable|string|unique:products,slug',
            'description' => 'nullable',
            'short_description' => 'nullable',
            'price' => 'nullable|numeric|min:0',
            'offer_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'status' => 'nullable|string|in:active,draft,discontinued',
            'images' => 'nullable',
            'variants' => 'nullable|array',
<<<<<<< HEAD
            'variants.*.sku' => 'nullable|string|distinct|unique:product_variants,sku',
=======
            'variants.*.sku' => 'nullable|string',
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            'variants.*.price' => 'nullable|numeric|min:0',
            'variants.*.offer_price' => 'nullable|numeric|min:0',
            'variants.*.stock' => 'nullable|integer|min:0',
            'variants.*.attributes' => 'nullable|array',
            'variants.*.attributes.*.attribute' => 'required_with:variants.*.attributes|string',
            'variants.*.attributes.*.value' => 'required_with:variants.*.attributes|string',
            'variants.*.images' => 'nullable',
        ];

        $this->validate($request, $rules);

        $product = Product::create([
            'name' => $request->name,
<<<<<<< HEAD
            'slug' => $request->slug ?: $this->uniqueSlug($request->name),
=======
            'slug' => $request->slug ?? Str::slug($request->name),
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            'description' => $request->description ?? '',
            'short_description' => $request->short_description ?? '',
            'price' => $request->price ?? 0,
            'offer_price' => $request->offer_price,
            'stock' => $request->stock ?? 0,
            'category_id' => $request->category_id,
            'status' => $request->status ?? 'active',
        ]);

        if ($request->has('images')) {
            $this->saveProductImages($product->id, $request->input('images'), $request, 'images');
        }

        if ($request->has('variants')) {
            foreach ($request->variants as $index => $variantData) {
                $sku = $variantData['sku'] ?? strtoupper(Str::slug($request->name)).'-'.Str::upper(Str::random(3)).'-'.($index + 1);

                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => $sku,
                    'price' => $variantData['price'] ?? 0,
                    'offer_price' => $variantData['offer_price'] ?? null,
                    'stock' => $variantData['stock'] ?? 0,
                ]);

                if (!empty($variantData['attributes'])) {
                    foreach ($variantData['attributes'] as $attr) {
                        VariantAttribute::create([
                            'variant_id' => $variant->id,
                            'attribute' => $attr['attribute'],
                            'value' => $attr['value'],
                        ]);
                    }
                }

                $imagesKey = "variants.{$index}.images";
                if ($request->has($imagesKey)) {
                    $images = is_array($variantData['images'] ?? null) ? $variantData['images'] : [];
                    $this->saveVariantImages($variant->id, $images, $request, $imagesKey);
                }
            }
        }

        $product->load('category', 'images', 'variants.images', 'variants.attributes');

        return $this->success('Product added successfully', $product);
    }

    public function deleteProduct(Request $request, $id)
    {
        $product = Product::find($id);
        if (!$product) {
            return $this->error('Product not found', 404);
        }

<<<<<<< HEAD
        if (OrderProduct::where('product_id', $product->id)->exists()) {
            // Order history must be preserved: hide the product instead of deleting it.
            $product->update(['status' => 'discontinued']);

            return $this->success('Product has existing orders, so it was marked as discontinued instead of deleted');
        }

        foreach ($product->variants as $variant) {
            foreach ($variant->images as $img) {
                $this->deleteImageFile($img->url);
=======
        foreach ($product->variants as $variant) {
            foreach ($variant->images as $img) {
                @unlink(public_path($img->url));
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
                $img->delete();
            }
            $variant->attributes()->delete();
            $variant->delete();
        }

        foreach ($product->images as $image) {
<<<<<<< HEAD
            $this->deleteImageFile($image->url);
=======
            @unlink(public_path($image->url));
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            $image->delete();
        }

        $product->delete();

        return $this->success('Product deleted successfully');
    }

    public function getSingleProduct(Request $request, $identifier)
    {
<<<<<<< HEAD
        $product = CatalogCache::remember('product:'.md5((string) $identifier), 300, function () use ($identifier) {
            $query = Product::active()->with('category', 'images', 'variants.images', 'variants.attributes');
            $found = is_numeric($identifier) ? $query->find($identifier) : $query->where('slug', $identifier)->first();

            return $found?->toArray();
        });
=======
        $query = Product::with('category', 'images', 'variants.images', 'variants.attributes');

        if (is_numeric($identifier)) {
            $product = $query->find($identifier);
        } else {
            $product = $query->where('slug', $identifier)->first();
        }
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

        if (!$product) {
            return $this->error('Product not found', 404);
        }

        return $this->success('Product retrieved successfully', $product);
    }

    public function updateProduct(Request $request)
    {
        if ($request->has('slug') && $request->slug === '') {
            $request->merge(['slug' => null]);
        }

        $rules = [
            'product_id' => 'required|exists:products,id',
            'name' => 'required',
            'slug' => 'nullable|string|unique:products,slug,'.$request->product_id,
            'description' => 'nullable',
            'short_description' => 'nullable',
            'price' => 'nullable|numeric|min:0',
            'offer_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'status' => 'nullable|string|in:active,draft,discontinued',
            'images' => 'nullable',
            'variants' => 'nullable|array',
            'variants.*.id' => 'nullable|integer',
<<<<<<< HEAD
            'variants.*.sku' => 'nullable|string|distinct',
=======
            'variants.*.sku' => 'nullable|string',
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            'variants.*.price' => 'nullable|numeric|min:0',
            'variants.*.offer_price' => 'nullable|numeric|min:0',
            'variants.*.stock' => 'nullable|integer|min:0',
            'variants.*.attributes' => 'nullable|array',
            'variants.*.attributes.*.attribute' => 'required_with:variants.*.attributes|string',
            'variants.*.attributes.*.value' => 'required_with:variants.*.attributes|string',
            'variants.*.images' => 'nullable',
            'variants.*.images_to_keep' => 'nullable|array',
            'variants.*.images_to_keep.*' => 'integer',
        ];

        $this->validate($request, $rules);

        $product = Product::find($request->product_id);
        if (!$product) {
            return $this->error('Product not found', 404);
        }

<<<<<<< HEAD
        foreach ((array) $request->variants as $i => $v) {
            if (!empty($v['sku'])) {
                $clash = ProductVariant::where('sku', $v['sku'])
                    ->when(!empty($v['id']), fn ($q) => $q->where('id', '!=', $v['id']))
                    ->exists();
                if ($clash) {
                    return $this->error('SKU "'.$v['sku'].'" is already used by another variant', 422);
                }
            }
        }

        $updateData = [];
        if ($request->has('name')) $updateData['name'] = $request->name;
        if ($request->filled('slug')) $updateData['slug'] = $request->slug;
=======
        $updateData = [];
        if ($request->has('name')) $updateData['name'] = $request->name;
        if ($request->has('slug')) $updateData['slug'] = $request->slug;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        if ($request->has('description')) $updateData['description'] = $request->description;
        if ($request->has('short_description')) $updateData['short_description'] = $request->short_description;
        if ($request->has('price')) $updateData['price'] = $request->price;
        if ($request->has('offer_price')) $updateData['offer_price'] = $request->offer_price;
        if ($request->has('stock')) $updateData['stock'] = $request->stock;
        if ($request->has('category_id')) $updateData['category_id'] = $request->category_id;
        if ($request->has('status')) $updateData['status'] = $request->status;
        if (!empty($updateData)) {
            $product->update($updateData);
        }

        if ($request->has('images')) {
            $this->saveProductImages($product->id, $request->input('images'), $request, 'images');
        }

        if ($request->has('variants')) {
            $existingVariantIds = $product->variants()->pluck('id')->toArray();
            $newVariantIds = [];

            foreach ($request->variants as $index => $variantData) {
                $imagesToKeep = $variantData['images_to_keep'] ?? [];
                $variant = null;

                if (isset($variantData['id'])) {
                    $variant = ProductVariant::find($variantData['id']);
                    if ($variant && $variant->product_id == $product->id) {
                        $updateData = [];
                        if (isset($variantData['sku'])) $updateData['sku'] = $variantData['sku'];
                        if (isset($variantData['price'])) $updateData['price'] = $variantData['price'];
                        if (array_key_exists('offer_price', $variantData)) $updateData['offer_price'] = $variantData['offer_price'];
                        if (isset($variantData['stock'])) $updateData['stock'] = $variantData['stock'];
                        $variant->update($updateData);
                        $newVariantIds[] = $variant->id;
                    } else {
                        $variant = null;
                    }
                }

                if (!$variant) {
                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'sku' => $variantData['sku'] ?? 'SKU-'.Str::upper(Str::random(6)),
                        'price' => $variantData['price'] ?? 0,
                        'offer_price' => $variantData['offer_price'] ?? null,
                        'stock' => $variantData['stock'] ?? 0,
                    ]);
                    $newVariantIds[] = $variant->id;
                }

                if (isset($variantData['attributes'])) {
                    $variant->attributes()->delete();
                    foreach ($variantData['attributes'] as $attr) {
                        VariantAttribute::create([
                            'variant_id' => $variant->id,
                            'attribute' => $attr['attribute'],
                            'value' => $attr['value'],
                        ]);
                    }
                }

                if (array_key_exists('images_to_keep', $variantData) || array_key_exists('images', $variantData)) {
                    foreach ($variant->images as $img) {
                        if (!in_array($img->id, $imagesToKeep)) {
<<<<<<< HEAD
                            $this->deleteImageFile($img->url);
=======
                            @unlink(public_path($img->url));
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
                            $img->delete();
                        }
                    }
                }

                $imagesKey = "variants.{$index}.images";
                if ($request->has($imagesKey)) {
                    $images = is_array($variantData['images'] ?? null) ? $variantData['images'] : [];
                    $this->saveVariantImages($variant->id, $images, $request, $imagesKey);
                }
            }

            $variantsToDelete = array_diff($existingVariantIds, $newVariantIds);
            if (!empty($variantsToDelete)) {
                $variantsToDeleteModels = ProductVariant::whereIn('id', $variantsToDelete)->get();
                foreach ($variantsToDeleteModels as $v) {
<<<<<<< HEAD
                    if (OrderProduct::where('variant_id', $v->id)->exists()) {
                        $v->update(['stock' => 0]);
                        continue;
                    }
                    foreach ($v->images as $img) {
                        $this->deleteImageFile($img->url);
=======
                    foreach ($v->images as $img) {
                        @unlink(public_path($img->url));
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
                        $img->delete();
                    }
                    $v->attributes()->delete();
                    $v->delete();
                }
            }
        }

        $product->load('category', 'images', 'variants.images', 'variants.attributes');

        return $this->success('Product updated successfully', $product);
    }

    public function deleteProductImage(Request $request, $productId, $imageId)
    {
        $image = ProductImage::where('id', $imageId)->where('product_id', $productId)->first();
        if (!$image) {
            return $this->error('Image not found', 404);
        }

<<<<<<< HEAD
        $this->deleteImageFile($image->url);
=======
        @unlink(public_path($image->url));
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        $image->delete();

        return $this->success('Image deleted successfully');
    }

    public function searchProducts(Request $request)
    {
<<<<<<< HEAD
        $query = Product::active()->with('category', 'images', 'variants.images', 'variants.attributes');
=======
        $query = Product::with('category', 'images', 'variants.images', 'variants.attributes');
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

        $searchTerm = $request->get('q') ?? $request->get('search');

        if ($searchTerm && !empty($searchTerm)) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('description', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhereHas('variants', function ($v) use ($searchTerm) {
                        $v->where('sku', 'LIKE', '%'.$searchTerm.'%')
                          ->orWhereHas('attributes', function ($a) use ($searchTerm) {
                              $a->where('value', 'LIKE', '%'.$searchTerm.'%');
                          });
                    });
            });
        }

        if ($request->has('category_id') && !empty($request->category_id)) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('min_price') && !empty($request->min_price)) {
            $query->where(function ($q) use ($request) {
                $q->where('price', '>=', $request->min_price)
                  ->orWhereHas('variants', function ($v) use ($request) {
                      $v->where('price', '>=', $request->min_price);
                  });
            });
        }

        if ($request->has('max_price') && !empty($request->max_price)) {
            $query->where(function ($q) use ($request) {
                $q->where('price', '<=', $request->max_price)
                  ->orWhereHas('variants', function ($v) use ($request) {
                      $v->where('price', '<=', $request->max_price);
                  });
            });
        }

        if ($request->has('in_stock')) {
            $inStock = filter_var($request->in_stock, FILTER_VALIDATE_BOOLEAN);
            if ($inStock) {
                $query->where(function ($q) {
                    $q->where('stock', '>', 0)
                      ->orWhereHas('variants', function ($v) {
                          $v->where('stock', '>', 0);
                      });
                });
            }
        }

        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        $allowedSortFields = ['name', 'price', 'created_at', 'stock'];
        if (in_array($sortBy, $allowedSortFields)) {
            $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
        }

        $perPage = $request->get('per_page', 12);
        $perPage = min(max($perPage, 1), 100);

<<<<<<< HEAD
        $page = (int) $request->get('page', 1);
        $cacheKey = 'search:'.md5(json_encode($request->query()));
        $products = CatalogCache::remember($cacheKey, 120, fn () => $query->paginate($perPage, ['*'], 'page', $page)->toArray());
=======
        $products = $query->paginate($perPage);
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

        return $this->success('Products retrieved successfully', $products);
    }

    private function saveProductImages($productId, $images, Request $request, $baseKey)
    {
        if ($images === null) {
            if ($request->hasFile($baseKey)) {
                $files = $request->file($baseKey);
                $images = [];
                foreach ($files as $i => $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        $images[] = ['url' => $file, 'is_featured' => false];
                    }
                }
            }
        }

        if (empty($images) || !is_array($images)) {
            return;
        }

        foreach ($images as $index => $imageData) {
            if (is_string($imageData)) {
                continue;
            }

            $isFeatured = filter_var($imageData['is_featured'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $url = null;

            $fileKey = $baseKey.'.'.$index.'.url';
            if ($request->hasFile($fileKey)) {
<<<<<<< HEAD
                $url = $this->storeImage($request->file($fileKey));
            } elseif (!empty($imageData['url']) && is_string($imageData['url'])) {
                $url = $imageData['url'];
            } elseif (isset($imageData['url']) && $imageData['url'] instanceof \Illuminate\Http\UploadedFile) {
                $url = $this->storeImage($imageData['url']);
=======
                $file = $request->file($fileKey);
                $imageName = time().'-'.uniqid().'.'.$file->extension();
                $file->move(public_path('images'), $imageName);
                $url = 'images/'.$imageName;
            } elseif (!empty($imageData['url']) && is_string($imageData['url'])) {
                $url = $imageData['url'];
            } elseif (isset($imageData['url']) && $imageData['url'] instanceof \Illuminate\Http\UploadedFile) {
                $imageName = time().'-'.uniqid().'.'.$imageData['url']->extension();
                $imageData['url']->move(public_path('images'), $imageName);
                $url = 'images/'.$imageName;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            } elseif (isset($imageData['url']) && is_array($imageData['url'])) {
                continue;
            }

            if ($url) {
                ProductImage::create([
                    'product_id' => $productId,
                    'url' => $url,
                    'is_featured' => $isFeatured,
                ]);
            }
        }
    }

    private function saveVariantImages($variantId, $images, Request $request, $baseKey)
    {
        if ($images === null) {
            if ($request->hasFile($baseKey)) {
                $files = $request->file($baseKey);
                $images = [];
                foreach ($files as $i => $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        $images[] = ['url' => $file, 'is_featured' => false];
                    }
                }
            }
        }

        if (empty($images) || !is_array($images)) {
            return;
        }

        foreach ($images as $index => $imageData) {
            if (is_string($imageData)) {
                continue;
            }

            $isFeatured = filter_var($imageData['is_featured'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $url = null;

            $fileKey = $baseKey.'.'.$index.'.url';
            if ($request->hasFile($fileKey)) {
<<<<<<< HEAD
                $url = $this->storeImage($request->file($fileKey));
            } elseif (!empty($imageData['url']) && is_string($imageData['url'])) {
                $url = $imageData['url'];
            } elseif (isset($imageData['url']) && $imageData['url'] instanceof \Illuminate\Http\UploadedFile) {
                $url = $this->storeImage($imageData['url']);
=======
                $file = $request->file($fileKey);
                $imageName = time().'-'.uniqid().'.'.$file->extension();
                $file->move(public_path('images'), $imageName);
                $url = 'images/'.$imageName;
            } elseif (!empty($imageData['url']) && is_string($imageData['url'])) {
                $url = $imageData['url'];
            } elseif (isset($imageData['url']) && $imageData['url'] instanceof \Illuminate\Http\UploadedFile) {
                $imageName = time().'-'.uniqid().'.'.$imageData['url']->extension();
                $imageData['url']->move(public_path('images'), $imageName);
                $url = 'images/'.$imageName;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            } elseif (isset($imageData['url']) && is_array($imageData['url'])) {
                continue;
            }

            if ($url) {
                VariantImage::create([
                    'variant_id' => $variantId,
                    'url' => $url,
                    'is_featured' => $isFeatured,
                ]);
            }
        }
    }

    public function addVariant(Request $request, $id)
    {
        $this->validate($request, [
            'sku' => 'nullable|unique:product_variants,sku',
            'price' => 'nullable|numeric|min:0',
            'offer_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'attributes' => 'nullable|array',
            'attributes.*.attribute' => 'required_with:attributes|string',
            'attributes.*.value' => 'required_with:attributes|string',
            'images' => 'nullable',
        ]);

        $product = Product::find($id);
        if (!$product) {
            return $this->error('Product not found', 404);
        }

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $request->sku ?? 'SKU-'.Str::upper(Str::random(6)),
            'price' => $request->price ?? 0,
            'offer_price' => $request->offer_price,
            'stock' => $request->stock ?? 0,
        ]);

        $attrs = $request->input('attributes');
        if (!empty($attrs) && is_array($attrs)) {
            foreach ($attrs as $attr) {
                VariantAttribute::create([
                    'variant_id' => $variant->id,
                    'attribute' => $attr['attribute'],
                    'value' => $attr['value'],
                ]);
            }
        }

        if ($request->has('images')) {
            $images = $request->input('images');
            $this->saveVariantImages($variant->id, $images, $request, 'images');
        }

        $variant->load('images', 'attributes');

        return $this->success('Variant added successfully', $variant);
    }

    public function getAdminProduct(Request $request, $slug)
    {
        $product = Product::with('category', 'images', 'variants.images', 'variants.attributes')
            ->where('slug', $slug)->first();

        if (!$product) {
            return $this->error('Product not found', 404);
        }

        return $this->success('Product retrieved successfully', $product);
    }

    public function getAdminVariant(Request $request, $id)
    {
        $variant = ProductVariant::with('product', 'images', 'attributes')->find($id);

        if (!$variant) {
            return $this->error('Variant not found', 404);
        }

        return $this->success('Variant retrieved successfully', $variant);
    }

    public function deleteVariant(Request $request, $id)
    {
        $variant = ProductVariant::find($id);
        if (!$variant) {
            return $this->error('Variant not found', 404);
        }

<<<<<<< HEAD
        if (OrderProduct::where('variant_id', $variant->id)->exists()) {
            $variant->update(['stock' => 0]);

            return $this->success('Variant has existing orders, so its stock was set to 0 instead of deleting it');
        }

        foreach ($variant->images as $img) {
            $this->deleteImageFile($img->url);
=======
        foreach ($variant->images as $img) {
            @unlink(public_path($img->url));
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            $img->delete();
        }

        $variant->attributes()->delete();
        $variant->delete();

        return $this->success('Variant deleted successfully');
    }

    public function updateVariant(Request $request, $id)
    {
        $this->validate($request, [
            'sku' => 'nullable|unique:product_variants,sku,'.$id,
            'price' => 'nullable|numeric|min:0',
            'offer_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'attributes' => 'nullable|array',
            'attributes.*.attribute' => 'required_with:attributes|string',
            'attributes.*.value' => 'required_with:attributes|string',
            'images' => 'nullable',
            'images_to_keep' => 'nullable|array',
            'images_to_keep.*' => 'integer',
        ]);

        $variant = ProductVariant::find($id);
        if (!$variant) {
            return $this->error('Variant not found', 404);
        }

        $updateData = [];
        if ($request->has('sku')) $updateData['sku'] = $request->sku;
        if ($request->has('price')) $updateData['price'] = $request->price;
        if ($request->has('offer_price')) $updateData['offer_price'] = $request->offer_price;
        if ($request->has('stock')) $updateData['stock'] = $request->stock;
        if (!empty($updateData)) {
            $variant->update($updateData);
        }

        $attrs = $request->input('attributes');
        if (!empty($attrs) && is_array($attrs)) {
            $variant->attributes()->delete();
            foreach ($attrs as $attr) {
                VariantAttribute::create([
                    'variant_id' => $variant->id,
                    'attribute' => $attr['attribute'],
                    'value' => $attr['value'],
                ]);
            }
        }

        if ($request->has('images_to_keep') || $request->has('images')) {
            $keepIds = $request->input('images_to_keep', []);

            foreach ($variant->images as $img) {
                if (!in_array($img->id, $keepIds)) {
<<<<<<< HEAD
                    $this->deleteImageFile($img->url);
=======
                    @unlink(public_path($img->url));
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
                    $img->delete();
                }
            }

            if ($request->has('images')) {
                $images = $request->input('images');
                $this->saveVariantImages($variant->id, $images, $request, 'images');
            }
        }

        $variant->load('images', 'attributes');

        return $this->success('Variant updated successfully', $variant);
    }

    public function addVariantImage(Request $request, $id)
    {
        $this->validate($request, [
            'url' => 'nullable',
            'is_featured' => 'nullable|boolean',
        ]);

        $variant = ProductVariant::find($id);
        if (!$variant) {
            return $this->error('Variant not found', 404);
        }

        $isFeatured = filter_var($request->input('is_featured', false), FILTER_VALIDATE_BOOLEAN);
        $url = null;

        if ($request->hasFile('url')) {
<<<<<<< HEAD
            $url = $this->storeImage($request->file('url'));
=======
            $file = $request->file('url');
            $imageName = time().'-'.uniqid().'.'.$file->extension();
            $file->move(public_path('images'), $imageName);
            $url = 'images/'.$imageName;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        } elseif ($request->filled('url')) {
            $url = $request->url;
        }

        if (!$url) {
            return $this->error('Image URL or file is required', 400);
        }

        $variantImage = VariantImage::create([
            'variant_id' => $variant->id,
            'url' => $url,
            'is_featured' => $isFeatured,
        ]);

        return $this->success('Image added successfully', $variantImage);
    }

    public function deleteVariantImage(Request $request, $variantId, $imageId)
    {
        $image = VariantImage::where('id', $imageId)->where('variant_id', $variantId)->first();
        if (!$image) {
            return $this->error('Image not found', 404);
        }

<<<<<<< HEAD
        $this->deleteImageFile($image->url);
=======
        @unlink(public_path($image->url));
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        $image->delete();

        return $this->success('Image deleted successfully');
    }
}
