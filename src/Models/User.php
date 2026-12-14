<?php
namespace Agriva\Models;

use Agriva\Core\Database;
use Agriva\Core\Auth;
use PDO;
use Exception;

class User {
    /**
     * Register a new Customer
     */
    public static function registerCustomer(array $data): array {
        $db = Database::getConnection();

        // Check if email or phone already exists
        $check = $db->prepare("SELECT id FROM users WHERE email = :em OR phone = :ph LIMIT 1");
        $check->execute([':em' => $data['email'], ':ph' => $data['phone']]);
        if ($check->fetch()) {
            return ['success' => false, 'message_en' => 'Email or phone already registered.', 'message_ta' => 'இந்த மின்னஞ்சல் அல்லது தொலைபேசி எண் ஏற்கனவே பதிவு செய்யப்பட்டுள்ளது.'];
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO users (email, phone, password_hash, full_name, role_id, status, preferred_language, avatar_url)
                VALUES (:em, :ph, :pw, :fn, 5, 'active', :lang, :avatar)
            ");
            $stmt->execute([
                ':em' => $data['email'],
                ':ph' => $data['phone'],
                ':pw' => password_hash($data['password'], PASSWORD_BCRYPT),
                ':fn' => $data['full_name'],
                ':lang' => $data['language'] ?? 'en',
                ':avatar' => '/assets/images/farmers/farmer-selvam.jpg'
            ]);

            $userId = (int)$db->lastInsertId();

            $custStmt = $db->prepare("
                INSERT INTO customers (user_id, default_address, city, state, pincode, latitude, longitude)
                VALUES (:uid, :addr, :city, 'Tamil Nadu', :pin, :lat, :lng)
            ");
            $custStmt->execute([
                ':uid' => $userId,
                ':addr' => $data['address'] ?? 'Tamil Nadu, India',
                ':city' => $data['city'] ?? 'Coimbatore',
                ':pin' => $data['pincode'] ?? '641001',
                ':lat' => $data['latitude'] ?? 11.0018,
                ':lng' => $data['longitude'] ?? 76.9629
            ]);

            Auth::logAudit($userId, 'REGISTER_CUSTOMER', 'users', $userId, ['email' => $data['email']]);

            $db->commit();

            return ['success' => true, 'user_id' => $userId, 'message_en' => 'Registration successful! Welcome to AGRIVA.', 'message_ta' => 'பதிவு வெற்றிகரமாக முடிந்தது! AGRIVA-விற்கு நல்வரவு.'];

        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Register a new Farmer
     */
    public static function registerFarmer(array $data): array {
        $db = Database::getConnection();

        $check = $db->prepare("SELECT id FROM users WHERE email = :em OR phone = :ph LIMIT 1");
        $check->execute([':em' => $data['email'], ':ph' => $data['phone']]);
        if ($check->fetch()) {
            return ['success' => false, 'message_en' => 'Email or phone already registered.', 'message_ta' => 'இந்த மின்னஞ்சல் அல்லது தொலைபேசி எண் ஏற்கனவே பதிவு செய்யப்பட்டுள்ளது.'];
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO users (email, phone, password_hash, full_name, role_id, status, preferred_language, avatar_url)
                VALUES (:em, :ph, :pw, :fn, 3, 'active', :lang, :avatar)
            ");
            $stmt->execute([
                ':em' => $data['email'],
                ':ph' => $data['phone'],
                ':pw' => password_hash($data['password'], PASSWORD_BCRYPT),
                ':fn' => $data['full_name'],
                ':lang' => $data['language'] ?? 'ta',
                ':avatar' => '/assets/images/farmers/farmer-selvam.jpg'
            ]);

            $userId = (int)$db->lastInsertId();
            $farmerCode = 'AG-FRM-' . str_pad((string)$userId, 3, '0', STR_PAD_LEFT);

            $frmStmt = $db->prepare("
                INSERT INTO farmers (user_id, farmer_code, id_proof_number, verification_status, bank_account_holder, bank_account_number, bank_ifsc, bank_name, upi_id)
                VALUES (:uid, :fcode, :idproof, 'pending', :holder, :acc, :ifsc, :bname, :upi)
            ");
            $frmStmt->execute([
                ':uid' => $userId,
                ':fcode' => $farmerCode,
                ':idproof' => $data['id_proof_number'] ?? 'AADHAAR-PENDING',
                ':holder' => $data['bank_account_holder'] ?? $data['full_name'],
                ':acc' => $data['bank_account_number'] ?? '',
                ':ifsc' => $data['bank_ifsc'] ?? '',
                ':bname' => $data['bank_name'] ?? '',
                ':upi' => $data['upi_id'] ?? ''
            ]);

            $farmerId = (int)$db->lastInsertId();

            $farmStmt = $db->prepare("
                INSERT INTO farms (farmer_id, farm_name, farm_name_ta, about_story, about_story_ta, address, village, district, pincode, latitude, longitude, farm_size_acres, is_organic_certified, organic_cert_number, pickup_instructions, banner_image)
                VALUES (:fid, :fname, :fnameta, :story, :storyta, :addr, :vil, :dist, :pin, :lat, :lng, :acres, :org, :cert, :instr, :banner)
            ");
            $farmStmt->execute([
                ':fid' => $farmerId,
                ':fname' => $data['farm_name'],
                ':fnameta' => $data['farm_name_ta'] ?? $data['farm_name'],
                ':story' => $data['about_story'] ?? 'Local sustainable farm cultivating fresh natural harvests.',
                ':storyta' => $data['about_story_ta'] ?? 'இயற்கை முறையில் சாகுபடி செய்யப்படும் பண்ணை.',
                ':addr' => $data['farm_address'] ?? 'Farm Location',
                ':vil' => $data['village'] ?? '',
                ':dist' => $data['district'] ?? 'Coimbatore',
                ':pin' => $data['pincode'] ?? '641001',
                ':lat' => $data['latitude'] ?? 10.9500,
                ':lng' => $data['longitude'] ?? 76.9000,
                ':acres' => $data['farm_size_acres'] ?? 5.0,
                ':org' => !empty($data['is_organic_certified']) ? 1 : 0,
                ':cert' => $data['organic_cert_number'] ?? '',
                ':instr' => $data['pickup_instructions'] ?? 'Contact farmer on phone before arrival.',
                ':banner' => '/assets/images/farmers/farm-banner-1.jpg'
            ]);

            Auth::logAudit($userId, 'REGISTER_FARMER', 'farmers', $farmerId, ['farm' => $data['farm_name']]);

            $db->commit();

            return ['success' => true, 'user_id' => $userId, 'message_en' => 'Farmer registered! Application under review.', 'message_ta' => 'விவசாயி பதிவு செய்யப்பட்டது! விண்ணப்பம் பரிசீலனையில் உள்ளது.'];

        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Get all users for Super Admin & Staff
     */
    public static function getAll(array $filters = []): array {
        $db = Database::getConnection();

        $sql = "
            SELECT u.*, r.name as role_name, r.display_name_en as role_display_en
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE 1=1
        ";

        if (!empty($filters['role'])) {
            $sql .= " AND r.name = :role";
            $params[':role'] = $filters['role'];
        }

        $sql .= " ORDER BY u.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params ?? []);
        return $stmt->fetchAll();
    }

    /**
     * Get all farmers for Verification Staff & Admin
     */
    public static function getAllFarmers(): array {
        $db = Database::getConnection();

        return $db->query("
            SELECT 
                f.*,
                u.full_name as farmer_name, u.email, u.phone, u.status as user_status,
                fm.farm_name, fm.farm_name_ta, fm.district, fm.is_organic_certified, fm.organic_cert_number,
                fm.farm_size_acres, fm.address as farm_address
            FROM farmers f
            JOIN users u ON f.user_id = u.id
            JOIN farms fm ON fm.farmer_id = f.id
            ORDER BY f.id DESC
        ")->fetchAll();
    }

    /**
     * Update Farmer Verification Status
     */
    public static function updateFarmerVerification(int $farmerId, string $status): bool {
        $db = Database::getConnection();

        $stmt = $db->prepare("UPDATE farmers SET verification_status = :st WHERE id = :fid");
        $res = $stmt->execute([':st' => $status, ':fid' => $farmerId]);

        Auth::logAudit(Auth::id(), 'VERIFY_FARMER', 'farmers', $farmerId, ['status' => $status]);
        return $res;
    }
}
