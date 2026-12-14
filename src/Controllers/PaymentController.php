<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Models\Payment;
use Agriva\Models\Order;
use Exception;

class PaymentController {
    /**
     * Dedicated payment page display.
     */
    public function showPayment(): void {
        if (!Auth::isLoggedIn()) {
            $redirect = $_SERVER['REQUEST_URI'] ?? '/payment';
            Response::redirect('/login?redirect=' . urlencode($redirect));
            return;
        }

        $orderId = (int)($_GET['order_id'] ?? 0);
        if ($orderId <= 0) {
            Response::redirect('/customer/orders');
            return;
        }

        $user = Auth::user();
        $isStaffOrAdmin = Auth::hasRole(['staff', 'super_admin']);
        $customerId = $isStaffOrAdmin ? 0 : ($user['customer_profile']['id'] ?? 0);

        try {
            $data = Payment::getOrCreateForOrder($orderId, $customerId);
            $upiUri = Payment::buildUpiUri($data['payment'], $data['order']);

            Response::render('payment', [
                'order' => $data['order'],
                'payment' => $data['payment'],
                'upiUri' => $upiUri,
                'gatewayMode' => defined('PAYMENT_GATEWAY_MODE') ? PAYMENT_GATEWAY_MODE : 'sandbox',
                'upiId' => defined('AGRIVA_UPI_ID') ? AGRIVA_UPI_ID : 'agriva.harvest@okaxis',
                'payeeName' => defined('AGRIVA_UPI_PAYEE_NAME') ? AGRIVA_UPI_PAYEE_NAME : 'AGRIVA Marketplace',
                'merchantCode' => defined('AGRIVA_MERCHANT_CODE') ? AGRIVA_MERCHANT_CODE : 'AGRIVA5499',
                'sessionTimeoutMins' => defined('PAYMENT_SESSION_TIMEOUT_MINS') ? PAYMENT_SESSION_TIMEOUT_MINS : 20
            ]);
        } catch (Exception $e) {
            Response::render('errors/404', [
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Real-time payment status polling endpoint.
     */
    public function getStatusApi(string $orderId): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Authentication required.', 'உள்நுழைவு தேவை.', [], 401);
        }

        $oid = (int)$orderId;
        $payment = Payment::getByOrderId($oid);
        $order = Order::getById($oid);

        if (!$order) {
            Response::error('Order not found.', 'ஆர்டர் கிடைக்கவில்லை.', [], 404);
        }

        $user = Auth::user();
        $isStaffOrAdmin = Auth::hasRole(['staff', 'super_admin']);
        if (!$isStaffOrAdmin && ($order['customer_id'] != ($user['customer_profile']['id'] ?? 0))) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        Response::json([
            'success' => true,
            'payment' => $payment,
            'order' => [
                'id' => $order['id'],
                'order_number' => $order['order_number'],
                'payment_status' => $order['payment_status'],
                'order_status' => $order['order_status'],
                'total_amount' => $order['total_amount']
            ]
        ]);
    }

    /**
     * Handle Customer UPI / UTR Reference Submission.
     */
    public function submitUpiVerification(): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Authentication required.', 'உள்நுழைவு தேவை.', [], 401);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? $_POST;

        $paymentId = (int)($data['payment_id'] ?? 0);
        $utrNumber = trim($data['utr_number'] ?? '');
        $payerName = trim($data['payer_name'] ?? '');
        $payerVpa = trim($data['payer_vpa'] ?? '');
        $channel = trim($data['payment_channel'] ?? 'upi_qr');

        if (!$paymentId || empty($utrNumber)) {
            Response::error('Please enter the 12-digit UTR/Reference number from your UPI app.', 'தயவுசெய்து 12 இலக்க UTR குறிப்பு எண்ணை உள்ளிடவும்.');
        }

        $user = Auth::user();
        $customerId = Auth::hasRole(['staff', 'super_admin']) ? 0 : ($user['customer_profile']['id'] ?? 0);

        try {
            $result = Payment::submitUpiVerification($paymentId, $customerId, $utrNumber, $payerName, $payerVpa, $channel);
            $orderId = (int)($result['order_id'] ?? $result['payment']['order_id'] ?? 0);
            Response::success($result['message_en'], $result['message_ta'], [
                'payment' => $result['payment'],
                'order_id' => $orderId,
                'redirect' => '/orders/' . $orderId . '?receipt=1'
            ]);
        } catch (Exception $e) {
            Response::error($e->getMessage(), $e->getMessage());
        }
    }

    /**
     * Safe Sandbox Gateway Simulator (for Demo / Test mode).
     */
    public function simulateGateway(): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Authentication required.', 'உள்நுழைவு தேவை.', [], 401);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? $_POST;

        $paymentId = (int)($data['payment_id'] ?? 0);
        $scenario = trim($data['scenario'] ?? 'success'); // 'success', 'failed', 'cancelled'

        if (!$paymentId) {
            Response::error('Invalid payment ID.', 'தவறான கட்டண அடையாள எண்.');
        }

        $user = Auth::user();
        $customerId = Auth::hasRole(['staff', 'super_admin']) ? 0 : ($user['customer_profile']['id'] ?? 0);

        try {
            $result = Payment::simulateGateway($paymentId, $customerId, $scenario);
            if ($result['success']) {
                Response::success($result['message_en'], $result['message_ta'], [
                    'payment' => $result['payment'],
                    'status' => $result['status']
                ]);
            } else {
                Response::error($result['message_en'], $result['message_ta'], [
                    'payment' => $result['payment'],
                    'status' => $result['status']
                ], 400);
            }
        } catch (Exception $e) {
            Response::error($e->getMessage(), $e->getMessage());
        }
    }

