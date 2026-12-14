<?php
namespace Agriva\Core;

use PDO;

class Auth {
    public static function user(): ?array {
        return Session::get('user');
    }

    public static function id(): ?int {
        $user = self::user();
        return $user ? (int)$user['id'] : null;
    }

    public static function role(): ?string {
        $user = self::user();
        return $user ? $user['role_name'] : null;
    }

    public static function isLoggedIn(): bool {
        return self::user() !== null;
    }

    public static function attempt(string $identifier, string $password): array {
        $db = Database::getConnection();
        $cleanId = strtolower(trim($identifier));

        // 1. Direct configured credentials for Admin and Customer
        if ($cleanId === 'admin') {
            if ($password !== '12345') {
                return ['success' => false, 'message_en' => 'Incorrect password for Admin.', 'message_ta' => 'நிர்வாகிக்கான கடவுச்சொல் தவறானது.'];
            }
            $stmt = $db->prepare("
                SELECT u.*, r.name as role_name, r.display_name_en as role_display_en, r.display_name_ta as role_display_ta
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE r.name = 'super_admin' OR u.id = 1
                LIMIT 1
            ");
            $stmt->execute();
            $user = $stmt->fetch();
            if ($user) {
                $user = self::attachProfileData($user);
                $db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id")->execute([':id' => $user['id']]);
                Session::set('user', $user);
                Session::set('lang', $user['preferred_language'] ?? 'en');
                self::logAudit($user['id'], 'LOGIN_SUCCESS_ADMIN', 'users', $user['id'], ['username' => 'admin', 'role' => 'super_admin']);
                return ['success' => true, 'user' => $user, 'redirect' => '/admin/dashboard'];
            }
        }

        if ($cleanId === 'customer12') {
            if ($password !== 'customer12345') {
                return ['success' => false, 'message_en' => 'Incorrect password for Customer.', 'message_ta' => 'வாடிக்கையாளருக்கான கடவுச்சொல் தவறானது.'];
            }
            $stmt = $db->prepare("
                SELECT u.*, r.name as role_name, r.display_name_en as role_display_en, r.display_name_ta as role_display_ta
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE r.name = 'customer'
                ORDER BY u.id ASC
                LIMIT 1
            ");
            $stmt->execute();
            $user = $stmt->fetch();
            if ($user) {
                $user = self::attachProfileData($user);
                $db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id")->execute([':id' => $user['id']]);
                Session::set('user', $user);
                Session::set('lang', $user['preferred_language'] ?? 'en');
                self::logAudit($user['id'], 'LOGIN_SUCCESS_CUSTOMER12', 'users', $user['id'], ['username' => 'customer12', 'role' => 'customer']);
                return ['success' => true, 'user' => $user, 'redirect' => '/catalog'];
            }
        }

        // 2. Standard fallback query (matching email or phone)
        $stmt = $db->prepare("
            SELECT u.*, r.name as role_name, r.display_name_en as role_display_en, r.display_name_ta as role_display_ta
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.email = :id_email OR u.phone = :id_phone
            LIMIT 1
        ");
        $stmt->execute([
            ':id_email' => $identifier,
            ':id_phone' => $identifier
        ]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message_en' => 'Invalid username or credentials.', 'message_ta' => 'தவறான பயனர் பெயர் அல்லது கடவுச்சொல்.'];
        }

        if ($user['status'] === 'suspended') {
            return ['success' => false, 'message_en' => 'Your account is suspended. Please contact support.', 'message_ta' => 'உங்கள் கணக்கு முடக்கப்பட்டுள்ளது. வாடிக்கையாளர் சேவையைத் தொடர்பு கொள்ளவும்.'];
        }

        if ($user['status'] === 'rejected') {
            return ['success' => false, 'message_en' => 'Your registration application was not approved.', 'message_ta' => 'உங்கள் பதிவு விண்ணப்பம் நிராகரிக்கப்பட்டது.'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message_en' => 'Incorrect password.', 'message_ta' => 'தவறான கடவுச்சொல்.'];
        }

        // Fetch specialized profile & permissions
        $user = self::attachProfileData($user);

        // Update last login
        $updateStmt = $db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
        $updateStmt->execute([':id' => $user['id']]);

        // Save to session
        Session::set('user', $user);
        Session::set('lang', $user['preferred_language'] ?? 'en');

        // Log audit
        self::logAudit($user['id'], 'LOGIN_SUCCESS', 'users', $user['id'], ['email' => $user['email'], 'role' => $user['role_name']]);

        // Send login alert email to the user's registered email address
        $emailResult = Mailer::sendLoginAlert($user);

        return ['success' => true, 'user' => $user, 'redirect' => self::getDashboardRoute($user['role_name']), 'email_result' => $emailResult];
    }

    public static function quickLoginByRole(string $roleOrEmail): array {
        $db = Database::getConnection();

        $sql = "
            SELECT u.*, r.name as role_name, r.display_name_en as role_display_en, r.display_name_ta as role_display_ta
            FROM users u
            JOIN roles r ON u.role_id = r.id
        ";

        if (filter_var($roleOrEmail, FILTER_VALIDATE_EMAIL)) {
            $stmt = $db->prepare($sql . " WHERE u.email = :email LIMIT 1");
            $stmt->execute([':email' => $roleOrEmail]);
        } else {
            $stmt = $db->prepare($sql . " WHERE r.name = :role ORDER BY u.id ASC LIMIT 1");
            $stmt->execute([':role' => $roleOrEmail]);
        }

        $user = $stmt->fetch();
        if (!$user) {
            return ['success' => false, 'message' => 'Demo account not found.'];
        }

        $user = self::attachProfileData($user);
        Session::set('user', $user);
        Session::set('lang', $user['preferred_language'] ?? 'en');

        self::logAudit($user['id'], 'QUICK_LOGIN_DEMO', 'users', $user['id'], ['email' => $user['email'], 'role' => $user['role_name']]);

        return ['success' => true, 'user' => $user, 'redirect' => self::getDashboardRoute($user['role_name'])];
    }

    private static function attachProfileData(array $user): array {
        $db = Database::getConnection();
        $user['permissions'] = [];

        if ($user['role_name'] === 'super_admin') {
            $stmt = $db->query("SELECT code FROM permissions");
            $user['permissions'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } elseif ($user['role_name'] === 'staff') {
            $stmt = $db->prepare("
                SELECT p.code 
                FROM permissions p
                JOIN staff_permissions sp ON sp.permission_id = p.id
                JOIN staff s ON sp.staff_id = s.id
                WHERE s.user_id = :uid
            ");
            $stmt->execute([':uid' => $user['id']]);
            $user['permissions'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $stmtStaff = $db->prepare("SELECT * FROM staff WHERE user_id = :uid");
            $stmtStaff->execute([':uid' => $user['id']]);
            $user['staff_profile'] = $stmtStaff->fetch();
        } elseif ($user['role_name'] === 'customer') {
            $stmt = $db->prepare("SELECT * FROM customers WHERE user_id = :uid");
            $stmt->execute([':uid' => $user['id']]);
            $user['customer_profile'] = $stmt->fetch();
        } elseif ($user['role_name'] === 'farmer') {
            $stmt = $db->prepare("
                SELECT f.*, fm.id as farm_id, fm.farm_name, fm.farm_name_ta, fm.district, fm.is_organic_certified 
                FROM farmers f
                LEFT JOIN farms fm ON fm.farmer_id = f.id
                WHERE f.user_id = :uid
            ");
            $stmt->execute([':uid' => $user['id']]);
            $user['farmer_profile'] = $stmt->fetch();
        } elseif ($user['role_name'] === 'delivery_partner') {
            $stmt = $db->prepare("SELECT * FROM delivery_partners WHERE user_id = :uid");
            $stmt->execute([':uid' => $user['id']]);
            $user['delivery_profile'] = $stmt->fetch();
        }

        // Unset sensitive password hash from session
        unset($user['password_hash']);
        return $user;
    }

    public static function hasPermission(string $permissionCode): bool {
        $user = self::user();
        if (!$user) return false;
        if ($user['role_name'] === 'super_admin') return true;
        return in_array($permissionCode, $user['permissions'] ?? []);
    }

    public static function hasRole(string|array $roles): bool {
        $currentRole = self::role();
        if (!$currentRole) return false;
        if (is_array($roles)) {
            return in_array($currentRole, $roles);
        }
        return $currentRole === $roles;
    }

    public static function getDashboardRoute(string $role): string {
        return match ($role) {
            'super_admin' => '/admin/dashboard',
            'staff' => '/staff/dashboard',
            'farmer' => '/farmer/dashboard',
            'delivery_partner' => '/delivery/dashboard',
            'customer' => '/customer/dashboard',
            default => '/'
        };
    }

    public static function logout(): void {
        $uid = self::id();
        if ($uid) {
            self::logAudit($uid, 'LOGOUT', 'users', $uid, []);
        }
        Session::destroy();
    }

    public static function logAudit(?int $userId, string $actionType, string $entityName, ?int $entityId, array $details = []): void {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("
                INSERT INTO audit_logs (user_id, action_type, entity_name, entity_id, details_json, ip_address, user_agent)
                VALUES (:uid, :act, :ent, :eid, :details, :ip, :ua)
            ");
            $stmt->execute([
                ':uid' => $userId,
                ':act' => $actionType,
                ':ent' => $entityName,
                ':eid' => $entityId,
                ':details' => json_encode($details, JSON_UNESCAPED_UNICODE),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ':ua' => substr($_SERVER['HTTP_USER_AGENT'] ?? 'CLI', 0, 250)
            ]);
        } catch (\Exception $e) {
            error_log("Audit Log Error: " . $e->getMessage());
        }
    }
}
