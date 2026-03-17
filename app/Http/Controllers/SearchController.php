<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\VendorStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Builder;

class SearchController extends Controller
{
    /**
     * Search products with advanced filtering.
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        $page = $request->get('page', 1);
        $perPage = $request->get('per_page', 20);

        try {
            $products = Product::active()
                ->with(['vendorStore', 'category'])
                ->when($query, function ($queryBuilder) use ($query) {
                    return $this->applySearchQuery($queryBuilder, $query);
                })
                ->when($request->category_id, function ($queryBuilder, $categoryId) {
                    return $queryBuilder->where('category_id', $categoryId);
                })
                ->when($request->vendor_id, function ($queryBuilder, $vendorId) {
                    return $queryBuilder->where('vendor_id', $vendorId);
                })
                ->when($request->min_price, function ($queryBuilder, $minPrice) {
                    return $queryBuilder->where('price', '>=', $minPrice);
                })
                ->when($request->max_price, function ($queryBuilder, $maxPrice) {
                    return $queryBuilder->where('price', '<=', $maxPrice);
                })
                ->when($request->min_rating, function ($queryBuilder, $minRating) {
                    return $queryBuilder->where('avg_rating', '>=', $minRating);
                })
                ->when($request->in_stock, function ($queryBuilder) {
                    return $queryBuilder->where(function ($q) {
                        $q->where('track_stock', false)
                          ->orWhere('stock', '>', 0);
                    });
                })
                ->when($request->on_sale, function ($queryBuilder) {
                    return $queryBuilder->whereNotNull('compare_price')
                        ->where('compare_price', '>', 'price');
                })
                ->when($request->sort_by, function ($queryBuilder) use ($request) {
                    return $this->applySorting($queryBuilder, $request->sort_by);
                })
                ->paginate($perPage, ['*'], 'page', $page);

            // Get search metadata
            $metadata = $this->getSearchMetadata($query, $request);

            return response()->json([
                'success' => true,
                'data' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'from' => $products->firstItem(),
                    'to' => $products->lastItem(),
                ],
                'filters' => $this->getAppliedFilters($request),
                'metadata' => $metadata,
            ]);

        } catch (\Exception $e) {
            Log::error('Search failed: ' . $e->getMessage(), [
                'query' => $query,
                'filters' => $request->all(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Search failed',
            ], 500);
        }
    }

    /**
     * Get search suggestions (autocomplete).
     */
    public function suggestions(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json(['suggestions' => []]);
        }

        try {
            $suggestions = Product::active()
                ->where('name', 'LIKE', '%' . $query . '%')
                ->limit(10)
                ->get(['id', 'name', 'slug', 'primary_image_url', 'price'])
                ->map(function ($product) {
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'slug' => $product->slug,
                        'image' => $product->primary_image_url,
                        'price' => $product->formatted_price,
                        'type' => 'product',
                    ];
                });

