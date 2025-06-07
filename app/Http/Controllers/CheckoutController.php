<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function getOrders(): JsonResponse
    {
        try {
            // Fetch orders with related items
            $orders = Order::with('items.product')->get()->map(function ($order) {
                return [
                    'id' => $order->id,
                    'user_id' => $order->user_id,
                    'customerName' => $order->customer_name,
                    'customer_email' => $order->customer_email,
                    'customer_phone' => $order->customer_phone,
                    'customer_address' => $order->customer_address,
                    'customer_address2' => $order->customer_address2,
                    'customer_city' => $order->customer_city,
                    'customer_state' => $order->customer_state,
                    'customer_postal_code' => $order->customer_postal_code,
                    'customer_country' => $order->customer_country,
                    'customer_company' => $order->customer_company,
                    'shipping_method' => $order->shipping_method,
                    'total_amount' => $order->total_amount,
                    'payment_method' => $order->payment_method,
                    'payment_transaction_id' => $order->payment_transaction_id,
                    'paymentStatus' => ucfirst($order->payment_status ?? 'pending'),
                    'status' => ucfirst($order->status),
                    'customerImage' => $order->user && $order->user->profile_image 
                        ? url($order->user->profile_image) 
                        : 'https://picsum.photos/200?random=' . $order->id,
                    'products' => $order->items->map(function ($item) {
                        return [
                            'productId' => $item->product_id,
                            'name' => $item->product ? $item->product->name : 'Unknown Product',
                            'quantity' => $item->quantity,
                            'price' => $item->price,
                            'size' => $item->size,
                        ];
                    })->toArray(),
                    'orderDate' => $order->created_at->format('F d Y'),
                ];
            });

            \Log::info('Orders fetched successfully', ['count' => $orders->count()]);

            return response()->json($orders, 200);
        } catch (\Exception $e) {
            \Log::error('Failed to fetch orders', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch orders: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getOrder($id): JsonResponse
    {
        try {
            $order = Order::with('items.product')->find($id);
            if (!$order) {
                \Log::warning('Order not found', ['order_id' => $id]);
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                ], 404);
            }

            $formattedOrder = [
                'id' => $order->id,
                'customerName' => $order->customer_name,
                'customerEmail' => $order->customer_email,
                'customerPhone' => $order->customer_phone,
                'customerAddress' => $order->customer_address,
                'customerAddress2' => $order->customer_address2,
                'customerCity' => $order->customer_city,
                'customerState' => $order->customer_state,
                'customerPostalCode' => $order->customer_postal_code,
                'customerCountry' => $order->customer_country,
                'customerCompany' => $order->customer_company,
                'shippingMethod' => $order->shipping_method,
                'products' => $order->items->map(function ($item) {
                    return [
                        'productId' => $item->product_id,
                        'name' => $item->product ? $item->product->name : 'Unknown Product',
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'size' => $item->size,
                    ];
                })->toArray(),
                'total' => $order->total_amount,
                'paymentMethod' => $order->payment_method,
                'paymentTransactionId' => $order->payment_transaction_id,
                'paymentStatus' => ucfirst($order->payment_status ?? 'pending'),
                'orderStatus' => ucfirst($order->status),
                'orderDate' => $order->created_at->format('F d Y'),
                'customerImage' => $order->user && $order->user->profile_image 
                    ? url($order->user->profile_image) 
                    : 'https://picsum.photos/200?random=' . $order->id,
            ];

            \Log::info('Order fetched successfully', ['order_id' => $id]);

            return response()->json([
                'success' => true,
                'order' => $formattedOrder,
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to fetch order', ['order_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch order: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updateOrderStatus(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:pending,processing,shipped,delivered,cancelled',
            'payment_status' => 'nullable|string|in:pending,completed,failed,refunded',
        ]);

        if ($validator->fails()) {
            \Log::error('Order status update validation failed', ['order_id' => $id, 'errors' => $validator->errors()]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $order = Order::find($id);
            if (!$order) {
                \Log::warning('Order not found for status update', ['order_id' => $id]);
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                ], 404);
            }

            $order->update([
                'status' => $request->status,
                'payment_status' => $request->payment_status ?? $order->payment_status,
            ]);

            \Log::info('Order status updated successfully', ['order_id' => $id, 'status' => $request->status]);

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully',
                'order' => $order->load('items'),
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to update order status', ['order_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function cancelOrder($id): JsonResponse
    {
        try {
            $order = Order::find($id);
            if (!$order) {
                \Log::warning('Order not found for cancellation', ['order_id' => $id]);
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                ], 404);
            }

            if ($order->status === 'cancelled') {
                \Log::warning('Order already cancelled', ['order_id' => $id]);
                return response()->json([
                    'success' => false,
                    'message' => 'Order is already cancelled',
                ], 400);
            }

            DB::beginTransaction();

            // Restore product quantities
            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increment('qty', $item->quantity);
                }
            }

            $order->update([
                'status' => 'cancelled',
                'payment_status' => $order->payment_status === 'completed' ? 'refunded' : 'failed',
            ]);

            DB::commit();

            \Log::info('Order cancelled successfully', ['order_id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'Order cancelled successfully',
                'order' => $order->load('items'),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to cancel order', ['order_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel order: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function deleteOrder($id): JsonResponse
    {
        try {
            $order = Order::find($id);
            if (!$order) {
                \Log::warning('Order not found for deletion', ['order_id' => $id]);
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                ], 404);
            }

            $order->delete();

            \Log::info('Order deleted successfully', ['order_id' => $id]);

            return response()->json([
                'success' => true,
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to delete order', ['order_id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete order: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function checkout(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'customer' => 'required|array',
            'customer.name' => 'required|string|max:255',
            'customer.email' => 'required|email|max:255',
            'customer.phone' => 'required|string|max:20',
            'customer.address' => 'required|string|max:255',
            'customer.address2' => 'nullable|string|max:255',
            'customer.city' => 'required|string|max:255',
            'customer.state' => 'required|string|max:255',
            'customer.postalCode' => 'required|string|max:20',
            'customer.country' => 'required|string|max:255',
            'customer.company' => 'nullable|string|max:255',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:product,id', // Updated to singular 'product'
            'products.*.size' => 'nullable|string',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.price' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'payment' => 'required|array',
            'payment.method' => 'required|string|in:PayPal,Other',
            'payment.transaction_id' => 'nullable|string',
            'payment.status' => 'required|string|in:pending,completed,failed',
            'shipping_method' => 'required|string|in:standard,express',
        ]);

        if ($validator->fails()) {
            \Log::error('Checkout validation failed', ['errors' => $validator->errors(), 'request' => $request->all()]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::beginTransaction();

            $data = $request->all();
            $user = Auth::user();

            \Log::info('Creating order', ['user' => $user ? $user->id : 'guest', 'data' => $data]);

            $order = Order::create([
                'user_id' => $user ? $user->id : null,
                'customer_name' => $data['customer']['name'],
                'customer_email' => $data['customer']['email'],
                'customer_phone' => $data['customer']['phone'],
                'customer_address' => $data['customer']['address'],
                'customer_address2' => $data['customer']['address2'] ?? null,
                'customer_city' => $data['customer']['city'],
                'customer_state' => $data['customer']['state'],
                'customer_postal_code' => $data['customer']['postalCode'],
                'customer_country' => $data['customer']['country'],
                'customer_company' => $data['customer']['company'] ?? null,
                'shipping_method' => $data['shipping_method'],
                'total_amount' => $data['total'],
                'payment_method' => $data['payment']['method'],
                'payment_transaction_id' => $data['payment']['transaction_id'] ?? null,
                'payment_status' => $data['payment']['status'],
                'status' => $data['payment']['status'] === 'completed' ? 'completed' : 'pending',
            ]);

            foreach ($data['products'] as $product) {
                $productModel = Product::find($product['product_id']);
                if (!$productModel) {
                    throw new \Exception('Product not found: ' . $product['product_id']);
                }
                if ($productModel->qty < $product['quantity']) {
                    throw new \Exception('Insufficient stock for product: ' . $productModel->name);
                }

                // Use sale_price if available, otherwise regular_price
                $productPrice = $productModel->sale_price ?? $productModel->regular_price;
                if ($product['price'] != $productPrice) {
                    throw new \Exception('Price mismatch for product: ' . $productModel->name);
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product['product_id'],
                    'size' => $product['size'],
                    'quantity' => $product['quantity'],
                    'price' => $product['price'],
                ]);

                $productModel->decrement('qty', $product['quantity']);
            }

            DB::commit();

            \Log::info('Order created successfully', ['order_id' => $order->id]);

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully',
                'order' => $order->load('items'),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Checkout failed', ['error' => $e->getMessage(), 'request' => $request->all()]);
            return response()->json([
                'success' => false,
                'message' => 'Checkout failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
