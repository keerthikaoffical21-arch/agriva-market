<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Database;
use Agriva\Core\Response;
use Agriva\Models\Product;
use Agriva\Models\Review;

class ProductController {
    public function listApi(): void {
        $filters = [
            'category' => $_GET['category'] ?? null,
            'organic_only' => !empty($_GET['organic_only']),
            'in_stock_only' => !empty($_GET['in_stock_only']),
            'farmer_id' => !empty($_GET['farmer_id']) ? (int)$_GET['farmer_id'] : null,
            'search' => trim($_GET['search'] ?? ''),
            'max_price' => !empty($_GET['max_price']) ? (float)$_GET['max_price'] : null,
            'sort' => $_GET['sort'] ?? 'popular'
        ];

        $products = Product::getAllAvailable($filters);
        Response::json(['success' => true, 'products' => $products, 'count' => count($products)]);
    }

    public function detailApi(string $id): void {
        $product = Product::getById((int)$id);
        if (!$product) {
            Response::error('Product not found.', 'பொருள் கிடைக்கவில்லை.', [], 404);
        }

        $reviews = Review::getByProduct((int)$id);
        Response::json(['success' => true, 'product' => $product, 'reviews' => $reviews]);
    }

    private function resolveFarmerId(): int {
        $user = Auth::user();
        $farmerId = (int)($user['farmer_profile']['id'] ?? ($_POST['farmer_id'] ?? 0));
        if ($farmerId <= 0 && Auth::role() === 'super_admin') {
            $db = Database::getConnection();
            $farmerId = (int)$db->query("SELECT id FROM farmers ORDER BY id ASC LIMIT 1")->fetchColumn();
        }
        return $farmerId;
    }

    public function updateDailyAvailability(): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['farmer', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $farmerId = $this->resolveFarmerId();
        $productId = (int)($_POST['product_id'] ?? 0);

        if (!$productId || !$farmerId) {
            Response::error('Missing product ID.', 'பொருள் எண் இல்லை.');
        }

        $res = Product::updateDailyAvailability($farmerId, $productId, [
            'daily_price' => $_POST['daily_price'] ?? null,
            'available_qty' => $_POST['available_qty'] ?? null,
            'is_available' => isset($_POST['is_available']) ? (int)$_POST['is_available'] : 1,
            'harvest_time_notes' => $_POST['harvest_time_notes'] ?? 'Harvested Fresh Today',
            'harvest_time_notes_ta' => $_POST['harvest_time_notes_ta'] ?? 'இன்று புதியதாக அறுவடை செய்யப்பட்டது'
        ]);

        if ($res['success']) {
            Response::success($res['message_en'], $res['message_ta']);
        } else {
            Response::error($res['message'], $res['message']);
        }
    }

    public function createProduct(): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['farmer', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $farmerId = $this->resolveFarmerId();
        if ($farmerId <= 0) {
            Response::error('Farmer profile not found.', 'விவசாயி கணக்கு கிடைக்கவில்லை.');
        }

        $titleEn = trim($_POST['title_en'] ?? '');
        $titleTa = trim($_POST['title_ta'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 1);
        $basePrice = (float)($_POST['base_price'] ?? 0.0);

        if (empty($titleEn) || empty($titleTa) || $basePrice <= 0) {
            Response::error('Please fill product title and valid base price.', 'பொருளின் பெயர் மற்றும் சரியான விலையை உள்ளிடவும்.');
        }

        $productId = Product::create($farmerId, [
            'category_id' => $categoryId,
            'title_en' => $titleEn,
            'title_ta' => $titleTa,
            'description_en' => $_POST['description_en'] ?? '',
            'description_ta' => $_POST['description_ta'] ?? '',
            'unit' => $_POST['unit'] ?? 'kg',
            'unit_value' => $_POST['unit_value'] ?? '1 kg',
            'base_price' => $basePrice,
            'image_url' => !empty($_POST['image_url']) ? $_POST['image_url'] : '/assets/images/products/tomatoes.jpg',
            'is_organic' => !empty($_POST['is_organic']),
            'available_qty' => (float)($_POST['available_qty'] ?? 25.0)
        ]);

        Response::success('New product added to your farm catalog!', 'புதிய பொருள் பண்ணை பட்டியலில் சேர்க்கப்பட்டது!', [
            'product_id' => $productId
        ]);
    }
}
