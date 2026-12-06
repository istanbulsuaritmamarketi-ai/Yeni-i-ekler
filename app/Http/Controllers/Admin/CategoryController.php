<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\ImageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = Category::withCount(['products', 'products as active_products_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($categories as $cat) {
            $cat->matched_products_count = ! empty($cat->parsedAutoKeywords())
                ? $cat->scopeMatchingProductsQuery(\App\Models\Product::where('is_active', true))->count()
                : (int) $cat->active_products_count;
        }

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories',
            'description' => 'nullable|string',
            'auto_keywords' => 'nullable|string|max:1000',
            'image' => 'nullable|mimes:jpeg,png,jpg,webp,gif,svg,jfif,avif,bmp|max:25600',
            'sort_order' => 'integer',
        ], [
            'image.mimes' => 'Kategori görseli yalnızca JPG, PNG, WEBP, GIF, SVG veya AVIF formatında olmalıdır.',
            'image.max' => 'Kategori görseli en fazla 25 MB olabilir.',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $data['show_in_header'] = $request->boolean('show_in_header', true);
        $data['show_in_quick_bar'] = $request->boolean('show_in_quick_bar', true);

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $data['image_path'] = ImageOptimizerService::optimizeAndStore($request->file('image'), 'categories', 800, 800, 85);
        }
        unset($data['image']);

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori başarıyla eklendi.');
    }

    public function edit(Category $category)
    {
        $category->loadCount('products');

        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories,slug,'.$category->id,
            'description' => 'nullable|string',
            'auto_keywords' => 'nullable|string|max:1000',
            'image' => 'nullable|mimes:jpeg,png,jpg,webp,gif,svg,jfif,avif,bmp|max:25600',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ], [
            'image.mimes' => 'Kategori görseli yalnızca JPG, PNG, WEBP, GIF, SVG veya AVIF formatında olmalıdır.',
            'image.max' => 'Kategori görseli en fazla 25 MB olabilir.',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['show_in_header'] = $request->boolean('show_in_header');
        $data['show_in_quick_bar'] = $request->boolean('show_in_quick_bar');

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            if ($category->image_path && Storage::disk('public')->exists($category->image_path)) {
                Storage::disk('public')->delete($category->image_path);
            }
            $data['image_path'] = ImageOptimizerService::optimizeAndStore($request->file('image'), 'categories', 800, 800, 85);
        }
        unset($data['image']);

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori güncellendi.');
    }

    public function toggleField(Category $category, string $field)
    {
        if (! in_array($field, ['is_active', 'show_in_header', 'show_in_quick_bar'], true)) {
            abort(404);
        }

        $category->update([$field => ! (bool) $category->{$field}]);

        return back()->with('success', "{$category->name} kategori ayarı güncellendi.");
    }

    public function deleteImage(Category $category)
    {
        if ($category->image_path && Storage::disk('public')->exists($category->image_path)) {
            Storage::disk('public')->delete($category->image_path);
        }
        $category->update(['image_path' => null]);

        return back()->with('success', 'Kategori görseli başarıyla kaldırıldı.');
    }

    public function destroy(Category $category)
    {
        if ($category->image_path && Storage::disk('public')->exists($category->image_path)) {
            Storage::disk('public')->delete($category->image_path);
        }
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Kategori silindi.');
    }
}
