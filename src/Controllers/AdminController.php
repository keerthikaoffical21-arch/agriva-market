<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Mailer;
use Agriva\Core\Response;
use Agriva\Core\Database;
use Agriva\Models\User;
use Agriva\Models\Product;
use Agriva\Models\Settlement;
use Agriva\Models\Payment;
use PDO;
use Exception;

class AdminController {
    private function requireAdmin(): void {
        if (!Auth::isLoggedIn() || Auth::role() !== 'super_admin') {
            Response::error('Super Admin privileges required.', 'தலைமை நிர்வாகி அனுமதி தேவை.', [], 403);
        }
    }

    private function getRequestData(): array {
        $raw = file_get_contents('php://input');
        $json = $raw ? json_decode($raw, true) : null;
        return is_array($json) ? array_merge($_POST, $json) : $_POST;
    }

    public function dashboard(): void {
        $db = Database::getConnection();
        Product::ensureTodayAvailability();
        $today = date('Y-m-d');

        // High Level Metrics
        $totalGmv = (float)$db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
        $totalPlatformRevenue = (float)$db->query("SELECT COALESCE(SUM(agriva_commission_amount), 0) FROM farmer_orders WHERE status = 'completed'")->fetchColumn();
        $totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
        $totalFarmers = (int)$db->query("SELECT COUNT(*) FROM farmers")->fetchColumn();
        $totalCustomers = (int)$db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
        $totalDeliveryPartners = (int)$db->query("SELECT COUNT(*) FROM delivery_partners")->fetchColumn();
        $totalProducts = (int)$db->query("SELECT COUNT(*) FROM products WHERE status != 'archived'")->fetchColumn();
        $pendingVerifications = (int)$db->query("SELECT COUNT(*) FROM farmers WHERE verification_status IN ('pending', 'unverified')")->fetchColumn();

        // Roles & Users
        $roles = $db->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
        $users = User::getAll();

        // Farmers & Farms
        $farmers = User::getAllFarmers();

        // Categories (all, including inactive)
        $categories = $db->query("SELECT * FROM categories ORDER BY display_order ASC, id ASC")->fetchAll();

        // All Products with today's live price & remaining stock
        $prodStmt = $db->prepare("
            SELECT 
                p.*,
                c.name_en as category_name_en,
                fm.farm_name,
                u.full_name as farmer_name,
                COALESCE(pda.daily_price, p.base_price) as today_price,
                COALESCE(pda.available_qty, 0) as today_available_qty,
                COALESCE(pda.remaining_qty, 0) as today_remaining_qty,
                COALESCE(pda.is_available, 0) as is_available_today
            FROM products p
            JOIN categories c ON p.category_id = c.id
            JOIN farmers f ON p.farmer_id = f.id
            JOIN users u ON f.user_id = u.id
            LEFT JOIN farms fm ON fm.farmer_id = f.id
            LEFT JOIN product_daily_availability pda ON pda.product_id = p.id AND pda.availability_date = :today
            ORDER BY p.id DESC
        ");
        $prodStmt->execute([':today' => $today]);
        $products = $prodStmt->fetchAll();

        // All Orders with delivery info
        $recentOrders = $db->query("
            SELECT o.*, u.full_name as customer_name, u.phone as customer_phone,
                   d.id as delivery_id, d.delivery_status, d.delivery_partner_id,
                   du.full_name as partner_name
            FROM orders o 
            JOIN customers c ON o.customer_id = c.id 
            JOIN users u ON c.user_id = u.id 
            LEFT JOIN deliveries d ON d.order_id = o.id
            LEFT JOIN delivery_partners dp ON d.delivery_partner_id = dp.id
            LEFT JOIN users du ON dp.user_id = du.id
            ORDER BY o.id DESC LIMIT 50
        ")->fetchAll();

        // Delivery Partners & Deliveries
        $deliveryPartners = $db->query("
            SELECT dp.*, u.full_name, u.email, u.phone, u.status as user_status
            FROM delivery_partners dp
            JOIN users u ON dp.user_id = u.id
            ORDER BY dp.is_online DESC, dp.id DESC
        ")->fetchAll();

        $deliveries = $db->query("
            SELECT d.*, o.order_number, o.delivery_address, o.delivery_city, o.order_status,
                   cu.full_name as customer_name, du.full_name as partner_name
            FROM deliveries d
            JOIN orders o ON d.order_id = o.id
            JOIN customers c ON o.customer_id = c.id
            JOIN users cu ON c.user_id = cu.id
            LEFT JOIN delivery_partners dp ON d.delivery_partner_id = dp.id
            LEFT JOIN users du ON dp.user_id = du.id
            ORDER BY d.id DESC LIMIT 50
        ")->fetchAll();

        // Settlements, Payments, Reviews
        $settlements = Settlement::getAll();
        $payments = Payment::getAll(['limit' => 50]);
        $reviews = $db->query("
            SELECT r.*, p.title_en as product_title, cu.full_name as customer_name, fu.full_name as farmer_name
            FROM reviews r
            LEFT JOIN products p ON r.product_id = p.id
            JOIN customers c ON r.customer_id = c.id
            JOIN users cu ON c.user_id = cu.id
            JOIN farmers f ON r.farmer_id = f.id
            JOIN users fu ON f.user_id = fu.id
            ORDER BY r.id DESC LIMIT 30
        ")->fetchAll();

        // Ensure SMTP email settings rows exist so Admin can configure real mail delivery
        $defaultSmtp = [
            ['smtp_host', 'smtp.gmail.com', 'SMTP mail server host (e.g. smtp.gmail.com)'],
            ['smtp_port', '587', 'SMTP port (587 for TLS, 465 for SSL)'],
            ['smtp_encryption', 'tls', 'SMTP encryption: tls, ssl, or none'],
            ['smtp_username', '', 'Your Gmail/SMTP email address used to send login alerts'],
            ['smtp_password', '', 'Your Gmail App Password / SMTP password'],
            ['smtp_from_email', '', 'Sender email address shown to recipients'],
            ['smtp_from_name', 'AGRIVA Marketplace', 'Sender display name']
        ];
        $insSet = $db->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES (:k, :v, :d)");
        foreach ($defaultSmtp as $row) {
            $insSet->execute([':k' => $row[0], ':v' => $row[1], ':d' => $row[2]]);
        }

        // System Settings & Audit Logs
        $settings = $db->query("SELECT * FROM system_settings ORDER BY setting_key ASC")->fetchAll();
        $auditLogs = $db->query("
            SELECT a.*, u.full_name as user_name, u.email as user_email, r.name as role_name 
            FROM audit_logs a 
            LEFT JOIN users u ON a.user_id = u.id 
            LEFT JOIN roles r ON u.role_id = r.id 
            ORDER BY a.id DESC LIMIT 50
        ")->fetchAll();

        Response::render('admin/dashboard', [
            'metrics' => [
                'gmv' => $totalGmv,
                'platform_revenue' => $totalPlatformRevenue,
                'orders_count' => $totalOrders,
                'farmers_count' => $totalFarmers,
                'customers_count' => $totalCustomers,
                'partners_count' => $totalDeliveryPartners,
                'products_count' => $totalProducts,
                'pending_verifications' => $pendingVerifications
            ],
            'roles' => $roles,
            'users' => $users,
            'farmers' => $farmers,
            'categories' => $categories,
            'products' => $products,
            'recentOrders' => $recentOrders,
            'deliveryPartners' => $deliveryPartners,
            'deliveries' => $deliveries,
            'settlements' => $settlements,
            'payments' => $payments,
            'reviews' => $reviews,
            'settings' => $settings,
            'auditLogs' => $auditLogs
        ]);
    }

    public function updateSetting(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $key = trim($data['setting_key'] ?? '');
        $value = trim($data['setting_value'] ?? '');
        $description = trim($data['description'] ?? 'Platform configuration parameter');

        if (empty($key)) {
            Response::error('Setting key cannot be empty.', 'அமைவு சாவி காலியாக இருக்க முடியாது.');
        }

        $db = Database::getConnection();
        $existsStmt = $db->prepare("SELECT setting_key FROM system_settings WHERE setting_key = :key LIMIT 1");
        $existsStmt->execute([':key' => $key]);
        if ($existsStmt->fetchColumn()) {
            $stmt = $db->prepare("UPDATE system_settings SET setting_value = :val, updated_at = NOW() WHERE setting_key = :key");
            $stmt->execute([':val' => $value, ':key' => $key]);
        } else {
            $stmt = $db->prepare("INSERT INTO system_settings (setting_key, setting_value, description) VALUES (:key, :val, :desc)");
            $stmt->execute([':key' => $key, ':val' => $value, ':desc' => $description]);
        }

        Auth::logAudit(Auth::id(), 'UPDATE_SETTING', 'system_settings', null, ['key' => $key, 'new_value' => $value]);
        Response::success('Setting saved successfully!', 'அமைவு வெற்றிகரமாக மாற்றப்பட்டது!');
    }

    public function updateUserStatus(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $userId = (int)($data['user_id'] ?? 0);
        $status = $data['status'] ?? 'active';
        $allowed = ['active', 'pending_approval', 'suspended', 'rejected'];

        if (!$userId || !in_array($status, $allowed, true)) {
            Response::error('Invalid user or status.', 'தவறான பயனர் அல்லது நிலை.');
        }

        if ($userId === Auth::id() && $status !== 'active') {
            Response::error('You cannot suspend or deactivate your own active admin session.', 'உங்கள் சொந்த நிர்வாக கணக்கை முடக்க முடியாது.');
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET status = :st, updated_at = NOW() WHERE id = :uid");
        $stmt->execute([':st' => $status, ':uid' => $userId]);

        Auth::logAudit(Auth::id(), 'UPDATE_USER_STATUS', 'users', $userId, ['status' => $status]);
        Response::success("User status changed to '$status'!", 'பயனர் நிலை மாற்றப்பட்டது!');
    }

    public function updateUserRole(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $userId = (int)($data['user_id'] ?? 0);
        $roleId = (int)($data['role_id'] ?? 0);

        if (!$userId || !$roleId) {
            Response::error('Missing user or role ID.', 'பயனர் அல்லது பதவி எண் இல்லை.');
        }

        $db = Database::getConnection();
        $roleStmt = $db->prepare("SELECT id, name FROM roles WHERE id = :rid");
        $roleStmt->execute([':rid' => $roleId]);
        $role = $roleStmt->fetch();
        if (!$role) {
            Response::error('Role not found.', 'பதவி கிடைக்கவில்லை.');
        }

        if ($userId === Auth::id() && $role['name'] !== 'super_admin') {
            Response::error('You cannot remove your own super_admin role.', 'உங்கள் சொந்த தலைமை நிர்வாகி பதவியை மாற்ற முடியாது.');
        }

        $db->beginTransaction();
        try {
            $db->prepare("UPDATE users SET role_id = :rid, updated_at = NOW() WHERE id = :uid")->execute([
                ':rid' => $roleId,
                ':uid' => $userId
            ]);
            $this->ensureRoleProfile($db, $userId, $role['name']);
            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            Response::error('Role update failed: ' . $e->getMessage(), 'பதவி மாற்றம் தோல்வியடைந்தது.');
        }

        Auth::logAudit(Auth::id(), 'UPDATE_USER_ROLE', 'users', $userId, ['role_id' => $roleId, 'role_name' => $role['name']]);
        Response::success("User role updated to {$role['name']}!", 'பயனர் பதவி வெற்றிகரமாக மாற்றப்பட்டது!');
    }

    public function createUser(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $fullName = trim($data['full_name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $password = trim($data['password'] ?? '');
        $roleId = (int)($data['role_id'] ?? 5);

        if (empty($fullName) || empty($email) || empty($phone) || empty($password)) {
            Response::error('Full name, email, phone, and password are required.', 'அனைத்து விவரங்களையும் நிரப்பவும்.');
        }

        $db = Database::getConnection();
        $check = $db->prepare("SELECT id FROM users WHERE email = :em OR phone = :ph LIMIT 1");
        $check->execute([':em' => $email, ':ph' => $phone]);
        if ($check->fetch()) {
            Response::error('Email or phone already exists.', 'மின்னஞ்சல் அல்லது தொலைபேசி ஏற்கனவே உள்ளது.');
        }

        $roleStmt = $db->prepare("SELECT id, name FROM roles WHERE id = :rid");
        $roleStmt->execute([':rid' => $roleId]);
        $role = $roleStmt->fetch();
        if (!$role) {
            Response::error('Invalid role selected.', 'தவறான பதவி.');
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO users (email, phone, password_hash, full_name, role_id, status, preferred_language)
                VALUES (:em, :ph, :pw, :fn, :rid, 'active', 'en')
            ");
            $stmt->execute([
                ':em' => $email,
                ':ph' => $phone,
                ':pw' => password_hash($password, PASSWORD_BCRYPT),
                ':fn' => $fullName,
                ':rid' => $roleId
            ]);
            $newUserId = (int)$db->lastInsertId();
            $this->ensureRoleProfile($db, $newUserId, $role['name'], $fullName);
            $db->commit();

            Auth::logAudit(Auth::id(), 'ADMIN_CREATE_USER', 'users', $newUserId, ['email' => $email, 'role' => $role['name']]);
            Response::success('Account created successfully!', 'புதிய பயனர் கணக்கு உருவாக்கப்பட்டது!', ['user_id' => $newUserId]);
        } catch (Exception $e) {
            $db->rollBack();
            Response::error('User creation failed: ' . $e->getMessage(), 'பயனர் உருவாக்கம் தோல்வியடைந்தது.');
        }
    }

    public function deleteUser(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $userId = (int)($data['user_id'] ?? 0);

        if (!$userId) {
            Response::error('Invalid user ID.', 'தவறான பயனர் எண்.');
        }
        if ($userId === Auth::id()) {
            Response::error('Cannot delete your own active admin account.', 'உங்கள் சொந்த நிர்வாக கணக்கை நீக்க முடியாது.');
        }

        $db = Database::getConnection();
        try {
            $stmt = $db->prepare("DELETE FROM users WHERE id = :uid");
            $stmt->execute([':uid' => $userId]);
            Auth::logAudit(Auth::id(), 'ADMIN_DELETE_USER', 'users', $userId, []);
            Response::success('User deleted.', 'பயனர் நீக்கப்பட்டார்.');
        } catch (Exception $e) {
            // If user has historical orders/FK constraints, suspend instead
            $db->prepare("UPDATE users SET status = 'suspended' WHERE id = :uid")->execute([':uid' => $userId]);
            Auth::logAudit(Auth::id(), 'ADMIN_SUSPEND_USER_FK', 'users', $userId, ['reason' => $e->getMessage()]);
            Response::success('User has historical records, so account was suspended instead of hard-deleted.', 'பயனர் கணக்கு முடக்கப்பட்டது.');
        }
    }

    public function verifyFarmer(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $farmerId = (int)($data['farmer_id'] ?? 0);
        $status = $data['status'] ?? 'verified';
        $isOrganic = isset($data['is_organic_certified']) ? (int)$data['is_organic_certified'] : null;

        if (!$farmerId || !in_array($status, ['unverified', 'pending', 'verified', 'rejected'], true)) {
            Response::error('Invalid farmer or verification status.', 'தவறான விவசாயி அல்லது நிலை.');
        }

        User::updateFarmerVerification($farmerId, $status);
        if ($isOrganic !== null) {
            $db = Database::getConnection();
            $db->prepare("UPDATE farms SET is_organic_certified = :org WHERE farmer_id = :fid")->execute([
                ':org' => $isOrganic ? 1 : 0,
                ':fid' => $farmerId
            ]);
        }

        Response::success("Farmer status updated to '$status'!", 'விவசாயி நிலை புதுப்பிக்கப்பட்டது!');
    }

    public function saveCategory(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $id = (int)($data['id'] ?? 0);
        $nameEn = trim($data['name_en'] ?? '');
        $nameTa = trim($data['name_ta'] ?? $nameEn);
        $slug = trim($data['slug'] ?? strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $nameEn)));
        $slug = trim($slug, '-');
        $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;
        $displayOrder = (int)($data['display_order'] ?? 0);
        $imageUrl = trim($data['image_url'] ?? '/assets/images/categories/vegetables.jpg');

        if (empty($nameEn) || empty($slug)) {
            Response::error('Category name is required.', 'வகை பெயர் தேவை.');
        }

        $db = Database::getConnection();
        if ($id > 0) {
            $stmt = $db->prepare("
                UPDATE categories SET slug = :slug, name_en = :nen, name_ta = :nta, image_url = :img, display_order = :ord, is_active = :act
                WHERE id = :id
            ");
            $stmt->execute([
                ':slug' => $slug,
                ':nen' => $nameEn,
                ':nta' => $nameTa,
                ':img' => $imageUrl,
                ':ord' => $displayOrder,
                ':act' => $isActive ? 1 : 0,
                ':id' => $id
            ]);
            Auth::logAudit(Auth::id(), 'ADMIN_UPDATE_CATEGORY', 'categories', $id, ['name_en' => $nameEn, 'is_active' => $isActive]);
            Response::success('Category updated!', 'வகை புதுப்பிக்கப்பட்டது!');
        } else {
            $stmt = $db->prepare("
                INSERT INTO categories (slug, name_en, name_ta, image_url, display_order, is_active)
                VALUES (:slug, :nen, :nta, :img, :ord, :act)
            ");
            $stmt->execute([
                ':slug' => $slug,
                ':nen' => $nameEn,
                ':nta' => $nameTa,
                ':img' => $imageUrl,
                ':ord' => $displayOrder,
                ':act' => $isActive ? 1 : 0
            ]);
            $newId = (int)$db->lastInsertId();
            Auth::logAudit(Auth::id(), 'ADMIN_CREATE_CATEGORY', 'categories', $newId, ['name_en' => $nameEn]);
            Response::success('Category created!', 'புதிய வகை உருவாக்கப்பட்டது!', ['category_id' => $newId]);
        }
    }

    public function deleteCategory(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $id = (int)($data['id'] ?? 0);
        if (!$id) {
            Response::error('Category ID required.', 'வகை எண் தேவை.');
        }

        $db = Database::getConnection();
        try {
            $db->prepare("DELETE FROM categories WHERE id = :id")->execute([':id' => $id]);
            Auth::logAudit(Auth::id(), 'ADMIN_DELETE_CATEGORY', 'categories', $id, []);
            Response::success('Category deleted.', 'வகை நீக்கப்பட்டது.');
        } catch (Exception $e) {
            $db->prepare("UPDATE categories SET is_active = 0 WHERE id = :id")->execute([':id' => $id]);
            Auth::logAudit(Auth::id(), 'ADMIN_DEACTIVATE_CATEGORY', 'categories', $id, []);
            Response::success('Category has products attached, so it was deactivated instead.', 'வகை முடக்கப்பட்டது.');
        }
    }

    public function saveProduct(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $productId = (int)($data['id'] ?? 0);
        $farmerId = (int)($data['farmer_id'] ?? 0);
        $categoryId = (int)($data['category_id'] ?? 1);
        $titleEn = trim($data['title_en'] ?? '');
        $titleTa = trim($data['title_ta'] ?? $titleEn);
        $basePrice = (float)($data['base_price'] ?? 0);
        $dailyPrice = (float)($data['daily_price'] ?? $basePrice);
        $availableQty = (float)($data['available_qty'] ?? 25);
        $unit = $data['unit'] ?? 'kg';
        $unitValue = trim($data['unit_value'] ?? '1 kg');
        $imageUrl = trim($data['image_url'] ?? '/assets/images/products/tomatoes.jpg');
        $isOrganic = !empty($data['is_organic']) ? 1 : 0;
        $isAvailable = isset($data['is_available']) ? (!empty($data['is_available']) ? 1 : 0) : 1;
        $status = $data['status'] ?? 'active';

        if (!in_array($status, ['active', 'inactive', 'archived'], true)) {
            $status = 'active';
        }

        if ($productId > 0) {
            $db = Database::getConnection();
            $existing = Product::getById($productId);
            if (!$existing) {
                Response::error('Product not found.', 'பொருள் கிடைக்கவில்லை.', [], 404);
            }

            $fid = $farmerId ?: (int)$existing['farmer_id'];
            $stmt = $db->prepare("
                UPDATE products SET
                    farmer_id = :fid,
                    category_id = :cid,
                    title_en = :ten,
                    title_ta = :tta,
                    unit = :unit,
                    unit_value = :uval,
                    base_price = :bprice,
                    image_url = :img,
                    is_organic = :org,
                    status = :st,
                    updated_at = NOW()
                WHERE id = :pid
            ");
            $stmt->execute([
                ':fid' => $fid,
                ':cid' => $categoryId ?: (int)$existing['category_id'],
                ':ten' => $titleEn ?: $existing['title_en'],
                ':tta' => $titleTa ?: $existing['title_ta'],
                ':unit' => $unit ?: $existing['unit'],
                ':uval' => $unitValue ?: $existing['unit_value'],
                ':bprice' => $basePrice > 0 ? $basePrice : (float)$existing['base_price'],
                ':img' => $imageUrl ?: $existing['image_url'],
                ':org' => $isOrganic,
                ':st' => $status,
                ':pid' => $productId
            ]);

            Product::updateDailyAvailability($fid, $productId, [
                'daily_price' => $dailyPrice > 0 ? $dailyPrice : (float)$existing['current_price'],
                'available_qty' => $availableQty,
                'is_available' => $isAvailable
            ]);

            Auth::logAudit(Auth::id(), 'ADMIN_UPDATE_PRODUCT', 'products', $productId, ['status' => $status, 'daily_price' => $dailyPrice]);
            Response::success('Product & daily stock updated!', 'பொருள் மற்றும் தினசரி இருப்பு புதுப்பிக்கப்பட்டது!');
        }

        if (!$farmerId || empty($titleEn) || $basePrice <= 0) {
            Response::error('Farmer, product title, and valid price are required.', 'விவசாயி, பொருள் பெயர் மற்றும் விலை தேவை.');
        }

        $newId = Product::create($farmerId, [
            'category_id' => $categoryId,
            'title_en' => $titleEn,
            'title_ta' => $titleTa,
            'unit' => $unit,
            'unit_value' => $unitValue,
            'base_price' => $basePrice,
            'image_url' => $imageUrl,
            'is_organic' => $isOrganic,
            'available_qty' => $availableQty
        ]);

        Auth::logAudit(Auth::id(), 'ADMIN_CREATE_PRODUCT', 'products', $newId, ['title' => $titleEn, 'farmer_id' => $farmerId]);
        Response::success('Product created on storefront!', 'புதிய பொருள் உருவாக்கப்பட்டது!', ['product_id' => $newId]);
    }

    public function deleteProduct(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $productId = (int)($data['product_id'] ?? 0);
        if (!$productId) {
            Response::error('Product ID required.', 'பொருள் எண் தேவை.');
        }

        $db = Database::getConnection();
        try {
            $db->prepare("DELETE FROM products WHERE id = :pid")->execute([':pid' => $productId]);
            Auth::logAudit(Auth::id(), 'ADMIN_DELETE_PRODUCT', 'products', $productId, []);
            Response::success('Product permanently deleted.', 'பொருள் நிரந்தரமாக நீக்கப்பட்டது.');
        } catch (Exception $e) {
            $db->prepare("UPDATE products SET status = 'archived' WHERE id = :pid")->execute([':pid' => $productId]);
            Auth::logAudit(Auth::id(), 'ADMIN_ARCHIVE_PRODUCT', 'products', $productId, []);
            Response::success('Product has existing orders, so it was archived from the storefront.', 'பொருள் காப்பகப்படுத்தப்பட்டது.');
        }
    }

    public function updateOrder(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $orderId = (int)($data['order_id'] ?? 0);
        $orderStatus = $data['order_status'] ?? '';
        $paymentStatus = $data['payment_status'] ?? '';
        $reason = trim($data['cancellation_reason'] ?? '');

        $allowedOrder = ['placed', 'confirmed', 'ready_for_dispatch', 'out_for_delivery', 'ready_for_pickup', 'completed', 'cancelled'];
        $allowedPayment = ['pending', 'initiated', 'verification_pending', 'paid', 'failed', 'cancelled', 'refunded'];

        if (!$orderId || !in_array($orderStatus, $allowedOrder, true) || !in_array($paymentStatus, $allowedPayment, true)) {
            Response::error('Invalid order or status parameters.', 'தவறான ஆர்டர் அல்லது நிலை.');
        }

        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                UPDATE orders 
                SET order_status = :ost, payment_status = :pst, cancellation_reason = :reason, updated_at = NOW()
                WHERE id = :oid
            ");
            $stmt->execute([
                ':ost' => $orderStatus,
                ':pst' => $paymentStatus,
                ':reason' => $reason ?: null,
                ':oid' => $orderId
            ]);

            if ($orderStatus === 'completed') {
                $db->prepare("UPDATE farmer_orders SET status = 'completed', completed_at = NOW() WHERE order_id = :oid")->execute([':oid' => $orderId]);
            } elseif ($orderStatus === 'cancelled') {
                $db->prepare("UPDATE farmer_orders SET status = 'cancelled' WHERE order_id = :oid")->execute([':oid' => $orderId]);
                $db->prepare("UPDATE deliveries SET delivery_status = 'cancelled' WHERE order_id = :oid")->execute([':oid' => $orderId]);
            } elseif ($orderStatus === 'confirmed') {
                $db->prepare("UPDATE farmer_orders SET status = 'accepted' WHERE order_id = :oid AND status = 'pending'")->execute([':oid' => $orderId]);
            }

            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            Response::error('Order update failed: ' . $e->getMessage(), 'ஆர்டர் புதுப்பிப்பு தோல்வியடைந்தது.');
        }

        Auth::logAudit(Auth::id(), 'ADMIN_UPDATE_ORDER', 'orders', $orderId, [
            'order_status' => $orderStatus,
            'payment_status' => $paymentStatus
        ]);
        Response::success('Order updated successfully!', 'ஆர்டர் நிலை புதுப்பிக்கப்பட்டது!');
    }

    public function assignDelivery(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $deliveryId = (int)($data['delivery_id'] ?? 0);
        $partnerId = (int)($data['partner_id'] ?? 0);
        $deliveryStatus = $data['delivery_status'] ?? 'assigned';
        $allowedStatus = ['searching_partner', 'assigned', 'partner_accepted', 'going_to_farm', 'picked_up_from_farm', 'out_for_delivery', 'delivered', 'failed', 'cancelled'];

        if (!$deliveryId || !in_array($deliveryStatus, $allowedStatus, true)) {
            Response::error('Invalid delivery assignment parameters.', 'தவறான டெலிவரி விவரங்கள்.');
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE deliveries
            SET delivery_partner_id = :pid,
                delivery_status = :dst,
                assigned_at = COALESCE(assigned_at, NOW()),
                delivered_at = CASE WHEN :dst2 = 'delivered' THEN NOW() ELSE delivered_at END,
                updated_at = NOW()
            WHERE id = :did
        ");
        $stmt->execute([
            ':pid' => $partnerId > 0 ? $partnerId : null,
            ':dst' => $deliveryStatus,
            ':dst2' => $deliveryStatus,
            ':did' => $deliveryId
        ]);

        if ($deliveryStatus === 'delivered') {
            $oid = (int)$db->query("SELECT order_id FROM deliveries WHERE id = " . $deliveryId)->fetchColumn();
            if ($oid) {
                $db->prepare("UPDATE orders SET order_status = 'completed', updated_at = NOW() WHERE id = :oid")->execute([':oid' => $oid]);
                $db->prepare("UPDATE farmer_orders SET status = 'completed', completed_at = NOW() WHERE order_id = :oid")->execute([':oid' => $oid]);
            }
        }

        Auth::logAudit(Auth::id(), 'ADMIN_ASSIGN_DELIVERY', 'deliveries', $deliveryId, [
            'partner_id' => $partnerId,
            'delivery_status' => $deliveryStatus
        ]);
        Response::success('Delivery dispatch updated!', 'டெலிவரி ஒதுக்கீடு புதுப்பிக்கப்பட்டது!');
    }

    public function togglePartner(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $partnerId = (int)($data['partner_id'] ?? 0);
        $isOnline = isset($data['is_online']) ? (int)$data['is_online'] : null;
        $verStatus = $data['verification_status'] ?? null;

        if (!$partnerId) {
            Response::error('Partner ID required.', 'கூட்டாளர் எண் தேவை.');
        }

        $db = Database::getConnection();
        if ($isOnline !== null) {
            $db->prepare("UPDATE delivery_partners SET is_online = :onl WHERE id = :pid")->execute([':onl' => $isOnline ? 1 : 0, ':pid' => $partnerId]);
        }
        if ($verStatus && in_array($verStatus, ['pending', 'verified', 'suspended'], true)) {
            $db->prepare("UPDATE delivery_partners SET verification_status = :vst WHERE id = :pid")->execute([':vst' => $verStatus, ':pid' => $partnerId]);
        }

        Auth::logAudit(Auth::id(), 'ADMIN_UPDATE_PARTNER', 'delivery_partners', $partnerId, ['is_online' => $isOnline, 'verification_status' => $verStatus]);
        Response::success('Delivery partner updated!', 'டெலிவரி கூட்டாளர் நிலை மாற்றப்பட்டது!');
    }

    public function deleteReview(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $reviewId = (int)($data['review_id'] ?? 0);
        if (!$reviewId) {
            Response::error('Review ID required.', 'மதிப்பாய்வு எண் தேவை.');
        }

        $db = Database::getConnection();
        $db->prepare("DELETE FROM reviews WHERE id = :rid")->execute([':rid' => $reviewId]);
        Auth::logAudit(Auth::id(), 'ADMIN_DELETE_REVIEW', 'reviews', $reviewId, []);
        Response::success('Review removed.', 'மதிப்பாய்வு நீக்கப்பட்டது.');
    }

    public function downloadBackup(): void {
        $this->requireAdmin();
        $db = Database::getConnection();
        $tables = ['roles', 'permissions', 'users', 'categories', 'products', 'orders', 'farmer_orders', 'payments', 'settlements', 'system_settings'];
        $dump = [
            'exported_at' => date('c'),
            'exported_by' => Auth::user()['email'] ?? 'admin',
            'tables' => []
        ];
        foreach ($tables as $t) {
            $rows = $db->query("SELECT * FROM {$t}")->fetchAll();
            if ($t === 'users') {
                foreach ($rows as &$r) {
                    unset($r['password_hash']);
                }
            }
            $dump['tables'][$t] = $rows;
        }

        Auth::logAudit(Auth::id(), 'ADMIN_BACKUP_EXPORT', 'system', null, ['tables' => count($tables)]);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="agriva-backup-' . date('Ymd-His') . '.json"');
        echo json_encode($dump, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public function sendTestEmail(): void {
        $this->requireAdmin();
        $data = $this->getRequestData();
        $toEmail = trim($data['to_email'] ?? '');
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            Response::error('Please enter a valid recipient email address.', 'சரியான மின்னஞ்சல் முகவரியை உள்ளிடவும்.');
        }

        $res = Mailer::send(
            $toEmail,
            'AGRIVA Recipient',
            'AGRIVA SMTP Test Email',
            '<h3>AGRIVA Mail Delivery Test</h3><p>Your SMTP configuration is working! Login alerts will now be sent directly to users\' registered emails.</p>'
        );

        if (!empty($res['sent'])) {
            Auth::logAudit(Auth::id(), 'ADMIN_TEST_EMAIL_SENT', 'system_settings', null, ['to' => $toEmail]);
            Response::success("Test email delivered to {$toEmail}!", "{$toEmail} க்கு சோதனை மின்னஞ்சல் அனுப்பப்பட்டது!");
        } else {
            Response::error($res['reason'] ?? 'Failed to send test email.', $res['reason'] ?? 'மின்னஞ்சல் அனுப்ப முடியவில்லை.');
        }
    }

    private function ensureRoleProfile(PDO $db, int $userId, string $roleName, string $fullName = 'AGRIVA Member'): void {
        if ($roleName === 'customer') {
            $exists = $db->prepare("SELECT id FROM customers WHERE user_id = :uid");
            $exists->execute([':uid' => $userId]);
            if (!$exists->fetch()) {
                $db->prepare("INSERT INTO customers (user_id, default_address, city, state, pincode) VALUES (:uid, 'Tamil Nadu', 'Coimbatore', 'Tamil Nadu', '641001')")->execute([':uid' => $userId]);
            }
        } elseif ($roleName === 'farmer') {
            $exists = $db->prepare("SELECT id FROM farmers WHERE user_id = :uid");
            $exists->execute([':uid' => $userId]);
            $farmerId = (int)$exists->fetchColumn();
            if (!$farmerId) {
                $code = 'AG-FRM-' . str_pad((string)$userId, 3, '0', STR_PAD_LEFT);
                $db->prepare("INSERT INTO farmers (user_id, farmer_code, verification_status) VALUES (:uid, :code, 'verified')")->execute([':uid' => $userId, ':code' => $code]);
                $farmerId = (int)$db->lastInsertId();
            }
            $farmExists = $db->prepare("SELECT id FROM farms WHERE farmer_id = :fid");
            $farmExists->execute([':fid' => $farmerId]);
            if (!$farmExists->fetch()) {
                $db->prepare("INSERT INTO farms (farmer_id, farm_name, address, district, pincode, latitude, longitude, is_organic_certified) VALUES (:fid, :fname, 'Farm Location', 'Coimbatore', '641001', 10.95, 76.90, 1)")
                   ->execute([':fid' => $farmerId, ':fname' => $fullName . ' Farm']);
            }
        } elseif ($roleName === 'delivery_partner') {
            $exists = $db->prepare("SELECT id FROM delivery_partners WHERE user_id = :uid");
            $exists->execute([':uid' => $userId]);
            if (!$exists->fetch()) {
                $code = 'AG-DEL-' . str_pad((string)$userId, 3, '0', STR_PAD_LEFT);
                $db->prepare("INSERT INTO delivery_partners (user_id, partner_code, verification_status) VALUES (:uid, :code, 'verified')")->execute([':uid' => $userId, ':code' => $code]);
            }
        } elseif ($roleName === 'staff') {
            $exists = $db->prepare("SELECT id FROM staff WHERE user_id = :uid");
            $exists->execute([':uid' => $userId]);
            if (!$exists->fetch()) {
                $code = 'STF-' . str_pad((string)$userId, 3, '0', STR_PAD_LEFT);
                $db->prepare("INSERT INTO staff (user_id, staff_code, department, job_title) VALUES (:uid, :code, 'operations', 'Operations Officer')")->execute([':uid' => $userId, ':code' => $code]);
            }
        }
    }
}
