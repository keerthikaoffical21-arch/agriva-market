<?php
namespace Agriva\Models;

use Agriva\Core\Database;
use Agriva\Core\Auth;
use Agriva\Core\I18n;
use PDO;
use Exception;

class Order {
    /**
     * Complete Multi-Farmer Checkout with transactional integrity & stock decrement
     */
    public static function createOrder(int $customerId, array $items, string $fulfillmentType, array $deliveryData, string $paymentMethod): array {
        $db = Database::getConnection();
        Product::ensureTodayAvailability();
        $today = date('Y-m-d');

        if (empty($items)) {
            throw new Exception("Cart is empty.");
        }

        $db->beginTransaction();

        try {
            // 1. Lock and validate all product items for today
            $farmerGroups = [];
            $totalProductsAmount = 0.00;

            foreach ($items as $item) {
                $productId = (int)$item['product_id'];
                $reqQty = (float)$item['quantity'];

                if ($reqQty <= 0) continue;

                // Query with FOR UPDATE lock
                $stmt = $db->prepare("
                    SELECT 
                        p.id, p.farmer_id, p.title_en, p.title_ta, p.unit, p.base_price,
                        COALESCE(pda.daily_price, p.base_price) as unit_price,
                        COALESCE(pda.remaining_qty, 0) as remaining_qty,
                        COALESCE(pda.is_available, 0) as is_available
                    FROM products p
                    LEFT JOIN product_daily_availability pda 
                        ON pda.product_id = p.id AND pda.availability_date = :today
                    WHERE p.id = :pid AND p.status = 'active'
                    FOR UPDATE
                ");
                $stmt->execute([':today' => $today, ':pid' => $productId]);
                $prod = $stmt->fetch();

                if (!$prod) {
                    throw new Exception("Product #$productId is no longer available.");
                }

                if (!$prod['is_available'] || $prod['remaining_qty'] < $reqQty) {
                    throw new Exception("Insufficient stock for '{$prod['title_en']}'. Available: {$prod['remaining_qty']} {$prod['unit']}.");
                }

                $itemSubtotal = round($prod['unit_price'] * $reqQty, 2);
                $totalProductsAmount += $itemSubtotal;

                $farmerId = (int)$prod['farmer_id'];
                if (!isset($farmerGroups[$farmerId])) {
                    $farmerGroups[$farmerId] = [
                        'farmer_id' => $farmerId,
                        'subtotal' => 0.00,
                        'items' => []
                    ];
                }

                $farmerGroups[$farmerId]['subtotal'] += $itemSubtotal;
                $farmerGroups[$farmerId]['items'][] = [
                    'product_id' => $prod['id'],
                    'title_en' => $prod['title_en'],
                    'title_ta' => $prod['title_ta'],
                    'unit' => $prod['unit'],
                    'unit_price' => $prod['unit_price'],
                    'quantity' => $reqQty,
                    'item_subtotal' => $itemSubtotal
                ];

                // Decrement stock
                $decrStmt = $db->prepare("
                    UPDATE product_daily_availability 
                    SET remaining_qty = remaining_qty - :qty
                    WHERE product_id = :pid AND availability_date = :today
                ");
                $decrStmt->execute([':qty' => $reqQty, ':pid' => $productId, ':today' => $today]);
            }

            // 2. Compute Fees
            $deliveryFee = 0.00;
            $platformFee = 0.00;
            $orderStatus = 'placed';
            $paymentStatus = 'pending';

            if ($fulfillmentType === 'home_delivery') {
                $deliveryFee = BASE_DELIVERY_FEE;
                $platformFee = PLATFORM_SERVICE_FEE;
                if ($paymentMethod === 'online_card_upi') {
                    $paymentStatus = 'initiated';
                }
            } else {
                // Self Pickup: Direct payment to farmer, 0 delivery fee, 0 platform fee
                $deliveryFee = 0.00;
                $platformFee = 0.00;
                $paymentMethod = 'direct_farmer_pickup';
                $orderStatus = 'ready_for_pickup';
            }

            $grandTotal = $totalProductsAmount + $deliveryFee + $platformFee;
            $orderNumber = 'AG-ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            // 3. Insert Master Order
            $orderStmt = $db->prepare("
                INSERT INTO orders (
                    order_number, customer_id, fulfillment_type, delivery_address, delivery_city, delivery_pincode,
                    delivery_latitude, delivery_longitude, delivery_instructions, total_products_amount,
                    delivery_fee, platform_fee, tax_amount, total_amount, payment_method, payment_status, order_status
                ) VALUES (
                    :onum, :cid, :ftype, :addr, :city, :pin, :lat, :lng, :instr, :prodtot, :delfee, :platfee, 0.00, :tot, :pmethod, :pstat, :ostat
                )
            ");

            $orderStmt->execute([
                ':onum' => $orderNumber,
                ':cid' => $customerId,
                ':ftype' => $fulfillmentType,
                ':addr' => $deliveryData['address'] ?? 'Self Pickup at Farm',
                ':city' => $deliveryData['city'] ?? 'Coimbatore',
                ':pin' => $deliveryData['pincode'] ?? '641001',
                ':lat' => $deliveryData['latitude'] ?? 11.0018,
                ':lng' => $deliveryData['longitude'] ?? 76.9629,
                ':instr' => $deliveryData['instructions'] ?? '',
                ':prodtot' => $totalProductsAmount,
                ':delfee' => $deliveryFee,
                ':platfee' => $platformFee,
                ':tot' => $grandTotal,
                ':pmethod' => $paymentMethod,
                ':pstat' => $paymentStatus,
                ':ostat' => $orderStatus
            ]);

            $masterOrderId = (int)$db->lastInsertId();

            // 4. Insert Farmer Sub-Orders & Items
            $commissionPct = PLATFORM_COMMISSION_PCT;

            foreach ($farmerGroups as $farmerId => $group) {
                $subtotal = $group['subtotal'];
                $commissionAmount = round(($subtotal * $commissionPct) / 100.0, 2);
                $netEarnings = $subtotal - $commissionAmount;
                $subOrderNumber = $orderNumber . '-F' . $farmerId;
                $pickupPin = str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

                $farmerOrderStmt = $db->prepare("
                    INSERT INTO farmer_orders (
                        sub_order_number, order_id, farmer_id, subtotal_products, agriva_commission_pct,
                        agriva_commission_amount, farmer_net_earnings, status, pickup_pin, scheduled_pickup_time
                    ) VALUES (
                        :snum, :oid, :fid, :subtot, :commpct, :commamt, :netearn, 'pending', :pin, DATE_ADD(NOW(), INTERVAL 2 HOUR)
                    )
                ");

                $farmerOrderStmt->execute([
                    ':snum' => $subOrderNumber,
                    ':oid' => $masterOrderId,
                    ':fid' => $farmerId,
                    ':subtot' => $subtotal,
                    ':commpct' => $commissionPct,
                    ':commamt' => $commissionAmount,
                    ':netearn' => $netEarnings,
                    ':pin' => $pickupPin
                ]);

                $farmerOrderId = (int)$db->lastInsertId();

                // Insert Items
                $itemStmt = $db->prepare("
                    INSERT INTO order_items (farmer_order_id, product_id, product_title_en, product_title_ta, unit, unit_price, quantity, item_subtotal)
                    VALUES (:foid, :pid, :ten, :tta, :unit, :price, :qty, :subtot)
                ");

                foreach ($group['items'] as $item) {
                    $itemStmt->execute([
                        ':foid' => $farmerOrderId,
                        ':pid' => $item['product_id'],
                        ':ten' => $item['title_en'],
                        ':tta' => $item['title_ta'],
                        ':unit' => $item['unit'],
                        ':price' => $item['unit_price'],
                        ':qty' => $item['quantity'],
                        ':subtot' => $item['item_subtotal']
                    ]);
                }

                // Create initial settlement record
                $settleStmt = $db->prepare("
                    INSERT INTO settlements (farmer_order_id, farmer_id, gross_amount, platform_commission, net_payout, payout_method, status, notes)
                    VALUES (:foid, :fid, :gross, :comm, :net, :pmeth, 'eligible_pending', 'Created upon checkout')
                ");
                $settleStmt->execute([
                    ':foid' => $farmerOrderId,
                    ':fid' => $farmerId,
                    ':gross' => $subtotal,
                    ':comm' => $commissionAmount,
                    ':net' => $netEarnings,
                    ':pmeth' => $fulfillmentType === 'self_pickup' ? 'direct_customer_cash' : 'upi'
                ]);

                // Notify Farmer
                $farmerUserStmt = $db->prepare("SELECT user_id FROM farmers WHERE id = :fid");
                $farmerUserStmt->execute([':fid' => $farmerId]);
                $farmerUserId = $farmerUserStmt->fetchColumn();

                if ($farmerUserId) {
                    Notification::create(
                        (int)$farmerUserId,
                        'new_order',
                        "New Harvest Order Received ($subOrderNumber)",
                        "புதிய அறுவடை ஆர்டர் வந்துள்ளது ($subOrderNumber)",
                        "You received an order for ₹$subtotal. Please accept and pack the produce.",
                        "₹$subtotal மதிப்பிலான புதிய ஆர்டர் வந்துள்ளது. தயவுசெய்து உறுதி செய்து பேக் செய்யவும்.",
                        "/farmer/orders"
                    );
                }
            }

            // 5. If Home Delivery, create Delivery dispatch record
            if ($fulfillmentType === 'home_delivery') {
                $deliveryOtp = str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                $partnerPayout = round($deliveryFee * (DELIVERY_PARTNER_SHARE_PCT / 100.0), 2);

                $delivStmt = $db->prepare("
                    INSERT INTO deliveries (
                        order_id, delivery_status, estimated_distance_km, partner_fee_payout, delivery_handover_otp
                    ) VALUES (
                        :oid, 'searching_partner', 5.5, :payout, :otp
                    )
                ");
                $delivStmt->execute([
                    ':oid' => $masterOrderId,
                    ':payout' => $partnerPayout,
                    ':otp' => $deliveryOtp
                ]);

                $deliveryId = (int)$db->lastInsertId();

                // Trigger intelligent partner dispatch matching
                Delivery::dispatchOrderToBestPartner($deliveryId);
            }

            // 6. Record Payment
            $payTxnRef = 'AGR-TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $payChannel = ($paymentMethod === 'online_card_upi') ? 'upi_qr' : (($paymentMethod === 'cash_on_delivery') ? 'cash_on_delivery' : 'direct_farmer_cash_upi');
            $payStatus = ($paymentMethod === 'online_card_upi') ? 'initiated' : (($paymentMethod === 'cash_on_delivery') ? 'pending' : 'paid');

            $payStmt = $db->prepare("
                INSERT INTO payments (
                    order_id, transaction_reference, payment_channel, payment_method,
                    amount, status, verification_status, paid_at
                ) VALUES (
                    :oid, :txref, :pchan, :pmeth, :amt, :pstat, :vstat, :pdate
                )
            ");
            $payStmt->execute([
                ':oid' => $masterOrderId,
                ':txref' => $payTxnRef,
                ':pchan' => $payChannel,
                ':pmeth' => $paymentMethod,
                ':amt' => $grandTotal,
                ':pstat' => $payStatus,
                ':vstat' => 'unverified',
                ':pdate' => ($payStatus === 'paid' ? date('Y-m-d H:i:s') : null)
            ]);

            // 7. Notify Customer
            $custUserStmt = $db->prepare("SELECT user_id FROM customers WHERE id = :cid");
            $custUserStmt->execute([':cid' => $customerId]);
            $custUserId = $custUserStmt->fetchColumn();

            if ($custUserId) {
                Notification::create(
                    (int)$custUserId,
                    'order_placed',
                    "Order Placed Successfully! (#$orderNumber)",
                    "ஆர்டர் வெற்றிகரமாக பதிவு செய்யப்பட்டது! (#$orderNumber)",
                    "Thank you for supporting local farmers! Your order total is ₹$grandTotal.",
                    "உள்ளூர் விவசாயிகளை ஆதரித்தமைக்கு நன்றி! மொத்த தொகை ₹$grandTotal.",
                    "/customer/orders"
                );
            }

            // 8. Log Audit Trail
            Auth::logAudit(Auth::id(), 'ORDER_CREATED', 'orders', $masterOrderId, [
                'order_number' => $orderNumber,
                'total' => $grandTotal,
                'fulfillment' => $fulfillmentType
            ]);

            $db->commit();

            return [
                'success' => true,
                'order_id' => $masterOrderId,
                'order_number' => $orderNumber,
                'total_amount' => $grandTotal,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'requires_online_payment' => ($paymentMethod === 'online_card_upi'),
                'message_en' => ($paymentMethod === 'online_card_upi') ? "Order #$orderNumber created! Please complete payment." : "Order placed successfully! (#$orderNumber)",
                'message_ta' => ($paymentMethod === 'online_card_upi') ? "ஆர்டர் #$orderNumber உருவாக்கப்பட்டது! கட்டணத்தை செலுத்தவும்." : "ஆர்டர் வெற்றிகரமாக பதிவு செய்யப்பட்டது! (#$orderNumber)"
            ];

        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Get Master Order details with all sub-orders, items, deliveries, farmer info
     */
    public static function getById(int $orderId): ?array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT 
                o.*,
                c.default_address as customer_address, c.city as customer_city,
                u.full_name as customer_name, u.phone as customer_phone, u.email as customer_email,
                d.id as delivery_id, d.delivery_status, d.delivery_handover_otp, d.partner_fee_payout,
                d.estimated_distance_km, d.assigned_at, d.picked_up_at, d.delivered_at,
                dp.partner_code, dp.vehicle_type, dp.vehicle_number,
                du.full_name as delivery_partner_name, du.phone as delivery_partner_phone,
                p.transaction_reference as payment_txn_ref, p.utr_number as payment_utr,
                p.payment_channel, p.verification_status as payment_verification_status,
                p.payer_name as payment_payer_name, p.paid_at as payment_paid_at
            FROM orders o
            JOIN customers c ON o.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            LEFT JOIN deliveries d ON d.order_id = o.id
            LEFT JOIN delivery_partners dp ON d.delivery_partner_id = dp.id
            LEFT JOIN users du ON dp.user_id = du.id
            LEFT JOIN payments p ON p.id = (
                SELECT p2.id FROM payments p2 WHERE p2.order_id = o.id ORDER BY p2.id DESC LIMIT 1
            )
            WHERE o.id = :oid
            LIMIT 1
        ");
        $stmt->execute([':oid' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) return null;

        // Fetch Farmer sub-orders
        $subStmt = $db->prepare("
            SELECT 
                fo.*,
                f.farmer_code, f.rating as farmer_rating,
                u.full_name as farmer_name, u.phone as farmer_phone,
                fm.farm_name, fm.farm_name_ta, fm.address as farm_address, fm.district as farm_district,
                fm.pickup_instructions
            FROM farmer_orders fo
            JOIN farmers f ON fo.farmer_id = f.id
            JOIN users u ON f.user_id = u.id
            JOIN farms fm ON fm.farmer_id = f.id
            WHERE fo.order_id = :oid
        ");
        $subStmt->execute([':oid' => $orderId]);
        $subOrders = $subStmt->fetchAll();

        // Fetch Items for each sub-order
        foreach ($subOrders as &$sub) {
            $itemStmt = $db->prepare("
                SELECT oi.*, p.image_url 
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.farmer_order_id = :foid
            ");
            $itemStmt->execute([':foid' => $sub['id']]);
            $sub['items'] = $itemStmt->fetchAll();
        }

        $order['farmer_orders'] = $subOrders;
        return $order;
    }

    /**
     * Get Customer orders
     */
    public static function getByCustomer(int $customerId): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT 
                o.*,
                COUNT(fo.id) as farmer_count,
                d.delivery_status, d.delivery_handover_otp
            FROM orders o
            LEFT JOIN farmer_orders fo ON fo.order_id = o.id
            LEFT JOIN deliveries d ON d.order_id = o.id
            WHERE o.customer_id = :cid
            GROUP BY o.id
            ORDER BY o.id DESC
        ");
        $stmt->execute([':cid' => $customerId]);
        $orders = $stmt->fetchAll();

        foreach ($orders as &$ord) {
            $itemStmt = $db->prepare("
                SELECT oi.product_title_en, oi.product_title_ta, oi.quantity, oi.unit, p.image_url
                FROM farmer_orders fo
                JOIN order_items oi ON oi.farmer_order_id = fo.id
                JOIN products p ON oi.product_id = p.id
                WHERE fo.order_id = :oid
                LIMIT 4
            ");
            $itemStmt->execute([':oid' => $ord['id']]);
            $ord['preview_items'] = $itemStmt->fetchAll();
        }

        return $orders;
    }

    /**
     * Get Farmer sub-orders
     */
    public static function getByFarmer(int $farmerId): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT 
                fo.*,
                o.order_number, o.fulfillment_type, o.delivery_address, o.payment_method, o.created_at as order_created_at,
                u.full_name as customer_name, u.phone as customer_phone,
                d.delivery_status, d.delivery_partner_id,
                du.full_name as delivery_partner_name, du.phone as delivery_partner_phone
            FROM farmer_orders fo
            JOIN orders o ON fo.order_id = o.id
            JOIN customers c ON o.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            LEFT JOIN deliveries d ON d.order_id = o.id
            LEFT JOIN delivery_partners dp ON d.delivery_partner_id = dp.id
            LEFT JOIN users du ON dp.user_id = du.id
            WHERE fo.farmer_id = :fid
            ORDER BY fo.id DESC
        ");
        $stmt->execute([':fid' => $farmerId]);
        $orders = $stmt->fetchAll();

        foreach ($orders as &$ord) {
            $itemStmt = $db->prepare("
                SELECT oi.*, p.image_url
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.farmer_order_id = :foid
            ");
            $itemStmt->execute([':foid' => $ord['id']]);
            $ord['items'] = $itemStmt->fetchAll();
        }

        return $orders;
    }

    /**
     * Update Farmer sub-order status (accepted, packed, ready_for_pickup, completed)
     */
    public static function updateFarmerSubOrderStatus(int $farmerOrderId, int $farmerId, string $newStatus): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT * FROM farmer_orders WHERE id = :id AND farmer_id = :fid LIMIT 1");
        $stmt->execute([':id' => $farmerOrderId, ':fid' => $farmerId]);
        $subOrder = $stmt->fetch();

        if (!$subOrder) {
            return ['success' => false, 'message' => 'Sub-order not found or unauthorized.'];
        }

        $validStatuses = ['accepted', 'packed', 'ready_for_pickup', 'completed', 'rejected'];
        if (!in_array($newStatus, $validStatuses)) {
            return ['success' => false, 'message' => 'Invalid status transition.'];
        }

        $packedAt = ($newStatus === 'packed' || $newStatus === 'ready_for_pickup') ? date('Y-m-d H:i:s') : $subOrder['packed_at'];
        $completedAt = ($newStatus === 'completed') ? date('Y-m-d H:i:s') : $subOrder['completed_at'];

        $upd = $db->prepare("
            UPDATE farmer_orders 
            SET status = :st, packed_at = :pck, completed_at = :comp, updated_at = NOW()
            WHERE id = :id
        ");
        $upd->execute([
            ':st' => $newStatus,
            ':pck' => $packedAt,
            ':comp' => $completedAt,
            ':id' => $farmerOrderId
        ]);

        // If all sub-orders of this master order are packed/ready, update master order status
        $masterId = $subOrder['order_id'];
        $checkMaster = $db->prepare("SELECT status FROM farmer_orders WHERE order_id = :oid");
        $checkMaster->execute([':oid' => $masterId]);
        $allSubStatuses = $checkMaster->fetchAll(PDO::FETCH_COLUMN);

        $allPacked = true;
        foreach ($allSubStatuses as $st) {
            if (!in_array($st, ['packed', 'ready_for_pickup', 'completed'])) {
                $allPacked = false;
                break;
            }
        }

        if ($allPacked) {
            $db->prepare("UPDATE orders SET order_status = 'ready_for_dispatch' WHERE id = :oid")->execute([':oid' => $masterId]);
        }

        Auth::logAudit(Auth::id(), 'UPDATE_FARMER_SUB_ORDER_STATUS', 'farmer_orders', $farmerOrderId, [
            'status' => $newStatus
        ]);

        return ['success' => true, 'message_en' => "Sub-order updated to '$newStatus'!", 'message_ta' => 'துணை ஆர்டர் நிலை புதுப்பிக்கப்பட்டது!'];
    }
}