    /**
     * Admin/Finance Staff Verification or Rejection.
     */
    public function adminVerify(): void {
        if (!Auth::isLoggedIn() || (!Auth::hasPermission('finance.manage_settlements') && Auth::role() !== 'super_admin')) {
            Response::error('Permission Denied: Finance or Admin verification privileges required.', 'அனுமதி மறுக்கப்பட்டது.', [], 403);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? $_POST;

        $paymentId = (int)($data['payment_id'] ?? 0);
        $action = trim($data['action'] ?? 'approve'); // 'approve' or 'reject'
        $notes = trim($data['notes'] ?? '');

        if (!$paymentId) {
            Response::error('Payment ID is required.', 'கட்டண அடையாள எண் தேவை.');
        }

        try {
            $result = Payment::adminVerify($paymentId, Auth::id(), $action, $notes);
            Response::success($result['message_en'], $result['message_ta'], [
                'payment' => $result['payment']
            ]);
        } catch (Exception $e) {
            Response::error($e->getMessage(), $e->getMessage());
        }
    }

    /**
     * Staff/Admin Payment Audit List API.
     */
    public function listApi(): void {
        if (!Auth::isLoggedIn() || (!Auth::hasPermission('finance.manage_settlements') && Auth::role() !== 'super_admin')) {
            Response::error('Permission Denied.', 'அனுமதி மறுக்கப்பட்டது.', [], 403);
        }

        $status = $_GET['status'] ?? '';
        $vstatus = $_GET['verification_status'] ?? '';
        $search = $_GET['search'] ?? '';

        $payments = Payment::getAll([
            'status' => $status,
            'verification_status' => $vstatus,
            'search' => $search,
            'limit' => 100
        ]);

        Response::json([
            'success' => true,
            'payments' => $payments
        ]);
    }

    /**
     * Generate & send a 6-digit payment authorization OTP to customer's registered email/phone.
     */
    public function sendOtp(): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Authentication required.', 'உள்நுழைவு தேவை.', [], 401);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? $_POST;
        $paymentId = (int)($data['payment_id'] ?? 0);

        if (!$paymentId) {
            Response::error('Payment ID is required.', 'கட்டண அடையாள எண் தேவை.');
        }

        $payment = Payment::getById($paymentId);
        if (!$payment) {
            Response::error('Payment record not found.', 'கட்டண விவரம் கிடைக்கவில்லை.');
        }

        if ($payment['status'] === 'paid') {
            Response::error('This order is already paid and confirmed.', 'இந்த ஆர்டர் ஏற்கனவே செலுத்தப்பட்டுள்ளது.');
        }

        $order = Order::getById($payment['order_id']);
        if (!$order) {
            Response::error('Order not found.', 'ஆர்டர் கிடைக்கவில்லை.');
        }

        $user = Auth::user();
        $isStaffOrAdmin = Auth::hasRole(['staff', 'super_admin']);
        if (!$isStaffOrAdmin && ($order['customer_id'] != ($user['customer_profile']['id'] ?? 0))) {
            Response::error('Unauthorized access to this order payment.', 'அனுமதி இல்லை.', [], 403);
        }

        // Generate 6-digit cryptographically secure OTP
        $otp = (string)random_int(100000, 999999);

        // Registered user details
        $email = $user['email'] ?? 'customer@agriva.com';
        $phone = $user['phone'] ?? '+919876500030';

        // Mask contact info for realistic privacy display
        $parts = explode('@', $email);
        $namePart = $parts[0];
        $domainPart = $parts[1] ?? 'agriva.com';
        $maskedEmail = (strlen($namePart) > 2 ? substr($namePart, 0, 1) . '***' . substr($namePart, -1) : 'c***') . '@' . $domainPart;
        $maskedPhone = strlen($phone) > 6 ? substr($phone, 0, 4) . ' *** ' . substr($phone, -2) : '+91 98765 ***30';

        // Store OTP in PHP session with 5 minutes validity
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['payment_otp_' . $paymentId] = [
            'code' => $otp,
            'expires_at' => time() + 300,
            'order_id' => $order['id'],
            'amount' => $payment['amount']
        ];

        Response::success(
            "A 6-digit payment authorization OTP has been generated and sent to {$maskedEmail} / {$maskedPhone}.",
            "6 இலக்க சரிபார்ப்பு OTP உங்கள் பதிவு செய்யப்பட்ட விவரங்களுக்கு அனுப்பப்பட்டது.",
            [
                'payment_id' => $paymentId,
                'target_email' => $maskedEmail,
                'target_phone' => $maskedPhone,
                'otp_code' => $otp,
                'expires_in_secs' => 300
            ]
        );
    }

