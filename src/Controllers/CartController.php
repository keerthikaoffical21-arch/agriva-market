<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Models\Product;

class CartController {
    /**
     * Validate cart items with real-time live daily pricing and remaining stock
     */
    public static function validateCart(): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Please login to access your cart and purchase items.', 'பொருட்களை வாங்க தயவுசெய்து உள்நுழையவும்.', [], 401);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? $_POST;
        $items = $data['items'] ?? [];

        if (empty($items)) {
            Response::json(['success' => true, 'items' => [], 'subtotal' => 0]);
        }

        $validatedItems = [];
        $subtotal = 0.00;
        $farmerGroups = [];

        foreach ($items as $item) {
            $productId = (int)($item['product_id'] ?? $item['id'] ?? 0);
            $qty = (float)($item['quantity'] ?? $item['qty'] ?? 1);

            $product = Product::getById($productId);
            if (!$product || $product['status'] !== 'active') {
                continue;
            }

            $currentPrice = (float)$product['current_price'];
            $availableStock = (float)$product['today_remaining_qty'];
            $isAvailable = (bool)$product['is_available_today'];

            $itemSubtotal = round($currentPrice * $qty, 2);
            $subtotal += $itemSubtotal;

            $farmerId = (int)$product['farmer_id'];
            if (!isset($farmerGroups[$farmerId])) {
                $farmerGroups[$farmerId] = [
                    'farmer_id' => $farmerId,
                    'farmer_name' => $product['farmer_name'],
                    'farm_name' => $product['farm_name'],
                    'farm_name_ta' => $product['farm_name_ta'],
                    'farm_address' => $product['farm_address'],
                    'pickup_instructions' => $product['pickup_instructions'],
                    'items_count' => 0,
                    'subtotal' => 0.00
                ];
            }

            $farmerGroups[$farmerId]['items_count']++;
            $farmerGroups[$farmerId]['subtotal'] += $itemSubtotal;

            $validatedItems[] = [
                'product_id' => $product['id'],
                'title_en' => $product['title_en'],
                'title_ta' => $product['title_ta'],
                'unit' => $product['unit'],
                'unit_value' => $product['unit_value'],
                'image_url' => $product['image_url'],
                'unit_price' => $currentPrice,
                'quantity' => $qty,
                'item_subtotal' => $itemSubtotal,
                'available_stock' => $availableStock,
                'is_available' => $isAvailable,
                'in_stock' => ($availableStock >= $qty && $isAvailable),
                'farmer_id' => $farmerId,
                'farm_name' => $product['farm_name'],
                'farm_name_ta' => $product['farm_name_ta']
            ];
        }

        Response::json([
            'success' => true,
            'items' => $validatedItems,
            'farmers' => array_values($farmerGroups),
            'farmers_count' => count($farmerGroups),
            'subtotal' => $subtotal,
            'base_delivery_fee' => BASE_DELIVERY_FEE,
            'platform_fee' => PLATFORM_SERVICE_FEE
        ]);
    }
}
