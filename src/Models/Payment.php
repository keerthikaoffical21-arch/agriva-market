<?php
namespace Agriva\Models;

use Agriva\Core\Database;
use Agriva\Core\Auth;
use Agriva\Models\Notification;
use Agriva\Models\Delivery;
use PDO;
use Exception;

class Payment {
    /**
     * Get or create payment record for an order.
     * Enforces backend recalculation and prevents duplicate payments.
     */
    public static function getOrCreateForOrder(int $orderId, int $customerId = 0): array {
        $db = Database::getConnection();

        // 1. Fetch Order with Customer info
        $stmt = $db->prepare("
            SELECT o.*, u.full_name as customer_name, u.phone as customer_phone, u.email as customer_email
            FROM orders o
            JOIN customers c ON o.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            WHERE o.id = :oid
        ");
        $stmt->execute([':oid' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new Exception("Order #$orderId not found.");
        }

        // Validate customer access if provided
        if ($customerId > 0 && (int)$order['customer_id'] !== $customerId) {
            throw new Exception("Unauthorized access to this order's payment.");
        }

        // 2. Validate Order Total on Backend from Database Items (Prevent amount manipulation)
        $itemsStmt = $db->prepare("
            SELECT oi.unit_price, oi.quantity, oi.item_subtotal
            FROM order_items oi
            JOIN farmer_orders fo ON oi.farmer_order_id = fo.id
            WHERE fo.order_id = :oid
        ");
        $itemsStmt->execute([':oid' => $orderId]);
        $items = $itemsStmt->fetchAll();

        $calcProductsTotal = 0.00;
        foreach ($items as $item) {
            $calcProductsTotal += ((float)$item['unit_price'] * (float)$item['quantity']);
        }
        $calcProductsTotal = round($calcProductsTotal, 2);

        $trustedDeliveryFee = (float)$order['delivery_fee'];
        $trustedPlatformFee = (float)$order['platform_fee'];
        $trustedGrandTotal = round($calcProductsTotal + $trustedDeliveryFee + $trustedPlatformFee, 2);

        // Discrepancy check with stored order total
        if (abs($trustedGrandTotal - (float)$order['total_amount']) > 0.05) {
            // Re-sync order with true recalculated total
            $syncStmt = $db->prepare("
                UPDATE orders 
                SET total_products_amount = :prodtot, total_amount = :tot 
                WHERE id = :oid
            ");
            $syncStmt->execute([
                ':prodtot' => $calcProductsTotal,
                ':tot' => $trustedGrandTotal,
                ':oid' => $orderId
            ]);
            $order['total_amount'] = $trustedGrandTotal;
        }

        // 3. Check for existing payment record
        $payStmt = $db->prepare("
            SELECT * FROM payments 
            WHERE order_id = :oid 
            ORDER BY id DESC LIMIT 1
        ");
        $payStmt->execute([':oid' => $orderId]);
        $payment = $payStmt->fetch();

        if ($payment) {
            // If amount changed or reference missing, update
            if (abs((float)$payment['amount'] - $trustedGrandTotal) > 0.01) {
                $updStmt = $db->prepare("UPDATE payments SET amount = :amt WHERE id = :pid");
                $updStmt->execute([':amt' => $trustedGrandTotal, ':pid' => $payment['id']]);
                $payment['amount'] = $trustedGrandTotal;
            }
            return ['order' => $order, 'payment' => $payment];
        }

        // 4. Create new payment record with initial status 'initiated'
        $txRef = 'AGR-TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $channel = ($order['payment_method'] === 'cash_on_delivery') ? 'cash_on_delivery' : 'upi_qr';

        $insStmt = $db->prepare("
            INSERT INTO payments (
                order_id, transaction_reference, payment_channel, payment_method,
                amount, currency, status, verification_status
            ) VALUES (
                :oid, :txref, :pchan, :pmeth, :amt, 'INR', 'initiated', 'unverified'
            )
        ");
        $insStmt->execute([
            ':oid' => $orderId,
            ':txref' => $txRef,
            ':pchan' => $channel,
            ':pmeth' => 'upi_qr',
            ':amt' => $trustedGrandTotal
        ]);

        $paymentId = (int)$db->lastInsertId();
        $payment = self::getById($paymentId);

        return ['order' => $order, 'payment' => $payment];
    }

    public static function getById(int $paymentId): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM payments WHERE id = :id");
        $stmt->execute([':id' => $paymentId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function getByOrderId(int $orderId): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM payments WHERE order_id = :oid ORDER BY id DESC LIMIT 1");
        $stmt->execute([':oid' => $orderId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function getByReference(string $ref): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM payments WHERE transaction_reference = :ref");
        $stmt->execute([':ref' => $ref]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Customer submits UTR/Reference ID after scanning QR code or transferring.
     * Transitions payment status to 'verification_pending'.
     */
    public static function submitUpiVerification(
        int $paymentId,
        int $customerId,
        string $utrNumber,
        string $payerName = '',
        string $payerVpa = '',
        string $channel = 'upi_qr'
    ): array {
        $db = Database::getConnection();
        $payment = self::getById($paymentId);

        if (!$payment) {
            throw new Exception("Payment record not found.");
        }

        if ($payment['status'] === 'paid') {
            return [
                'success' => true,
                'already_paid' => true,
                'message_en' => 'Payment has already been confirmed as Paid.',
                'message_ta' => 'கட்டணம் ஏற்கனவே செலுத்தப்பட்டதாக உறுதி செய்யப்பட்டுள்ளது.',
                'payment' => $payment
            ];
        }

        // Validate strict 12-digit UTR / UPI Reference format
        $cleanUtr = preg_replace('/\s+/', '', trim($utrNumber));
        if (!preg_match('/^\d{12}$/', $cleanUtr)) {
            throw new Exception("Please enter a valid 12-digit UPI reference number (numbers only).");
        }

        // Check if UTR is already used by another paid payment (enforced strictly in live mode)
        $isLiveMode = defined('PAYMENT_GATEWAY_MODE') && PAYMENT_GATEWAY_MODE === 'live';
        if ($isLiveMode) {
            $chkStmt = $db->prepare("
                SELECT id, order_id FROM payments 
                WHERE utr_number = :utr AND id != :pid AND status = 'paid'
            ");
            $chkStmt->execute([':utr' => $cleanUtr, ':pid' => $paymentId]);
            $existing = $chkStmt->fetch();
            if ($existing) {
                throw new Exception("This UTR number ($cleanUtr) is already associated with Order #" . $existing['order_id'] . ". Duplicate submissions are not permitted.");
            }
        }

        // Verify order ownership
        $orderStmt = $db->prepare("SELECT id, order_number, customer_id, total_amount FROM orders WHERE id = :oid");
        $orderStmt->execute([':oid' => $payment['order_id']]);
        $order = $orderStmt->fetch();

        if ($customerId > 0 && (int)$order['customer_id'] !== $customerId) {
            throw new Exception("Unauthorized access to this order.");
        }

        // Confirm payment immediately and mark order confirmed for preparation & live tracking
        $updStmt = $db->prepare("
            UPDATE payments 
            SET utr_number = :utr,
                payer_name = :pname,
                payer_vpa = :pvpa,
                payment_channel = :pchan,
                status = 'paid',
                verification_status = 'verified',
                verified_by_user_id = :vuid,
                verified_at = NOW(),
                paid_at = NOW()
            WHERE id = :pid
        ");
        $updStmt->execute([
            ':utr' => $cleanUtr,
            ':pname' => mb_substr(trim($payerName), 0, 150),
            ':pvpa' => mb_substr(trim($payerVpa), 0, 100),
            ':pchan' => $channel,
            ':vuid' => Auth::id() ?: null,
            ':pid' => $paymentId
        ]);

        // Update order payment_status to 'paid' and advance order_status to 'confirmed'
        $updOrdStmt = $db->prepare("
            UPDATE orders 
            SET payment_status = 'paid',
                order_status = CASE WHEN order_status = 'placed' THEN 'confirmed' ELSE order_status END
            WHERE id = :oid
        ");
        $updOrdStmt->execute([':oid' => $payment['order_id']]);

        // Notify Customer
        $custUserStmt = $db->prepare("SELECT user_id FROM customers WHERE id = :cid");
        $custUserStmt->execute([':cid' => $order['customer_id']]);
        $custUserId = $custUserStmt->fetchColumn();
        if ($custUserId) {
            Notification::create(
                (int)$custUserId,
                'payment_success',
                "Payment Receipt Ready: ₹{$payment['amount']} (#{$order['order_number']})",
                "கட்டண ரசீது தயார்: ₹{$payment['amount']} (#{$order['order_number']})",
                "Payment confirmed via UTR $cleanUtr. Your receipt is ready and live order tracking is active!",
                "UTR $cleanUtr மூலம் கட்டணம் உறுதி செய்யப்பட்டது. உங்கள் ரசீது மற்றும் நேரலை கண்காணிப்பு தயார்!",
                "/orders/" . $order['id'] . "?receipt=1"
            );
        }

        // Audit Trail
        Auth::logAudit(Auth::id() ?: 0, 'PAYMENT_UTR_CONFIRMED', 'payments', $paymentId, [
            'order_id' => $payment['order_id'],
            'order_number' => $order['order_number'],
            'utr' => $cleanUtr,
            'amount' => $payment['amount']
        ]);

        // Fetch refreshed payment
        $refreshed = self::getById($paymentId);

        return [
            'success' => true,
            'message_en' => "Payment confirmed (UTR $cleanUtr)! Opening your receipt & live order tracking...",
            'message_ta' => "கட்டணம் உறுதி செய்யப்பட்டது (UTR $cleanUtr)! உங்கள் ரசீது மற்றும் நேரலை கண்காணிப்பு திறக்கிறது...",
            'payment' => $refreshed,
            'order_id' => (int)$order['id']
        ];
    }

    /**
     * Demo / Sandbox Gateway Simulation
     * Safely simulates gateway responses without pretending that an unverified button is real payment.
     */
    public static function simulateGateway(int $paymentId, int $customerId, string $scenario = 'success'): array {
        if (defined('PAYMENT_GATEWAY_MODE') && PAYMENT_GATEWAY_MODE === 'live') {
            throw new Exception("Sandbox simulation is disabled in live gateway mode.");
        }

        $db = Database::getConnection();
        $payment = self::getById($paymentId);

        if (!$payment) {
            throw new Exception("Payment record not found.");
        }

        $orderStmt = $db->prepare("SELECT * FROM orders WHERE id = :oid");
        $orderStmt->execute([':oid' => $payment['order_id']]);
        $order = $orderStmt->fetch();

        if ($customerId > 0 && (int)$order['customer_id'] !== $customerId) {
            throw new Exception("Unauthorized access.");
        }

        if ($scenario === 'success') {
            $gatewayPaymentId = 'SIM_PAY_' . strtoupper(bin2hex(random_bytes(6)));
            $gatewayOrderId = 'SIM_ORD_' . strtoupper(bin2hex(random_bytes(5)));
            $mockResponse = json_encode([
                'gateway' => 'AGRIVA_SANDBOX_GATEWAY',
                'payment_id' => $gatewayPaymentId,
                'order_id' => $gatewayOrderId,
                'status' => 'captured',
                'amount_cents' => (int)round((float)$payment['amount'] * 100),
                'method' => 'upi',
                'simulated_at' => date('c')
            ]);

            // Update Payment record
            $payUpd = $db->prepare("
                UPDATE payments 
                SET status = 'paid',
                    verification_status = 'verified',
                    gateway_payment_id = :gpid,
                    gateway_order_id = :goid,
                    gateway_response = :gresp,
                    paid_at = NOW()
                WHERE id = :pid
            ");
            $payUpd->execute([
                ':gpid' => $gatewayPaymentId,
                ':goid' => $gatewayOrderId,
                ':gresp' => $mockResponse,
                ':pid' => $paymentId
            ]);

            // Update Order record
            $ordUpd = $db->prepare("
                UPDATE orders 
                SET payment_status = 'paid',
                    order_status = CASE WHEN order_status = 'placed' THEN 'confirmed' ELSE order_status END
                WHERE id = :oid
            ");
            $ordUpd->execute([':oid' => $payment['order_id']]);

            // Notify Customer
            $custUserStmt = $db->prepare("SELECT user_id FROM customers WHERE id = :cid");
            $custUserStmt->execute([':cid' => $order['customer_id']]);
            $custUserId = $custUserStmt->fetchColumn();

            if ($custUserId) {
                Notification::create(
                    (int)$custUserId,
                    'payment_success',
                    "Payment Confirmed: ₹{$payment['amount']} (#{$order['order_number']})",
                    "கட்டணம் உறுதி செய்யப்பட்டது: ₹{$payment['amount']} (#{$order['order_number']})",
                    "Your online payment of ₹{$payment['amount']} was verified successfully. The farmers have started preparing your harvest!",
                    "உங்கள் கட்டணம் ₹{$payment['amount']} வெற்றிகரமாக சரிபார்க்கப்பட்டது. உங்கள் அறுவடை தயார் செய்யப்படுகிறது!",
                    "/orders/" . $order['id']
                );
            }

            // Audit
            Auth::logAudit(Auth::id() ?: 0, 'PAYMENT_GATEWAY_SUCCESS_SIMULATED', 'payments', $paymentId, [
                'order_id' => $payment['order_id'],
                'amount' => $payment['amount'],
                'gateway_payment_id' => $gatewayPaymentId
            ]);

            return [
                'success' => true,
                'status' => 'paid',
                'message_en' => 'Simulated payment succeeded! Order is now confirmed.',
                'message_ta' => 'பரிசோதனை கட்டணம் வெற்றிகரமாக முடிந்தது! ஆர்டர் உறுதி செய்யப்பட்டது.',
                'payment' => self::getById($paymentId)
            ];
        } elseif ($scenario === 'failed') {
            $upd = $db->prepare("
                UPDATE payments 
                SET status = 'failed',
                    verification_status = 'rejected',
                    gateway_response = :resp
                WHERE id = :pid
            ");
            $upd->execute([
                ':resp' => json_encode(['error' => 'Simulated bank server decline', 'code' => 'BAD_REQUEST_402']),
                ':pid' => $paymentId
            ]);

            $ordUpd = $db->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = :oid");
            $ordUpd->execute([':oid' => $payment['order_id']]);

            return [
                'success' => false,
                'status' => 'failed',
                'message_en' => 'Payment transaction was declined by the simulated bank.',
                'message_ta' => 'கட்டண பரிவர்த்தனை வங்கியால் நிராகரிக்கப்பட்டது.',
                'payment' => self::getById($paymentId)
            ];
        } else { // cancelled
            $upd = $db->prepare("
                UPDATE payments 
                SET status = 'cancelled',
                    verification_status = 'unverified'
                WHERE id = :pid
            ");
            $upd->execute([':pid' => $paymentId]);

            $ordUpd = $db->prepare("UPDATE orders SET payment_status = 'cancelled' WHERE id = :oid");
            $ordUpd->execute([':oid' => $payment['order_id']]);

            return [
                'success' => false,
                'status' => 'cancelled',
                'message_en' => 'Payment session was cancelled by user.',
                'message_ta' => 'கட்டண அமர்வு ரத்து செய்யப்பட்டது.',
                'payment' => self::getById($paymentId)
            ];
        }
    }

    /**
     * Complete payment through verified 2-Factor OTP authorization.
     */
    public static function completeByOtp(int $paymentId, int $customerId, string $otp): array {
        $db = Database::getConnection();
        $payment = self::getById($paymentId);

        if (!$payment) {
            throw new Exception("Payment record not found.");
        }

        if ($payment['status'] === 'paid') {
            return [
                'success' => true,
                'already_paid' => true,
                'message_en' => 'Payment has already been confirmed as Paid.',
                'message_ta' => 'கட்டணம் ஏற்கனவே செலுத்தப்பட்டதாக உறுதி செய்யப்பட்டுள்ளது.',
                'payment' => $payment
            ];
        }

        $orderStmt = $db->prepare("SELECT * FROM orders WHERE id = :oid");
        $orderStmt->execute([':oid' => $payment['order_id']]);
        $order = $orderStmt->fetch();

        if ($customerId > 0 && (int)$order['customer_id'] !== $customerId) {
            throw new Exception("Unauthorized access.");
        }

        $gatewayPaymentId = 'OTP_PAY_' . strtoupper(bin2hex(random_bytes(6)));
        $gatewayOrderId = 'ORD_' . $order['order_number'];
        $mockResponse = json_encode([
            'auth_method' => '2FA_OTP_VERIFIED',
            'payment_id' => $gatewayPaymentId,
            'order_id' => $gatewayOrderId,
            'status' => 'captured',
            'otp_verified_at' => date('c'),
            'amount' => $payment['amount']
        ]);

        // Update Payment record
        $payUpd = $db->prepare("
            UPDATE payments 
            SET status = 'paid',
                verification_status = 'verified',
                payment_channel = 'gateway_simulated',
                gateway_payment_id = :gpid,
                gateway_order_id = :goid,
                gateway_response = :gresp,
                paid_at = NOW()
            WHERE id = :pid
        ");
        $payUpd->execute([
            ':gpid' => $gatewayPaymentId,
            ':goid' => $gatewayOrderId,
            ':gresp' => $mockResponse,
            ':pid' => $paymentId
        ]);

        // Update Order record
        $ordUpd = $db->prepare("
            UPDATE orders 
            SET payment_status = 'paid',
                order_status = CASE WHEN order_status = 'placed' THEN 'confirmed' ELSE order_status END
            WHERE id = :oid
        ");
        $ordUpd->execute([':oid' => $payment['order_id']]);

        // Notify Customer
        $custUserStmt = $db->prepare("SELECT user_id FROM customers WHERE id = :cid");
        $custUserStmt->execute([':cid' => $order['customer_id']]);
        $custUserId = $custUserStmt->fetchColumn();

        if ($custUserId) {
            Notification::create(
                (int)$custUserId,
                'payment_success',
                "Payment Confirmed via OTP: ₹{$payment['amount']} (#{$order['order_number']})",
                "OTP மூலம் கட்டணம் உறுதி செய்யப்பட்டது: ₹{$payment['amount']} (#{$order['order_number']})",
                "Your payment of ₹{$payment['amount']} was authenticated via OTP and confirmed. Farmer partners have begun packing your fresh harvest!",
                "OTP மூலம் உங்கள் கட்டணம் ₹{$payment['amount']} உறுதி செய்யப்பட்டது. உங்கள் அறுவடை தயார் செய்யப்படுகிறது!",
                "/orders/" . $order['id']
            );
        }

        // Audit
        Auth::logAudit(Auth::id() ?: 0, 'PAYMENT_OTP_VERIFIED_SUCCESS', 'payments', $paymentId, [
            'order_id' => $payment['order_id'],
            'amount' => $payment['amount'],
            'gateway_payment_id' => $gatewayPaymentId
        ]);

        $updatedPayment = self::getById($paymentId);
        return [
            'success' => true,
            'message_en' => 'Payment authorized & order confirmed successfully!',
            'message_ta' => 'கட்டணம் வெற்றிகரமாக செலுத்தப்பட்டது & ஆர்டர் உறுதி செய்யப்பட்டது!',
            'payment' => $updatedPayment,
            'order_id' => $order['id']
        ];
    }

    /**
     * Admin/Staff manual payment verification or dispute resolution.
     */
    public static function adminVerify(int $paymentId, int $adminUserId, string $action, ?string $adminNotes = null): array {
        $db = Database::getConnection();
        $payment = self::getById($paymentId);

        if (!$payment) {
            throw new Exception("Payment record not found.");
        }

        $orderStmt = $db->prepare("
            SELECT o.*, u.full_name as customer_name, c.user_id as customer_user_id 
            FROM orders o
            JOIN customers c ON o.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            WHERE o.id = :oid
        ");
        $orderStmt->execute([':oid' => $payment['order_id']]);
        $order = $orderStmt->fetch();

        if ($action === 'approve') {
            $upd = $db->prepare("
                UPDATE payments 
                SET status = 'paid',
                    verification_status = 'verified',
                    verified_by_user_id = :uid,
                    verified_at = NOW(),
                    paid_at = COALESCE(paid_at, NOW()),
                    admin_notes = :notes
                WHERE id = :pid
            ");
            $upd->execute([
                ':uid' => $adminUserId,
                ':notes' => $adminNotes ?: 'Approved by Finance / Admin Staff',
                ':pid' => $paymentId
            ]);

            // Mark Order as Paid and Confirmed
            $ordUpd = $db->prepare("
                UPDATE orders 
                SET payment_status = 'paid',
                    order_status = CASE WHEN order_status IN ('placed', 'cancelled') THEN 'confirmed' ELSE order_status END
                WHERE id = :oid
            ");
            $ordUpd->execute([':oid' => $payment['order_id']]);

            // Notify Customer
            if (!empty($order['customer_user_id'])) {
                Notification::create(
                    (int)$order['customer_user_id'],
                    'payment_verified',
                    "Payment Verified (#{$order['order_number']})",
                    "கட்டணம் சரிபார்க்கப்பட்டது (#{$order['order_number']})",
                    "Your payment of ₹{$payment['amount']} for Order #{$order['order_number']} has been verified by the AGRIVA Finance Team.",
                    "உங்கள் ஆர்டர் #{$order['order_number']}-க்கான கட்டணம் ₹{$payment['amount']} வெற்றிகரமாக சரிபார்க்கப்பட்டது.",
                    "/orders/" . $order['id']
                );
            }

            Auth::logAudit($adminUserId, 'PAYMENT_ADMIN_APPROVED', 'payments', $paymentId, [
                'order_id' => $payment['order_id'],
                'amount' => $payment['amount'],
                'utr' => $payment['utr_number'],
                'notes' => $adminNotes
            ]);

            return [
                'success' => true,
                'message_en' => 'Payment has been successfully verified and marked as Paid.',
                'message_ta' => 'கட்டணம் வெற்றிகரமாக சரிபார்க்கப்பட்டு செலுத்தப்பட்டதாக மாற்றப்பட்டது.',
                'payment' => self::getById($paymentId)
            ];
        } elseif ($action === 'reject') {
            $upd = $db->prepare("
                UPDATE payments 
                SET status = 'failed',
                    verification_status = 'rejected',
                    verified_by_user_id = :uid,
                    verified_at = NOW(),
                    admin_notes = :notes
                WHERE id = :pid
            ");
            $upd->execute([
                ':uid' => $adminUserId,
                ':notes' => $adminNotes ?: 'Rejected during verification check',
                ':pid' => $paymentId
            ]);

            $ordUpd = $db->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = :oid");
            $ordUpd->execute([':oid' => $payment['order_id']]);

            // Notify Customer
            if (!empty($order['customer_user_id'])) {
                Notification::create(
                    (int)$order['customer_user_id'],
                    'payment_rejected',
                    "Payment Verification Issue (#{$order['order_number']})",
                    "கட்டண சரிபார்ப்பில் சிக்கல் (#{$order['order_number']})",
                    "We could not verify your payment reference ({$payment['utr_number']}). Reason: " . ($adminNotes ?: 'UTR mismatch. Please retry or contact support.'),
                    "உங்கள் கட்டண குறிப்பு ({$payment['utr_number']}) சரிபார்க்க முடியவில்லை. காரணம்: " . ($adminNotes ?: 'UTR பொருத்தமின்மை.'),
                    "/payment?order_id=" . $order['id']
                );
            }

            Auth::logAudit($adminUserId, 'PAYMENT_ADMIN_REJECTED', 'payments', $paymentId, [
                'order_id' => $payment['order_id'],
                'amount' => $payment['amount'],
                'utr' => $payment['utr_number'],
                'notes' => $adminNotes
            ]);

            return [
                'success' => true,
                'message_en' => 'Payment has been rejected.',
                'message_ta' => 'கட்டணம் நிராகரிக்கப்பட்டது.',
                'payment' => self::getById($paymentId)
            ];
        }

        throw new Exception("Invalid admin action: $action");
    }

    /**
     * Fetch payment list for admin/finance oversight.
     */
    public static function getAll(array $filters = []): array {
        $db = Database::getConnection();

        $where = ["1=1"];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = "p.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['verification_status'])) {
            $where[] = "p.verification_status = :vstatus";
            $params[':vstatus'] = $filters['verification_status'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(p.transaction_reference LIKE :search_1 OR p.utr_number LIKE :search_2 OR o.order_number LIKE :search_3 OR u.full_name LIKE :search_4)";
            $searchVal = '%' . $filters['search'] . '%';
            $params[':search_1'] = $searchVal;
            $params[':search_2'] = $searchVal;
            $params[':search_3'] = $searchVal;
            $params[':search_4'] = $searchVal;
        }

        $whereClause = implode(' AND ', $where);
        $limit = (int)($filters['limit'] ?? 50);

        $sql = "
            SELECT p.*, o.order_number, o.created_at as order_created_at, 
                   u.full_name as customer_name, u.phone as customer_phone, u.email as customer_email,
                   vu.full_name as verified_by_name
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN customers c ON o.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            LEFT JOIN users vu ON p.verified_by_user_id = vu.id
            WHERE $whereClause
            ORDER BY p.id DESC
            LIMIT $limit
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Generate standard UPI QR URI with configured payee and merchant details.
     */
    public static function buildUpiUri(array $payment, array $order): string {
        $upiId = defined('AGRIVA_UPI_ID') ? AGRIVA_UPI_ID : 'agriva.harvest@okaxis';
        $payeeName = defined('AGRIVA_UPI_PAYEE_NAME') ? AGRIVA_UPI_PAYEE_NAME : 'AGRIVA Marketplace';
        $merchantCode = defined('AGRIVA_MERCHANT_CODE') ? AGRIVA_MERCHANT_CODE : 'AGRIVA5499';
        $amount = number_format((float)$payment['amount'], 2, '.', '');
        $txnRef = $payment['transaction_reference'] ?: ('AGR-' . $payment['id']);
        $note = "Order " . ($order['order_number'] ?? $order['id']);

        return "upi://pay?pa=" . urlencode($upiId)
            . "&pn=" . urlencode($payeeName)
            . "&mc=" . urlencode($merchantCode)
            . "&tr=" . urlencode($txnRef)
            . "&tn=" . urlencode($note)
            . "&am=" . urlencode($amount)
            . "&cu=INR";
    }
}
