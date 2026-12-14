<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Database;
use Agriva\Core\Response;
use Agriva\Core\SimplePdf;
use Agriva\Models\Order;
use Exception;

class OrderController {
    public function checkout(): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Please login to complete your order.', 'ஆர்டரை முடிக்க தயவுசெய்து உள்நுழையவும்.', [], 401);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? $_POST;

        $user = Auth::user();
        $customerId = (int)($user['customer_profile']['id'] ?? 0);

        if (!$customerId && Auth::role() === 'super_admin') {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT id FROM customers WHERE user_id = :uid LIMIT 1");
            $stmt->execute([':uid' => Auth::id()]);
            $customerId = (int)$stmt->fetchColumn();
            if (!$customerId) {
                $ins = $db->prepare("INSERT INTO customers (user_id, default_address, city, state, pincode) VALUES (:uid, 'Admin Office, AGRIVA HQ', 'Coimbatore', 'Tamil Nadu', '641001')");
                $ins->execute([':uid' => Auth::id()]);
                $customerId = (int)$db->lastInsertId();
            }
        }

        if (!$customerId) {
            Response::error('Customer profile not found. Only customer accounts can place orders.', 'வாடிக்கையாளர் கணக்கு தேவை.');
        }

        $items = $data['items'] ?? [];
        if (empty($items)) {
            Response::error('Shopping cart is empty.', 'கூடை காலியாக உள்ளது.');
        }

        $fulfillmentType = $data['fulfillment_type'] ?? 'home_delivery'; // 'self_pickup' or 'home_delivery'
        $paymentMethod = $data['payment_method'] ?? ($fulfillmentType === 'self_pickup' ? 'direct_farmer_pickup' : 'online_card_upi');

        $deliveryData = [
            'address' => $data['address'] ?? ($user['customer_profile']['default_address'] ?? 'Coimbatore'),
            'city' => $data['city'] ?? ($user['customer_profile']['city'] ?? 'Coimbatore'),
            'pincode' => $data['pincode'] ?? ($user['customer_profile']['pincode'] ?? '641001'),
            'latitude' => (float)($data['latitude'] ?? ($user['customer_profile']['latitude'] ?? 11.0018)),
            'longitude' => (float)($data['longitude'] ?? ($user['customer_profile']['longitude'] ?? 76.9629)),
            'instructions' => $data['instructions'] ?? ''
        ];

