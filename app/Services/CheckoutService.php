<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\VendorOrder;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CheckoutService
{
    /**
     * Process checkout with order splitting logic.
     *
     * @param Cart $cart
     * @param array $shippingAddress
     * @return array
     * @throws \Exception
     */
    public function processCheckout(Cart $cart, array $shippingAddress): array
    {
        try {
            DB::beginTransaction();

            // Step 1: Validate stock for all items
            $this->validateStock($cart);

            // Step 2: Calculate total
            $total = $cart->total;

            // Step 3: Create main order
            $order = $this->createMainOrder($cart, $total, $shippingAddress);

            // Step 4: Group cart items by vendor and create vendor orders
            $vendorOrders = $this->createVendorOrders($cart, $order);

            // Step 5: Create order items for each vendor order
            $this->createOrderItems($cart, $order, $vendorOrders);

            // Step 6: Update product stock
            $this->updateProductStock($cart);

            // Step 7: Clear cart
            $cart->clear();

            DB::commit();

            // Step 8: Fire events (if needed)
            // Event::dispatch(new OrderCreated($order));

            return [
                'success' => true,
                'order' => $order->load(['vendorOrders.orderItems.product', 'user']),
                'vendor_orders' => $vendorOrders,
                'message' => 'Order placed successfully!'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Checkout failed: ' . $e->getMessage(), [
                'cart_id' => $cart->id,
                'user_id' => $cart->user_id,
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Validate stock for all cart items.
     *
     * @param Cart $cart
     * @throws \Exception
     */
    private function validateStock(Cart $cart): void
    {
        $outOfStockItems = $cart->getOutOfStockItems();

        if ($outOfStockItems->isNotEmpty()) {
            $errorDetails = $outOfStockItems->map(function ($item) {
                return [
                    'product' => $item->product->name,
                    'requested' => $item->quantity,
                    'available' => $item->product->stock
                ];
            })->implode(', ');

            throw new \Exception("Out of stock items: {$errorDetails}");
        }
    }

    /**
     * Create the main order.
     *
     * @param Cart $cart
     * @param float $total
     * @param array $shippingAddress
     * @return Order
     */
    private function createMainOrder(Cart $cart, float $total, array $shippingAddress): Order
    {
        return Order::create([
            'user_id' => $cart->user_id,
            'total' => $total,
            'status' => 'pending',
            'payment_status' => 'pending',
            'shipping_address' => $shippingAddress,
        ]);
    }

    /**
     * Create vendor orders for each vendor.
     *
     * @param Cart $cart
     * @param Order $order
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function createVendorOrders(Cart $cart, Order $order): \Illuminate\Database\Eloquent\Collection
    {
        $itemsByVendor = $cart->getItemsByVendor();
        $vendorOrders = collect();

        foreach ($itemsByVendor as $vendorId => $items) {
            $subtotal = $items->sum(function ($item) {
                return $item->quantity * $item->price_snapshot;
            });

            $vendorOrder = VendorOrder::create([
                'order_id' => $order->id,
                'vendor_id' => $vendorId,
                'subtotal' => $subtotal,
                'status' => 'pending',
            ]);

            $vendorOrders->put($vendorId, $vendorOrder);
        }

        return $vendorOrders;
    }

    /**
     * Create order items for each vendor order.
     *
     * @param Cart $cart
     * @param Order $order
     * @param \Illuminate\Database\Eloquent\Collection $vendorOrders
     */
    private function createOrderItems(Cart $cart, Order $order, \Illuminate\Database\Eloquent\Collection $vendorOrders): void
    {
        foreach ($cart->items as $cartItem) {
            $vendorId = $cartItem->product->vendor_id;
            $vendorOrder = $vendorOrders->get($vendorId);

            OrderItem::create([
                'order_id' => $order->id,
                'vendor_order_id' => $vendorOrder->id,
                'product_id' => $cartItem->product_id,
                'vendor_id' => $vendorId,
                'quantity' => $cartItem->quantity,
                'unit_price' => $cartItem->price_snapshot,
            ]);
        }
    }

    /**
     * Update product stock after successful order.
     *
     * @param Cart $cart
     */
    private function updateProductStock(Cart $cart): void
    {
        foreach ($cart->items as $cartItem) {
            $product = $cartItem->product;
            
            if ($product->track_stock) {
                $product->decreaseStock($cartItem->quantity);
            }
        }
    }

    /**
     * Cancel checkout and rollback any changes.
     *
     * @param Order $order
     * @param string $reason
     * @return bool
     */
    public function cancelCheckout(Order $order, string $reason = 'User cancelled'): bool
    {
        try {
            DB::beginTransaction();

            // Restore product stock
            foreach ($order->orderItems as $orderItem) {
                $product = $orderItem->product;
                
                if ($product->track_stock) {
                    $product->increaseStock($orderItem->quantity);
                }
            }

            // Delete order items
            $order->orderItems()->delete();

            // Delete vendor orders
            $order->vendorOrders()->delete();

            // Delete main order
            $order->delete();

            DB::commit();

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to cancel checkout: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get checkout summary for cart.
     *
     * @param Cart $cart
     * @return array
     */
    public function getCheckoutSummary(Cart $cart): array
    {
        $itemsByVendor = $cart->getItemsByVendor();
        
        return [
            'cart_total' => $cart->total,
            'total_items' => $cart->total_items,
            'unique_products' => $cart->unique_products_count,
            'vendors_count' => $itemsByVendor->count(),
            'items_by_vendor' => $itemsByVendor->map(function ($items, $vendorId) {
                $vendorStore = $items->first()->product->vendorStore;
                return [
                    'vendor_id' => $vendorId,
                    'vendor_name' => $vendorStore->name,
                    'vendor_slug' => $vendorStore->slug,
                    'vendor_logo' => $vendorStore->logo_url,
                    'subtotal' => $items->sum(function ($item) {
                        return $item->quantity * $item->price_snapshot;
                    }),
                    'items_count' => $items->count(),
                    'items' => $items->map(function ($item) {
                        return [
                            'cart_item_id' => $item->id,
                            'product_id' => $item->product_id,
                            'product_name' => $item->product->name,
                            'product_slug' => $item->product->slug,
                            'product_image' => $item->product->primary_image_url,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->price_snapshot,
                            'formatted_unit_price' => $item->formatted_price,
                            'total' => $item->total,
                            'formatted_total' => $item->formatted_total,
                            'is_on_sale' => $item->is_on_sale(),
                            'discount_percentage' => $item->discount_percentage,
                        ];
                    }),
                ];
            }),
        ];
    }

    /**
     * Validate shipping address.
     *
     * @param array $address
     * @return array
     */
    public function validateShippingAddress(array $address): array
    {
        $rules = [
            'address_line_1' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'postal_code' => 'required|string|max:20',
            'country' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
        ];

        $messages = [
            'address_line_1.required' => 'Address line 1 is required',
            'city.required' => 'City is required',
            'state.required' => 'State is required',
            'postal_code.required' => 'Postal code is required',
            'country.required' => 'Country is required',
        ];

        $validator = validator($address, $rules, $messages);

        if ($validator->fails()) {
            return [
                'valid' => false,
                'errors' => $validator->errors()->toArray()
            ];
        }

        return ['valid' => true];
    }

    /**
     * Calculate shipping costs (placeholder for integration).
     *
     * @param Cart $cart
     * @param array $shippingAddress
     * @return float
     */
    public function calculateShippingCost(Cart $cart, array $shippingAddress): float
    {
        // Placeholder for shipping cost calculation
        // In production, this would integrate with shipping APIs
        $baseCost = 10.00;
        $itemCount = $cart->total_items;
        
        return $baseCost + ($itemCount > 5 ? ($itemCount - 5) * 2 : 0);
    }

    /**
     * Calculate tax (placeholder for integration).
     *
     * @param float $subtotal
     * @param array $shippingAddress
     * @return float
     */
    public function calculateTax(float $subtotal, array $shippingAddress): float
    {
        // Placeholder for tax calculation
        // In production, this would integrate with tax APIs based on location
        return $subtotal * 0.08; // 8% tax rate
    }

    /**
     * Calculate total with shipping and tax.
     *
     * @param Cart $cart
     * @param array $shippingAddress
     * @return array
     */
    public function calculateOrderTotal(Cart $cart, array $shippingAddress): array
    {
        $subtotal = $cart->total;
        $shippingCost = $this->calculateShippingCost($cart, $shippingAddress);
        $tax = $this->calculateTax($subtotal, $shippingAddress);
        $total = $subtotal + $shippingCost + $tax;

        return [
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'tax' => $tax,
            'total' => $total,
            'formatted_subtotal' => '$' . number_format($subtotal, 2),
            'formatted_shipping_cost' => '$' . number_format($shippingCost, 2),
            'formatted_tax' => '$' . number_format($tax, 2),
            'formatted_total' => '$' . number_format($total, 2),
        ];
    }
}
