<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Display a listing of the vendor's products.
     */
    public function index(Request $request)
    {
        // Policy check - vendor can view their own products
        $this->authorize('viewAny', Product::class);

        // CRITICAL: Always scope through vendor store to prevent IDOR
        $query = auth()->user()->vendorStore->products();

        // Apply filters
        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->category) {
            $query->where('category_id', $request->category);
        }

        if ($request->search) {
            $query->search($request->search);
        }

        $products = $query->with('category', 'images')
            ->latest()
            ->paginate(10);

        $categories = Category::all();

        return inertia('Vendor/Products/Index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => $request->only(['status', 'category', 'search']),
            'stats' => [
                'total_products' => auth()->user()->vendorStore->products()->count(),
                'active_products' => auth()->user()->vendorStore->products()->active()->count(),
                'inactive_products' => auth()->user()->vendorStore->products()->inactive()->count(),
                'out_of_stock' => auth()->user()->vendorStore->products()->outOfStock()->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new product.
     */
    public function create()
    {
        $this->authorize('create', Product::class);

        $categories = Category::all();

        return inertia('Vendor/Products/Create', [
            'categories' => $categories,
        ]);
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Product::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['required', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'compare_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'track_stock' => ['boolean'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        // Create product for vendor's store
        $product = auth()->user()->vendorStore->products()->create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'category_id' => $validated['category_id'],
            'price' => $validated['price'],
            'compare_price' => $validated['compare_price'],
            'stock' => $validated['stock'],
            'track_stock' => $validated['track_stock'] ?? true,
            'status' => 'active',
            'meta_title' => $validated['meta_title'],
            'meta_description' => $validated['meta_description'],
        ]);

        // Handle image uploads
        $this->handleImageUploads($product, $request->file('images', []));

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product created successfully!');
    }

    /**
     * Display the specified product.
     */
    public function show(Product $product)
    {
        // CRITICAL: Policy check ensures vendor can only view their own products
        $this->authorize('view', $product);

        $product->load(['category', 'images' => function ($query) {
            $query->orderBy('sort_order');
        }]);

        return inertia('Vendor/Products/Show', [
            'product' => $product,
        ]);
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product)
    {
        $this->authorize('update', $product);

        $product->load(['category', 'images' => function ($query) {
            $query->orderBy('sort_order');
        }]);

        $categories = Category::all();

        return inertia('Vendor/Products/Edit', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    /**
     * Update the specified product in storage.
     */
    public function update(Request $request, Product $product)
    {
        $this->authorize('update', $product);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['required', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'compare_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'track_stock' => ['boolean'],
            'status' => ['required', Rule::in(['active', 'active'])],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        $product->update($validated);

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product updated successfully!');
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Product $product)
    {
        $this->authorize('delete', $product);

        // Delete product images
        $product->images()->each(function ($image) {
            if ($image->path) {
                Storage::disk('public')->delete($image->path);
            }
            $image->delete();
        });

        $product->delete();

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product deleted successfully!');
    }

    /**
     * Duplicate a product.
     */
    public function duplicate(Product $product)
    {
        $this->authorize('duplicate', $product);

        $newProduct = $product->replicate([
            'slug',
            'created_at',
            'updated_at',
            'avg_rating',
            'reviews_count',
        ]);

        $newProduct->name = $product->name . ' (Copy)';
        $newProduct->slug = Str::slug($newProduct->name);
        $newProduct->status = 'inactive'; // Duplicated products start as inactive
        $newProduct->save();

        // Duplicate images
        $product->images()->each(function ($image) use ($newProduct) {
            $newImage = $image->replicate([
                'created_at',
                'updated_at',
            ]);
            $newImage->product_id = $newProduct->id;
            $newImage->is_primary = false; // Reset primary flag
            $newImage->save();
        });

        return redirect()->route('vendor.products.edit', $newProduct)
            ->with('success', 'Product duplicated successfully!');
    }

    /**
     * Toggle product status (active/inactive).
     */
    public function toggleStatus(Product $product)
    {
        $this->authorize('update', $product);

        $newStatus = $product->isActive() ? 'inactive' : 'active';
        $product->update(['status' => $newStatus]);

        return redirect()->back()
            ->with('success', "Product {$newStatus} successfully!");
    }

    /**
     * Handle image uploads for products.
     */
    private function handleImageUploads(Product $product, array $images): void
    {
        foreach ($images as $index => $image) {
            $path = $image->store('products/' . $product->id, 'public');
            
            $isPrimary = $index === 0; // First image is primary by default
            
            ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'is_primary' => $isPrimary,
                'sort_order' => $index,
                'alt_text' => $product->name . ' Image ' . ($index + 1),
                'width' => getimagesize(storage_path('app/public/' . $path))[0] ?? null,
                'height' => getimagesize(storage_path('app/public/' . $path))[1] ?? null,
                'size' => filesize(storage_path('app/public/' . $path)) ?? null,
            ]);
        }
    }
}
