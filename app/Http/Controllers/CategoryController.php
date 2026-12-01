<?php

namespace App\Http\Controllers;

<<<<<<< HEAD
use App\Models\Category;
use App\Support\CatalogCache;
use Illuminate\Http\Request;
=======
use Illuminate\Http\Request;
use App\Models\Category;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
use Illuminate\Support\Str;

class CategoryController extends Controller
{
<<<<<<< HEAD
    public function getCategories(Request $request)
    {
        return $this->success('Categories retrieved successfully', CatalogCache::remember('categories', 600, fn () => Category::all()->toArray()));
    }

    public function addCategory(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'required|image|max:5120',
        ]);

        $category = new Category;
        $category->name = $request->name;
        $category->slug = $this->uniqueSlug($request->name);
        $category->description = $request->description;
        $category->image = $this->storeImage($request->file('image'));
=======
    public function getCategories(Request $request) {
        $categories = Category::all();
        return $this->success('Categories retrieved successfully', $categories);
    }
    public function addCategory(Request $request) {
        $this->validate($request, [
            'name' => 'required',
            'description' => 'required',
            'image' => 'required',
        ]);

        // handle image upload
        $image = $request->file('image');
        $image_name = time() . '.' . $image->extension();
        $image->move(public_path('images'), $image_name);

        $category = new Category();
        $category->name = $request->name;
        $category->slug = Str::slug($request->name);
        $category->description = $request->description;
        $category->image = "images/".$image_name;
        // $category->status = $request->status;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        $category->save();

        return $this->success('Category added successfully', $category);
    }

<<<<<<< HEAD
    public function updateCategory(Request $request)
    {
        $this->validate($request, [
            'id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:5120',
            'status' => 'nullable|boolean',
        ]);

        $category = Category::find($request->id);
        $category->name = $request->name;
        if ($request->has('description')) {
            $category->description = $request->description;
        }
        if ($request->has('status')) {
            $category->status = $request->boolean('status');
        }
        if ($request->hasFile('image')) {
            $this->deleteImage($category->image);
            $category->image = $this->storeImage($request->file('image'));
        }
        $category->save();

        return $this->success('Category updated successfully', $category);
    }

    public function deleteCategory(Request $request, $id)
    {
        $category = Category::find($id);
        if (! $category) {
            return $this->error('Category not found', 404);
        }
        if ($category->products()->exists()) {
            return $this->error('Category has products; move or delete them first', 409);
        }
        $this->deleteImage($category->image);
        $category->delete();

        return $this->success('Category deleted successfully');
    }

    private function storeImage($file): string
    {
        $name = time().'-'.uniqid().'.'.$file->extension();
        $file->move(public_path('images'), $name);

        return 'images/'.$name;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'images/')) {
            @unlink(public_path($path));
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
=======
    public function deleteCategory (Request $request, $id) {
        $category = Category::find($id);
        if (!$category) {
            return $this->error('Category not found', 404);
        }
        @unlink(public_path($category->image));
        $category->delete();
        return $this->success('Category deleted successfully');
    }
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
}
