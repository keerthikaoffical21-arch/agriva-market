<?php
namespace Agriva\Models;

use Agriva\Core\Database;
use Agriva\Core\Auth;
use PDO;

class Product {
    /**
     * Ensure daily availability records exist for today.
     * If no records exist for today's date, automatically roll forward from the most recent availability.
     */
    public static function ensureTodayAvailability(): void {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        try {
            $db = Database::getConnection();
            $today = date('Y-m-d');
            $stmt = $db->prepare("SELECT COUNT(*) FROM product_daily_availability WHERE availability_date = :today");
            $stmt->execute([':today' => $today]);
            if ((int)$stmt->fetchColumn() === 0) {
                // Check if any previous records exist to roll forward
                $countTotal = (int)$db->query("SELECT COUNT(*) FROM product_daily_availability")->fetchColumn();
                if ($countTotal > 0) {
                    $db->exec("
                        INSERT IGNORE INTO product_daily_availability (product_id, availability_date, daily_price, available_qty, remaining_qty, is_available, harvest_time_notes, harvest_time_notes_ta)
                        SELECT product_id, CURDATE(), daily_price, available_qty, available_qty, 1, harvest_time_notes, harvest_time_notes_ta
                        FROM product_daily_availability
                        WHERE availability_date = (SELECT MAX(availability_date) FROM product_daily_availability)
                    ");
                } else {
                    // Seed from base products
                    $db->exec("
                        INSERT IGNORE INTO product_daily_availability (product_id, availability_date, daily_price, available_qty, remaining_qty, is_available, harvest_time_notes, harvest_time_notes_ta)
                        SELECT id, CURDATE(), base_price, 50.00, 50.00, 1, 'Harvested Fresh Today', 'இன்று புதியதாக அறுவடை செய்யப்பட்டது'
                        FROM products
                    ");
                }
            }
        } catch (\Throwable $e) {
            // Silently fallback without disrupting request
        }
    }

    /**
     * Get all active products with today's live price and availability
     */
    public static function getAllAvailable(array $filters = []): array {
        self::ensureTodayAvailability();
        $db = Database::getConnection();
        $today = date('Y-m-d');

        $sql = "
            SELECT 
                p.*,
                c.slug as category_slug, c.name_en as category_name_en, c.name_ta as category_name_ta,
                f.id as farmer_id, f.rating as farmer_rating, f.reviews_count as farmer_reviews_count,
                fm.farm_name, fm.farm_name_ta, fm.district, fm.is_organic_certified, fm.latitude as farm_lat, fm.longitude as farm_lng,
                COALESCE(pda.daily_price, p.base_price) as current_price,
                COALESCE(pda.available_qty, 0) as today_available_qty,
                COALESCE(pda.remaining_qty, 0) as today_remaining_qty,
                COALESCE(pda.is_available, 0) as is_available_today,
                COALESCE(pda.harvest_time_notes, 'Harvested Fresh Today') as harvest_notes_en,
                COALESCE(pda.harvest_time_notes_ta, 'இன்று புதியதாக அறுவடை செய்யப்பட்டது') as harvest_notes_ta
            FROM products p
            JOIN categories c ON p.category_id = c.id
            JOIN farmers f ON p.farmer_id = f.id
            LEFT JOIN farms fm ON fm.farmer_id = f.id
            LEFT JOIN product_daily_availability pda 
                ON pda.product_id = p.id AND pda.availability_date = :today
            WHERE p.status = 'active'
        ";

        $params = [':today' => $today];

        if (!empty($filters['category'])) {
            $sql .= " AND c.slug = :category";
            $params[':category'] = $filters['category'];
        }

        if (!empty($filters['organic_only'])) {
            $sql .= " AND p.is_organic = 1";
        }

        if (!empty($filters['farmer_id'])) {
            $sql .= " AND p.farmer_id = :farmer_id";
            $params[':farmer_id'] = $filters['farmer_id'];
        }

        if (!empty($filters['in_stock_only'])) {
            $sql .= " AND COALESCE(pda.remaining_qty, 0) > 0 AND COALESCE(pda.is_available, 0) = 1";
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (p.title_en LIKE :search_1 OR p.title_ta LIKE :search_2 OR fm.farm_name LIKE :search_3 OR fm.district LIKE :search_4)";
            $searchVal = '%' . $filters['search'] . '%';
            $params[':search_1'] = $searchVal;
            $params[':search_2'] = $searchVal;
            $params[':search_3'] = $searchVal;
            $params[':search_4'] = $searchVal;
        }

        if (!empty($filters['max_price'])) {
            $sql .= " AND COALESCE(pda.daily_price, p.base_price) <= :max_price";
            $params[':max_price'] = $filters['max_price'];
        }

        // Sorting
        $sort = $filters['sort'] ?? 'popular';
        switch ($sort) {
            case 'price_low':
                $sql .= " ORDER BY current_price ASC";
                break;
            case 'price_high':
                $sql .= " ORDER BY current_price DESC";
                break;
            case 'rating':
                $sql .= " ORDER BY p.rating DESC, p.reviews_count DESC";
                break;
            case 'freshness':
                $sql .= " ORDER BY p.harvest_freshness_hours ASC";
                break;
            default:
                $sql .= " ORDER BY is_available_today DESC, p.rating DESC, p.id DESC";
                break;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get single product detail by ID with full farmer & farm information
     */
    public static function getById(int $id): ?array {
        self::ensureTodayAvailability();
        $db = Database::getConnection();
        $today = date('Y-m-d');

        $stmt = $db->prepare("
            SELECT 
                p.*,
                c.slug as category_slug, c.name_en as category_name_en, c.name_ta as category_name_ta,
                f.id as farmer_id, f.rating as farmer_rating, f.reviews_count as farmer_reviews_count,
                f.farmer_code, f.verification_status as farmer_verification,
                u.full_name as farmer_name, u.phone as farmer_phone,
                fm.id as farm_id, fm.farm_name, fm.farm_name_ta, fm.about_story, fm.about_story_ta,
                fm.address as farm_address, fm.district as farm_district, fm.pincode as farm_pincode,
                fm.latitude as farm_lat, fm.longitude as farm_lng, fm.is_organic_certified, fm.organic_cert_number,
                fm.pickup_instructions, fm.banner_image as farm_banner,
                COALESCE(pda.daily_price, p.base_price) as current_price,
                COALESCE(pda.available_qty, 0) as today_available_qty,
                COALESCE(pda.remaining_qty, 0) as today_remaining_qty,
                COALESCE(pda.is_available, 0) as is_available_today,
                COALESCE(pda.harvest_time_notes, 'Harvested Fresh Today') as harvest_notes_en,
                COALESCE(pda.harvest_time_notes_ta, 'இன்று புதியதாக அறுவடை செய்யப்பட்டது') as harvest_notes_ta
            FROM products p
            JOIN categories c ON p.category_id = c.id
            JOIN farmers f ON p.farmer_id = f.id
            JOIN users u ON f.user_id = u.id
            JOIN farms fm ON fm.farmer_id = f.id
            LEFT JOIN product_daily_availability pda 
                ON pda.product_id = p.id AND pda.availability_date = :today
            WHERE p.id = :id
            LIMIT 1
        ");

        $stmt->execute([':id' => $id, ':today' => $today]);
        $product = $stmt->fetch();
        return $product ?: null;
    }

    /**
     * Get products by Farmer ID
     */
    public static function getByFarmer(int $farmerId): array {
        self::ensureTodayAvailability();
        $db = Database::getConnection();
        $today = date('Y-m-d');

        $stmt = $db->prepare("
            SELECT 
                p.*,
                c.name_en as category_name_en, c.name_ta as category_name_ta,
                COALESCE(pda.daily_price, p.base_price) as today_price,
                COALESCE(pda.available_qty, 0) as today_available_qty,
                COALESCE(pda.remaining_qty, 0) as today_remaining_qty,
                COALESCE(pda.is_available, 0) as is_available_today,
                pda.harvest_time_notes, pda.harvest_time_notes_ta
            FROM products p
            JOIN categories c ON p.category_id = c.id
            LEFT JOIN product_daily_availability pda 
                ON pda.product_id = p.id AND pda.availability_date = :today
            WHERE p.farmer_id = :farmer_id AND p.status != 'archived'
            ORDER BY p.id DESC
        ");
        $stmt->execute([':farmer_id' => $farmerId, ':today' => $today]);
        return $stmt->fetchAll();
    }

    /**
     * Farmer updates daily price, quantity, and availability
     */
    public static function updateDailyAvailability(int $farmerId, int $productId, array $data): array {
        $db = Database::getConnection();
        $today = $data['date'] ?? date('Y-m-d');

        // Verify farmer owns the product
        $checkStmt = $db->prepare("SELECT id, base_price FROM products WHERE id = :pid AND farmer_id = :fid LIMIT 1");
        $checkStmt->execute([':pid' => $productId, ':fid' => $farmerId]);
        $product = $checkStmt->fetch();

        if (!$product) {
            return ['success' => false, 'message' => 'Product not found or unauthorized.'];
        }

        $dailyPrice = (float)($data['daily_price'] ?? $product['base_price']);
        $availableQty = (float)($data['available_qty'] ?? 0);
        $isAvailable = !empty($data['is_available']) ? 1 : 0;
        $harvestNotesEn = $data['harvest_time_notes'] ?? 'Harvested Fresh Today';
        $harvestNotesTa = $data['harvest_time_notes_ta'] ?? 'இன்று புதியதாக அறுவடை செய்யப்பட்டது';

        // Check if row already exists for today (compatible with MySQL & all SQLite versions)
        $existStmt = $db->prepare("SELECT id FROM product_daily_availability WHERE product_id = :pid AND availability_date = :date LIMIT 1");
        $existStmt->execute([':pid' => $productId, ':date' => $today]);
        $existingId = $existStmt->fetchColumn();

        if ($existingId) {
            $stmt = $db->prepare("
                UPDATE product_daily_availability
                SET daily_price = :price,
                    available_qty = :qty,
                    remaining_qty = :rem_qty,
                    is_available = :avail,
                    harvest_time_notes = :notes_en,
                    harvest_time_notes_ta = :notes_ta,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':price' => $dailyPrice,
                ':qty' => $availableQty,
                ':rem_qty' => $availableQty,
                ':avail' => $isAvailable,
                ':notes_en' => $harvestNotesEn,
                ':notes_ta' => $harvestNotesTa,
                ':id' => (int)$existingId
            ]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO product_daily_availability 
                    (product_id, availability_date, daily_price, available_qty, remaining_qty, is_available, harvest_time_notes, harvest_time_notes_ta)
                VALUES 
                    (:pid, :date, :price, :qty, :rem_qty, :avail, :notes_en, :notes_ta)
            ");
            $stmt->execute([
                ':pid' => $productId,
                ':date' => $today,
                ':price' => $dailyPrice,
                ':qty' => $availableQty,
                ':rem_qty' => $availableQty,
                ':avail' => $isAvailable,
                ':notes_en' => $harvestNotesEn,
                ':notes_ta' => $harvestNotesTa
            ]);
        }

        Auth::logAudit(Auth::id(), 'UPDATE_DAILY_AVAILABILITY', 'product_daily_availability', $productId, [
            'date' => $today,
            'price' => $dailyPrice,
            'available_qty' => $availableQty,
            'is_available' => $isAvailable
        ]);

        return ['success' => true, 'message_en' => 'Daily availability & price updated successfully!', 'message_ta' => 'தினசரி இருப்பு மற்றும் விலை வெற்றிகரமாக புதுப்பிக்கப்பட்டது!'];
    }

    /**
     * Create new product
     */
    public static function create(int $farmerId, array $data): int {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            INSERT INTO products 
                (farmer_id, category_id, title_en, title_ta, description_en, description_ta, unit, unit_value, base_price, image_url, is_organic, harvest_freshness_hours, shelf_life_days, storage_type, min_order_qty, max_order_qty, status)
            VALUES 
                (:fid, :cid, :ten, :tta, :den, :dta, :unit, :uval, :price, :img, :org, :fresh, :shelf, :store, :minq, :maxq, 'active')
        ");

        $imgUrl = trim((string)($data['image_url'] ?? ''));
        if (empty($imgUrl) || preg_match('/^[a-zA-Z]:[\\\\\/]/', $imgUrl) || (!str_starts_with($imgUrl, '/') && !preg_match('/^https?:\/\//i', $imgUrl))) {
            $imgUrl = '/assets/images/products/tomatoes.jpg';
        }

        $stmt->execute([
            ':fid' => $farmerId,
            ':cid' => $data['category_id'],
            ':ten' => $data['title_en'],
            ':tta' => $data['title_ta'],
            ':den' => $data['description_en'] ?? '',
            ':dta' => $data['description_ta'] ?? '',
            ':unit' => $data['unit'] ?? 'kg',
            ':uval' => $data['unit_value'] ?? '1 kg',
            ':price' => $data['base_price'],
            ':img' => $imgUrl,
            ':org' => !empty($data['is_organic']) ? 1 : 0,
            ':fresh' => $data['harvest_freshness_hours'] ?? 24,
            ':shelf' => $data['shelf_life_days'] ?? 3,
            ':store' => $data['storage_type'] ?? 'ambient',
            ':minq' => $data['min_order_qty'] ?? 1,
            ':maxq' => $data['max_order_qty'] ?? 50
        ]);

        $productId = (int)$db->lastInsertId();

        // Also seed initial daily availability for today
        self::updateDailyAvailability($farmerId, $productId, [
            'date' => date('Y-m-d'),
            'daily_price' => $data['base_price'],
            'available_qty' => $data['available_qty'] ?? 20.0,
            'is_available' => 1
        ]);

        Auth::logAudit(Auth::id(), 'CREATE_PRODUCT', 'products', $productId, ['title' => $data['title_en']]);

        return $productId;
    }

    /**
     * Get all categories
     */
    public static function getCategories(): array {
        $db = Database::getConnection();
        return $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();
    }
}
