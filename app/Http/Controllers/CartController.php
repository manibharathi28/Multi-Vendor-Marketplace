<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;

class CartController extends Controller
{
    /**
     * Display the user's cart.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        
        // Only buyers can access cart
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $cart = $user->getOrCreateCart();
        
        // Load cart items with product relationships
        $cart->load(['items.product.vendorStore', 'items.product.category']);

        return inertia('Cart/Index', [
            'cart' => $cart,
            'items' => $cart->items,
            'total' => $cart->total,
            'totalItems' => $cart->total_items,
            'uniqueProductsCount' => $cart->unique_products_count,
            'itemsByVendor' => $cart->getItemsByVendor(),
        ]);
    }

    /**
     * Add item to cart.
     */
    public function addItem(Request $request)
    {
        $user = auth()->user();
        
        // Only buyers can add to cart
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $product = Product::findOrFail($validated['product_id']);

        // Check if product is active and in stock
        if (!$product->isActive()) {
            return response()->json(['error' => 'Product is not available'], 400);
        }

        if ($product->track_stock && $product->stock < $validated['quantity']) {
            return response()->json(['error' => 'Not enough stock available'], 400);
        }

        $cart = $user->getOrCreateCart();
        $cartItem = $cart->addItem($product, $validated['quantity']);

        return response()->json([
            'success' => true,
            'message' => 'Item added to cart',
            'cartItem' => $cartItem->load('product'),
            'cartTotal' => $cart->fresh()->total,
            'cartItemsCount' => $cart->fresh()->total_items,
        ]);
    }

    /**
     * Update cart item quantity.
     */
    public function updateItem(Request $request, CartItem $cartItem)
    {
        $user = auth()->user();
        
        // Only buyers can update cart
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Ensure cart item belongs to user's cart
        if ($cartItem->cart->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        // Check stock if increasing quantity
        if ($validated['quantity'] > $cartItem->quantity) {
            $product = $cartItem->product;
            if ($product->track_stock && $product->stock < $validated['quantity']) {
                return response()->json(['error' => 'Not enough stock available'], 400);
            }
        }

        $updatedCartItem = $cartItem->updateQuantity($validated['quantity']);

        if (!$updatedCartItem) {
            return response()->json(['error' => 'Failed to update cart item'], 400);
        }

        $cart = $cartItem->cart->fresh();

        return response()->json([
            'success' => true,
            'message' => $updatedCartItem ? 'Cart updated' : 'Item removed from cart',
            'cartItem' => $updatedCartItem,
            'cartTotal' => $cart->total,
            'cartItemsCount' => $cart->total_items,
        ]);
    }

    /**
     * Remove item from cart.
     */
    public function removeItem(CartItem $cartItem)
    {
        $user = auth()->user();
        
        // Only buyers can remove from cart
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Ensure cart item belongs to user's cart
        if ($cartItem->cart->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $cartItem->delete();
        $cart = $cartItem->cart->fresh();

        return response()->json([
            'success' => true,
            'message' => 'Item removed from cart',
            'cartTotal' => $cart->total,
            'cartItemsCount' => $cart->total_items,
        ]);
    }

    /**
     * Clear all items from cart.
     */
    public function clear()
    {
        $user = auth()->user();
        
        // Only buyers can clear cart
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $cart = $user->getOrCreateCart();
        $cart->clear();

        return response()->json([
            'success' => true,
            'message' => 'Cart cleared',
            'cartTotal' => 0,
            'cartItemsCount' => 0,
        ]);
    }

    /**
     * Get cart summary for header display.
     */
    public function summary()
    {
        $user = auth()->user();
        
        // Only buyers can view cart
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $cart = $user->cart;

        if (!$cart) {
            return response()->json([
                'totalItems' => 0,
                'total' => 0,
                'isEmpty' => true,
            ]);
        }

        return response()->json([
            'totalItems' => $cart->total_items,
            'total' => $cart->total,
            'isEmpty' => $cart->isEmpty(),
        ]);
    }

    /**
     * Validate cart for checkout.
     */
    public function validateForCheckout()
    {
        $user = auth()->user();
        
        // Only buyers can checkout
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $cart = $user->cart;

        if (!$cart || $cart->isEmpty()) {
            return response()->json([
                'valid' => false,
                'error' => 'Cart is empty',
                'outOfStockItems' => [],
            ]);
        }

        // Check for out of stock items
        $outOfStockItems = $cart->getOutOfStockItems();

        if ($outOfStockItems->isNotEmpty()) {
            return response()->json([
                'valid' => false,
                'error' => 'Some items are out of stock',
                'outOfStockItems' => $outOfStockItems->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_name' => $item->product->name,
                        'requested_quantity' => $item->quantity,
                        'available_stock' => $item->product->stock,
                    ];
                }),
            ]);
        }

        // Group items by vendor for checkout
        $itemsByVendor = $cart->getItemsByVendor();

        return response()->json([
            'valid' => true,
            'message' => 'Cart is ready for checkout',
            'total' => $cart->total,
            'totalItems' => $cart->total_items,
            'itemsByVendor' => $itemsByVendor->map(function ($items, $vendorId) {
                $vendorStore = $items->first()->product->vendorStore;
                return [
                    'vendor_id' => $vendorId,
                    'vendor_name' => $vendorStore->name,
                    'vendor_slug' => $vendorStore->slug,
                    'subtotal' => $items->sum(function ($item) {
                        return $item->quantity * $item->price_snapshot;
                    }),
                    'items' => $items->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'product_id' => $item->product_id,
                            'product_name' => $item->product->name,
                            'product_slug' => $item->product->slug,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->price_snapshot,
                            'total' => $item->total,
                        ];
                    }),
                ];
            }),
        ]);
    }

    /**
     * Get cart items grouped by vendor.
     */
    public function getItemsByVendor()
    {
        $user = auth()->user();
        
        // Only buyers can view cart
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $cart = $user->cart;

        if (!$cart) {
            return response()->json([]);
        }

        $itemsByVendor = $cart->getItemsByVendor();

        return response()->json([
            'itemsByVendor' => $itemsByVendor->map(function ($items, $vendorId) {
                $vendorStore = $items->first()->product->vendorStore;
                return [
                    'vendor_id' => $vendorId,
                    'vendor_name' => $vendorStore->name,
                    'vendor_slug' => $vendorStore->slug,
                    'subtotal' => $items->sum(function ($item) {
                        return $item->quantity * $item->price_snapshot;
                    }),
                    'items_count' => $items->count(),
                    'items' => $items->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'product_id' => $item->product_id,
                            'product_name' => $item->product->name,
                            'product_slug' => $item->product->slug,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->price_snapshot,
                            'total' => $item->total,
                            'formatted_total' => $item->formatted_total,
                        ];
                    }),
                ];
            }),
        ]);
    }
}