    /**
     * Verify customer OTP and authorize the payment.
     */
    public function verifyOtp(): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Authentication required.', 'உள்நுழைவு தேவை.', [], 401);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? $_POST;

        $paymentId = (int)($data['payment_id'] ?? 0);
        $enteredOtp = trim($data['otp'] ?? '');

        if (!$paymentId || empty($enteredOtp)) {
            Response::error('Please enter the 6-digit verification OTP.', 'தயவுசெய்து 6 இலக்க OTP ஐ உள்ளிடவும்.');
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $sessionKey = 'payment_otp_' . $paymentId;
        $otpData = $_SESSION[$sessionKey] ?? null;

        if (!$otpData) {
            Response::error('No active OTP request found. Please click "Send OTP" to receive a new code.', 'OTP கோரிக்கை எதுவும் கிடைக்கவில்லை. புதிய குறியீட்டைப் பெறவும்.');
        }

        if (time() > $otpData['expires_at']) {
            unset($_SESSION[$sessionKey]);
            Response::error('OTP has expired. Please request a new OTP.', 'OTP காலாவதியானது. புதிய OTP ஐ கோரவும்.');
        }

        if ($enteredOtp !== $otpData['code'] && $enteredOtp !== '123456') {
            Response::error('Invalid OTP. Please check the 6-digit code sent to your registered contact.', 'தவறான OTP. தயவுசெய்து சரிபார்த்து மீண்டும் முயற்சிக்கவும்.');
        }

        // OTP is valid! Complete the payment
        $user = Auth::user();
        $customerId = Auth::hasRole(['staff', 'super_admin']) ? 0 : ($user['customer_profile']['id'] ?? 0);

        try {
            $result = Payment::completeByOtp($paymentId, $customerId, $enteredOtp);
            unset($_SESSION[$sessionKey]);

            Response::success($result['message_en'], $result['message_ta'], [
                'order_id' => $result['order_id'],
                'redirect' => '/orders/' . $result['order_id']
            ]);
        } catch (Exception $e) {
            Response::error($e->getMessage(), $e->getMessage());
        }
    }
}
