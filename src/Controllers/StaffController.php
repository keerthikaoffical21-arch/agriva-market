<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Core\Database;
use Agriva\Models\User;
use Agriva\Models\Settlement;
use Agriva\Models\Delivery;
use Agriva\Models\Payment;

class StaffController {
    public function dashboard(): void {
        $user = Auth::user();
        $db = Database::getConnection();

        $farmers = User::getAllFarmers();
        $settlements = Settlement::getAll();
        $payments = Payment::getAll(['limit' => 50]);
        $recentOrders = $db->query("SELECT o.*, u.full_name as customer_name FROM orders o JOIN customers c ON o.customer_id = c.id JOIN users u ON c.user_id = u.id ORDER BY o.id DESC LIMIT 15")->fetchAll();
        $activeDeliveries = $db->query("SELECT d.*, o.order_number, u.full_name as customer_name, du.full_name as partner_name FROM deliveries d JOIN orders o ON d.order_id = o.id JOIN customers c ON o.customer_id = c.id JOIN users u ON c.user_id = u.id LEFT JOIN delivery_partners dp ON d.delivery_partner_id = dp.id LEFT JOIN users du ON dp.user_id = du.id WHERE d.delivery_status != 'delivered' ORDER BY d.id DESC")->fetchAll();
        $deliveryPartners = $db->query("SELECT dp.*, u.full_name, u.phone, u.status FROM delivery_partners dp JOIN users u ON dp.user_id = u.id ORDER BY dp.is_online DESC, dp.id DESC")->fetchAll();

        Response::render('staff/dashboard', [
            'staff' => $user['staff_profile'] ?? [],
            'permissions' => $user['permissions'] ?? [],
            'farmers' => $farmers,
            'settlements' => $settlements,
            'payments' => $payments,
            'recentOrders' => $recentOrders,
            'activeDeliveries' => $activeDeliveries,
            'deliveryPartners' => $deliveryPartners
        ]);
    }

    public function verifyFarmer(): void {
        if (!Auth::hasPermission('verify.farmers') && Auth::role() !== 'super_admin') {
            Response::error('Permission Denied: verify.farmers required.', 'அனுமதி மறுக்கப்பட்டது.', [], 403);
        }

        $farmerId = (int)($_POST['farmer_id'] ?? 0);
        $status = $_POST['status'] ?? 'verified'; // 'verified' or 'rejected'

        User::updateFarmerVerification($farmerId, $status);
        Response::success("Farmer status updated to '$status'!", 'விவசாயி நிலை புதுப்பிக்கப்பட்டது!');
    }

    public function processSettlement(): void {
        if (!Auth::hasPermission('finance.manage_settlements') && Auth::role() !== 'super_admin') {
            Response::error('Permission Denied: finance.manage_settlements required.', 'அனுமதி மறுக்கப்பட்டது.', [], 403);
        }

        $settlementId = (int)($_POST['settlement_id'] ?? 0);
        $reference = trim($_POST['reference'] ?? ('PAY_' . strtoupper(bin2hex(random_bytes(4)))));
        $notes = trim($_POST['notes'] ?? 'Processed by Finance Staff');

        Settlement::processPayout($settlementId, $reference, $notes);
        Response::success('Farmer settlement payout processed successfully!', 'விவசாயி பணத்தீர்வு வெற்றிகரமாக செலுத்தப்பட்டது!');
    }

    public function manualDispatch(): void {
        if (!Auth::hasPermission('delivery.manual_dispatch') && Auth::role() !== 'super_admin') {
            Response::error('Permission Denied: delivery.manual_dispatch required.', 'அனுமதி மறுக்கப்பட்டது.', [], 403);
        }

        $deliveryId = (int)($_POST['delivery_id'] ?? 0);
        $partnerId = (int)($_POST['partner_id'] ?? 0);

        $db = Database::getConnection();
        $db->prepare("UPDATE deliveries SET delivery_partner_id = :pid, delivery_status = 'assigned', assigned_at = NOW() WHERE id = :did")->execute([':pid' => $partnerId, ':did' => $deliveryId]);

        Response::success('Delivery manually assigned to partner!', 'டெலிவரி கூட்டாளருக்கு வெற்றிகரமாக ஒதுக்கப்பட்டது!');
    }
}