        try {
            $result = Order::createOrder($customerId, $items, $fulfillmentType, $deliveryData, $paymentMethod);
            $redirectUrl = !empty($result['requires_online_payment'])
                ? '/payment?order_id=' . $result['order_id']
                : '/orders/' . $result['order_id'];

            Response::success($result['message_en'], $result['message_ta'], [
                'order_id' => $result['order_id'],
                'order_number' => $result['order_number'],
                'total_amount' => $result['total_amount'],
                'payment_method' => $result['payment_method'],
                'payment_status' => $result['payment_status'],
                'requires_online_payment' => !empty($result['requires_online_payment']),
                'redirect' => $redirectUrl
            ]);
        } catch (Exception $e) {
            Response::error($e->getMessage(), $e->getMessage());
        }
    }

    public function detail(string $id): void {
        $order = Order::getById((int)$id);
        if (!$order) {
            Response::error('Order not found.', 'ஆர்டர் கிடைக்கவில்லை.', [], 404);
        }

        // Check permission if not admin/staff
        if (Auth::role() === 'customer') {
            $user = Auth::user();
            if ($order['customer_id'] != ($user['customer_profile']['id'] ?? 0)) {
                Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
            }
        }

        Response::json(['success' => true, 'order' => $order]);
    }

    public function updateFarmerStatus(string $id): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['farmer', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $user = Auth::user();
        $farmerId = $user['farmer_profile']['id'] ?? (int)($_POST['farmer_id'] ?? 0);
        $newStatus = $_POST['status'] ?? 'accepted';

        $res = Order::updateFarmerSubOrderStatus((int)$id, $farmerId, $newStatus);
        if ($res['success']) {
            Response::success($res['message_en'], $res['message_ta']);
        } else {
            Response::error($res['message'], $res['message']);
        }
    }

    public function downloadReceiptPdf(string $id): void {
        if (!Auth::isLoggedIn()) {
            Response::redirect('/login?redirect=' . urlencode('/orders/' . $id . '/receipt-pdf'));
        }

        $order = Order::getById((int)$id);
        if (!$order) {
            http_response_code(404);
            echo 'Order not found.';
            exit;
        }

        if (Auth::role() === 'customer') {
            $user = Auth::user();
            if ((int)$order['customer_id'] !== (int)($user['customer_profile']['id'] ?? 0)) {
                http_response_code(403);
                echo 'Unauthorized.';
                exit;
            }
        }

        $pdf = new SimplePdf();

        // Top Header Banner
        $pdf->rect(0, 742, 595, 100, 0.055, 0.357, 0.259, true);
        $pdf->text(42, 800, 'AGRIVA MARKETPLACE', 20, 'F2', 1, 1, 1);
        $pdf->text(42, 780, 'Direct from Nature to Your Doorstep • Official Payment Receipt', 10, 'F1', 0.88, 0.96, 0.92);
        $pdf->text(420, 796, 'RECEIPT', 16, 'F2', 0.98, 0.75, 0.14);
        $pdf->text(420, 778, '#RCPT-' . ($order['order_number'] ?? $order['id']), 9, 'F3', 1, 1, 1);

        // Payment & Order Metadata Box
        $pdf->rect(42, 618, 511, 104, 0.96, 0.98, 0.97, true);
        $pdf->rect(42, 618, 511, 104, 0.82, 0.88, 0.85, false);

        $paidStatus = strtoupper($order['payment_status'] ?? 'PENDING');
        $paidDate = !empty($order['payment_paid_at'])
            ? date('d M Y, h:i A', strtotime($order['payment_paid_at']))
            : date('d M Y, h:i A', strtotime($order['created_at']));

        $pdf->text(56, 700, 'Order Number:', 9, 'F2', 0.35, 0.4, 0.45);
        $pdf->text(145, 700, '#' . ($order['order_number'] ?? ''), 10, 'F2', 0.05, 0.1, 0.12);
        $pdf->text(56, 682, 'Customer:', 9, 'F2', 0.35, 0.4, 0.45);
        $pdf->text(145, 682, substr($order['payment_payer_name'] ?: ($order['customer_name'] ?? 'Customer'), 0, 32), 10, 'F1');
        $pdf->text(56, 664, 'Phone:', 9, 'F2', 0.35, 0.4, 0.45);
        $pdf->text(145, 664, $order['customer_phone'] ?? '-', 10, 'F1');
        $pdf->text(56, 646, 'Address:', 9, 'F2', 0.35, 0.4, 0.45);
        $addr = trim(($order['delivery_address'] ?? '') . ', ' . ($order['delivery_city'] ?? '') . ' ' . ($order['delivery_pincode'] ?? ''));
        $pdf->text(145, 646, substr($addr, 0, 58), 9, 'F1');
        $pdf->text(56, 628, 'Fulfillment:', 9, 'F2', 0.35, 0.4, 0.45);
        $pdf->text(145, 628, strtoupper(str_replace('_', ' ', $order['fulfillment_type'] ?? 'home_delivery')), 9, 'F2', 0.055, 0.357, 0.259);

        $pdf->text(340, 700, 'Status:', 9, 'F2', 0.35, 0.4, 0.45);
        $pdf->text(415, 700, $paidStatus, 10, 'F2', 0.055, 0.45, 0.25);
        $pdf->text(340, 682, 'Date:', 9, 'F2', 0.35, 0.4, 0.45);
        $pdf->text(415, 682, $paidDate, 9, 'F1');
        $pdf->text(340, 664, 'UTR Ref:', 9, 'F2', 0.35, 0.4, 0.45);
        $pdf->text(415, 664, $order['payment_utr'] ?: '-', 10, 'F3', 0.055, 0.357, 0.259);
        $pdf->text(340, 646, 'Txn Ref:', 9, 'F2', 0.35, 0.4, 0.45);
        $pdf->text(415, 646, substr($order['payment_txn_ref'] ?: '-', 0, 22), 8, 'F3');

        // Items Table Header
        $y = 586;
        $pdf->rect(42, $y - 6, 511, 22, 0.93, 0.95, 0.94, true);
        $pdf->text(52, $y, 'HARVEST ITEM', 9, 'F2', 0.2, 0.25, 0.3);
        $pdf->text(265, $y, 'FARM', 9, 'F2', 0.2, 0.25, 0.3);
        $pdf->text(395, $y, 'QTY', 9, 'F2', 0.2, 0.25, 0.3);
        $pdf->text(445, $y, 'RATE', 9, 'F2', 0.2, 0.25, 0.3);
        $pdf->text(500, $y, 'AMOUNT', 9, 'F2', 0.2, 0.25, 0.3);
        $y -= 24;

        foreach ($order['farmer_orders'] ?? [] as $sub) {
            foreach ($sub['items'] ?? [] as $item) {
                if ($y < 160) break 2;
                $pdf->text(52, $y, substr($item['product_title_en'] ?? 'Produce', 0, 34), 9, 'F1');
                $pdf->text(265, $y, substr($sub['farm_name'] ?? 'Partner Farm', 0, 22), 8, 'F1', 0.35, 0.4, 0.45);
                $pdf->text(395, $y, ($item['quantity'] ?? 1) . ' ' . ($item['unit'] ?? ''), 9, 'F1');
                $pdf->text(445, $y, 'Rs.' . number_format((float)$item['unit_price'], 2), 9, 'F1');
                $pdf->text(500, $y, 'Rs.' . number_format((float)$item['item_subtotal'], 2), 9, 'F2');
                $y -= 18;
                $pdf->line(42, $y + 8, 553, $y + 8, 0.92, 0.94, 0.95);
            }
        }

        // Totals Summary Box
        $y -= 14;
        $pdf->line(320, $y + 12, 553, $y + 12, 0.75, 0.8, 0.82);
        $pdf->text(340, $y - 4, 'Products Subtotal:', 10, 'F1', 0.35, 0.4, 0.45);
        $pdf->text(490, $y - 4, 'Rs.' . number_format((float)$order['total_products_amount'], 2), 10, 'F2');

        $pdf->text(340, $y - 22, 'Delivery Fee:', 10, 'F1', 0.35, 0.4, 0.45);
        $pdf->text(490, $y - 22, 'Rs.' . number_format((float)$order['delivery_fee'], 2), 10, 'F2');

        $pdf->text(340, $y - 40, 'Platform Fee:', 10, 'F1', 0.35, 0.4, 0.45);
        $pdf->text(490, $y - 40, 'Rs.' . number_format((float)$order['platform_fee'], 2), 10, 'F2');

        $pdf->rect(320, $y - 72, 233, 24, 0.055, 0.357, 0.259, true);
        $pdf->text(334, $y - 64, 'TOTAL PAID:', 11, 'F2', 1, 1, 1);
        $pdf->text(476, $y - 64, 'Rs.' . number_format((float)$order['total_amount'], 2), 11, 'F2', 0.98, 0.85, 0.35);

        // Footer Note
        $pdf->line(42, 76, 553, 76, 0.85, 0.88, 0.9);
        $pdf->text(42, 58, 'Thank you for supporting local certified farmers on AGRIVA!', 10, 'F2', 0.055, 0.357, 0.259);
        $pdf->text(42, 42, 'Track your live harvest delivery at http://localhost:8080/orders/' . $order['id'], 8, 'F1', 0.4, 0.45, 0.5);

        $filename = 'AGRIVA-Receipt-' . ($order['order_number'] ?? $order['id']) . '.pdf';
        $pdf->output($filename);
    }
}
