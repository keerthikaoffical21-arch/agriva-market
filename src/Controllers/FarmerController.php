<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Database;
use Agriva\Core\Response;
use Agriva\Models\Product;
use Agriva\Models\Order;
use Agriva\Models\Settlement;
use Agriva\Models\Review;

class FarmerController {
    private function resolveFarmer(): array {
        $user = Auth::user();
        $farmer = $user['farmer_profile'] ?? null;
        if (!empty($farmer['id'])) {
            return $farmer;
        }
        if (Auth::role() === 'super_admin') {
            $db = Database::getConnection();
            $row = $db->query("
                SELECT f.*, fm.id as farm_id, fm.farm_name, fm.farm_name_ta, fm.district, fm.is_organic_certified
                FROM farmers f
                LEFT JOIN farms fm ON fm.farmer_id = f.id
                ORDER BY f.id ASC LIMIT 1
            ")->fetch();
            if ($row) return $row;
        }
        return ['id' => 0, 'farm_name' => 'AGRIVA Farm', 'verification_status' => 'verified'];
    }

    public function dashboard(): void {
        $farmer = $this->resolveFarmer();
        $farmerId = (int)$farmer['id'];

        $products = Product::getByFarmer($farmerId);
        $orders = Order::getByFarmer($farmerId);
        $settlements = Settlement::getByFarmer($farmerId);
        $reviews = Review::getByFarmer($farmerId);

        Response::render('farmer/dashboard', [
            'products' => $products,
            'orders' => $orders,
            'settlements' => $settlements,
            'reviews' => $reviews,
            'farmer' => $farmer
        ]);
    }

    public function dailyAvailability(): void {
        $farmer = $this->resolveFarmer();
        $products = Product::getByFarmer((int)$farmer['id']);

        Response::render('farmer/daily-availability', [
            'products' => $products,
            'farmer' => $farmer
        ]);
    }

    public function products(): void {
        $farmer = $this->resolveFarmer();
        $products = Product::getByFarmer((int)$farmer['id']);
        $categories = Product::getCategories();

        Response::render('farmer/products', [
            'products' => $products,
            'categories' => $categories,
            'farmer' => $farmer
        ]);
    }

    public function orders(): void {
        $farmer = $this->resolveFarmer();
        $orders = Order::getByFarmer((int)$farmer['id']);

        Response::render('farmer/orders', [
            'orders' => $orders,
            'farmer' => $farmer
        ]);
    }

    public function settlements(): void {
        $farmer = $this->resolveFarmer();
        $settlements = Settlement::getByFarmer((int)$farmer['id']);

        Response::render('farmer/settlements', [
            'settlements' => $settlements,
            'farmer' => $farmer
        ]);
    }
}