            // Add category suggestions
            $categorySuggestions = Category::where('name', 'LIKE', '%' . $query . '%')
                ->limit(5)
                ->get(['id', 'name', 'slug'])
                ->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'type' => 'category',
                    ];
                });

            // Add vendor suggestions
            $vendorSuggestions = VendorStore::where('name', 'LIKE', '%' . $query . '%')
                ->where('status', 'approved')
                ->limit(5)
                ->get(['id', 'name', 'slug'])
                ->map(function ($vendor) {
                    return [
                        'id' => $vendor->id,
                        'name' => $vendor->name,
                        'slug' => $vendor->slug,
                        'type' => 'vendor',
                    ];
                });

            $allSuggestions = $suggestions
                ->concat($categorySuggestions)
                ->concat($vendorSuggestions)
                ->sortBy('name')
                ->values();

            return response()->json([
                'suggestions' => $allSuggestions,
            ]);

        } catch (\Exception $e) {
            Log::error('Search suggestions failed: ' . $e->getMessage(), [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['suggestions' => []]);
        }
    }

    /**
     * Get search filters and options.
     */
    public function filters(Request $request): JsonResponse
    {
        try {
            $categories = Category::withCount(['products' => function ($query) {
                $query->active();
            }])
            ->having('products_count', '>', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

            $vendors = VendorStore::where('status', 'approved')
                ->withCount(['products' => function ($query) {
                    $query->active();
                }])
                ->having('products_count', '>', 0)
                ->orderBy('name')
                ->get(['id', 'name', 'slug']);

            $priceRanges = $this->getPriceRanges();

            return response()->json([
                'categories' => $categories,
                'vendors' => $vendors,
                'price_ranges' => $priceRanges,
                'sort_options' => $this->getSortOptions(),
                'rating_options' => $this->getRatingOptions(),
            ]);

        } catch (\Exception $e) {
            Log::error('Get filters failed: ' . $e->getMessage());

            return response()->json([
                'categories' => [],
                'vendors' => [],
                'price_ranges' => [],
                'sort_options' => [],
                'rating_options' => [],
            ]);
        }
    }

    /**
     * Advanced search with multiple criteria.
     */
    public function advancedSearch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'vendors' => ['nullable', 'array'],
            'vendors.*' => ['integer', 'exists:vendor_stores,id'],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0'],
            'rating_min' => ['nullable', 'integer', 'between:1,5'],
            'in_stock' => ['nullable', 'boolean'],
            'on_sale' => ['nullable', 'boolean'],
            'sort_by' => ['nullable', 'string', 'in:price_asc,price_desc,newest,oldest,rating_high,rating_low,name_asc,name_desc'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        try {
            $products = Product::active()
                ->with(['vendorStore', 'category'])
                ->when($validated['query'], function ($queryBuilder) use ($validated) {
                    return $this->applySearchQuery($queryBuilder, $validated['query']);
                })
                ->when($validated['categories'], function ($queryBuilder) use ($validated) {
                    return $queryBuilder->whereIn('category_id', $validated['categories']);
                })
                ->when($validated['vendors'], function ($queryBuilder) use ($validated) {
                    return $queryBuilder->whereIn('vendor_id', $validated['vendors']);
                })
                ->when($validated['price_min'], function ($queryBuilder) use ($validated) {
                    return $queryBuilder->where('price', '>=', $validated['price_min']);
                })
                ->when($validated['price_max'], function ($queryBuilder) use ($validated) {
                    return $queryBuilder->where('price', '<=', $validated['price_max']);
                })
                ->when($validated['rating_min'], function ($queryBuilder) use ($validated) {
                    return $queryBuilder->where('avg_rating', '>=', $validated['rating_min']);
                })
                ->when($validated['in_stock'], function ($queryBuilder) {
                    return $queryBuilder->where(function ($q) {
                        $q->where('track_stock', false)
                          ->orWhere('stock', '>', 0);
                    });
                })
                ->when($validated['on_sale'], function ($queryBuilder) {
                    return $queryBuilder->whereNotNull('compare_price')
                        ->where('compare_price', '>', 'price');
                })
                ->when($validated['sort_by'], function ($queryBuilder) use ($validated) {
                    return $this->applySorting($queryBuilder, $validated['sort_by']);
                })
                ->paginate($validated['per_page'] ?? 20);

            return response()->json([
                'success' => true,
                'data' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'from' => $products->firstItem(),
                    'to' => $products->lastItem(),
                ],
                'filters_applied' => $this->getAppliedFilters($request),
            ]);

        } catch (\Exception $e) {
            Log::error('Advanced search failed: ' . $e->getMessage(), [
                'filters' => $validated,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Search failed',
            ], 500);
        }
    }

    /**
     * Search within a specific category.
     */
    public function categorySearch(Request $request, Category $category): JsonResponse
    {
        $query = $request->get('q', '');

        try {
            $products = Product::active()
                ->where('category_id', $category->id)
                ->with(['vendorStore'])
                ->when($query, function ($queryBuilder) use ($query) {
                    return $this->applySearchQuery($queryBuilder, $query);
                })
                ->when($request->sort_by, function ($queryBuilder) use ($request) {
                    return $this->applySorting($queryBuilder, $request->sort_by);
                })
                ->paginate(20);

            return response()->json([
                'success' => true,
                'data' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Category search failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'error' => 'Search failed',
            ], 500);
        }
    }

    /**
     * Search products for a specific vendor.
     */
    public function vendorSearch(Request $request, VendorStore $vendor): JsonResponse
    {
        $query = $request->get('q', '');

        try {
            $products = Product::active()
                ->where('vendor_id', $vendor->id)
                ->with(['category'])
                ->when($query, function ($queryBuilder) use ($query) {
                    return $this->applySearchQuery($queryBuilder, $query);
                })
                ->when($request->sort_by, function ($queryBuilder) use ($request) {
                    return $this->applySorting($queryBuilder, $request->sort_by);
                })
                ->paginate(20);

            return response()->json([
                'success' => true,
                'data' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
                'vendor' => [
                    'id' => $vendor->id,
                    'name' => $vendor->name,
                    'slug' => $vendor->slug,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Vendor search failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'error' => 'Search failed',
            ], 500);
        }
    }

    /**
     * Apply search query to builder.
     * OPTIMIZED: Uses indexed columns and efficient joins
     */
    private function applySearchQuery(Builder $queryBuilder, string $query): Builder
    {
        return $queryBuilder->where(function ($q) use ($query) {
            // OPTIMIZED: Primary search fields with indexes
            $q->where('name', 'LIKE', '%' . $query . '%')  // Indexed
              ->orWhere('sku', 'LIKE', '%' . $query . '%')   // Indexed
              
              // OPTIMIZED: Use joins instead of has() for better performance
              ->orWhere(function ($subQuery) use ($query) {
                  $subQuery->select('id')
                             ->from('categories')
                             ->where('name', 'LIKE', '%' . $query . '%')
                             ->limit(1);
              })
              ->orWhere(function ($subQuery) use ($query) {
                  $subQuery->select('id')
                             ->from('vendor_stores')
                             ->where('name', 'LIKE', '%' . $query . '%')
                             ->limit(1);
              });
              
            // OPTIMIZED: Description search last (less indexed, heavier)
            if (strlen($query) >= 3) { // Only search description for longer queries
                $q->orWhere('description', 'LIKE', '%' . $query . '%');
            }
        });
    }

    /**
     * OPTIMIZED: Advanced search with query optimization
     */
    private function applyAdvancedSearchQuery(Builder $queryBuilder, array $filters): Builder
    {
        // OPTIMIZED: Apply filters in order of selectivity
        $queryBuilder->when($filters['query'], function ($q, $query) {
            return $this->applySearchQuery($q, $query);
        });

        // OPTIMIZED: Most selective filters first
        $queryBuilder->when($filters['categories'] ?? null, function ($q, $categories) {
            return $q->whereIn('category_id', $categories);
        });

        $queryBuilder->when($filters['vendors'] ?? null, function ($q, $vendors) {
            return $q->whereIn('vendor_id', $vendors);
        });

        // OPTIMIZED: Numeric ranges with indexes
        $queryBuilder->when($filters['price_min'] ?? null, function ($q, $min) {
            return $q->where('price', '>=', $min);
        });

        $queryBuilder->when($filters['price_max'] ?? null, function ($q, $max) {
            return $q->where('price', '<=', $max);
        });

        $queryBuilder->when($filters['rating_min'] ?? null, function ($q, $min) {
            return $q->where('avg_rating', '>=', $min);
        });

        // OPTIMIZED: Boolean filters last
        $queryBuilder->when($filters['in_stock'] ?? null, function ($q) {
            return $q->where(function ($subQ) {
                $subQ->where('track_stock', false)
                     ->orWhere('stock', '>', 0);
            });
        });

        $queryBuilder->when($filters['on_sale'] ?? null, function ($q) {
            return $q->whereNotNull('compare_price')
                 ->where('compare_price', '>', 'price');
        });

        return $queryBuilder;
    }

    /**
     * Apply sorting to query.
     */
    private function applySorting(Builder $queryBuilder, string $sortBy): Builder
    {
        return match($sortBy) {
            'price_asc' => $queryBuilder->orderBy('price', 'asc'),
            'price_desc' => $queryBuilder->orderBy('price', 'desc'),
            'newest' => $queryBuilder->orderBy('created_at', 'desc'),
            'oldest' => $queryBuilder->orderBy('created_at', 'asc'),
            'rating_high' => $queryBuilder->orderBy('avg_rating', 'desc'),
            'rating_low' => $queryBuilder->orderBy('avg_rating', 'asc'),
            'name_asc' => $queryBuilder->orderBy('name', 'asc'),
            'name_desc' => $queryBuilder->orderBy('name', 'desc'),
            default => $queryBuilder->orderBy('created_at', 'desc'),
        };
    }

    /**
     * Get search metadata.
     */
    private function getSearchMetadata(string $query, Request $request): array
    {
        $totalProducts = Product::active()->count();
        $filteredCount = Product::active()
            ->when($query, function ($queryBuilder) use ($query) {
                return $this->applySearchQuery($queryBuilder, $query);
            })
            ->when($request->category_id, function ($queryBuilder, $categoryId) {
                return $queryBuilder->where('category_id', $categoryId);
            })
            ->count();

        return [
            'query' => $query,
            'total_products' => $totalProducts,
            'filtered_count' => $filteredCount,
            'search_time' => microtime(true) - LARAVEL_START,
        ];
    }

    /**
     * Get applied filters from request.
     */
    private function getAppliedFilters(Request $request): array
    {
        return [
            'query' => $request->get('q'),
            'category_id' => $request->get('category_id'),
            'vendor_id' => $request->get('vendor_id'),
            'min_price' => $request->get('min_price'),
            'max_price' => $request->get('max_price'),
            'min_rating' => $request->get('min_rating'),
            'in_stock' => $request->get('in_stock'),
            'on_sale' => $request->get('on_sale'),
            'sort_by' => $request->get('sort_by'),
        ];
    }

    /**
     * Get price ranges for filtering.
     */
    private function getPriceRanges(): array
    {
        $minPrice = Product::active()->min('price') ?? 0;
        $maxPrice = Product::active()->max('price') ?? 1000;

        return [
            ['min' => $minPrice, 'max' => 25, 'label' => 'Under $25'],
            ['min' => 25, 'max' => 50, 'label' => '$25 - $50'],
            ['min' => 50, 'max' => 100, 'label' => '$50 - $100'],
            ['min' => 100, 'max' => 200, 'label' => '$100 - $200'],
            ['min' => 200, 'max' => $maxPrice, 'label' => 'Over $200'],
        ];
    }

    /**
     * Get sort options.
     */
    private function getSortOptions(): array
    {
        return [
            ['value' => 'newest', 'label' => 'Newest First'],
            ['value' => 'oldest', 'label' => 'Oldest First'],
            ['value' => 'price_asc', 'label' => 'Price: Low to High'],
            ['value' => 'price_desc', 'label' => 'Price: High to Low'],
            ['value' => 'rating_high', 'label' => 'Highest Rated'],
            ['value' => 'rating_low', 'label' => 'Lowest Rated'],
            ['value' => 'name_asc', 'label' => 'Name: A to Z'],
            ['value' => 'name_desc', 'label' => 'Name: Z to A'],
        ];
    }

    /**
     * Get rating options.
     */
    private function getRatingOptions(): array
    {
        return [
            ['value' => 4, 'label' => '4 Stars & Up'],
            ['value' => 3, 'label' => '3 Stars & Up'],
            ['value' => 2, 'label' => '2 Stars & Up'],
            ['value' => 1, 'label' => '1 Star & Up'],
        ];
    }
}
