<?php
require_once __DIR__ . '/../layout/header.php';

use Agriva\Core\Auth;
use Agriva\Models\Order;

$user = Auth::user();
$customerId = $user['customer_profile']['id'] ?? 0;
$orders = Order::getByCustomer($customerId);
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <div>
      <h1 style="font-size: 2rem; font-weight: 800; color: var(--color-text-main);">My Farm Orders</h1>
      <p style="color: var(--color-text-muted);">Track your active fresh produce orders and historical deliveries.</p>
    </div>
    <a href="/catalog" class="btn btn-primary">
      <i class="fa-solid fa-basket-shopping"></i> Order More
    </a>
  </div>

  <?php if (empty($orders)): ?>
    <div class="card" style="text-align: center; padding: 4rem 2rem;">
      <i class="fa-solid fa-box-open fa-3x" style="color: var(--color-text-light); margin-bottom: 1rem;"></i>
      <h3 style="font-weight: 700; margin-bottom: 0.5rem;">No orders yet</h3>
      <p style="color: var(--color-text-muted); margin-bottom: 1.5rem;">Browse fresh vegetables, fruits, and dairy from certified farms.</p>
      <a href="/catalog" class="btn btn-primary">Start Shopping</a>
    </div>
  <?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
      <?php foreach ($orders as $ord): ?>
        <div class="card">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 1.2rem; font-weight: 800; color: var(--color-primary);"><?= htmlspecialchars($ord['order_number']) ?></span>
                <span class="badge <?= $ord['fulfillment_type'] === 'home_delivery' ? 'badge-primary' : 'badge-organic' ?>">
                  <i class="fa-solid <?= $ord['fulfillment_type'] === 'home_delivery' ? 'fa-truck-fast' : 'fa-person-walking' ?>"></i>
                  <?= $ord['fulfillment_type'] === 'home_delivery' ? 'Home Delivery' : 'Self Pickup at Farm' ?>
                </span>
              </div>
              <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-top: 0.2rem;">
                Placed on <?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?> • Payment: <?= ucfirst(str_replace('_', ' ', $ord['payment_method'])) ?> (<?= strtoupper($ord['payment_status']) ?>)
              </div>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
              <?php if ($ord['payment_method'] === 'online_card_upi' && $ord['payment_status'] !== 'paid'): ?>
                <a href="/payment?order_id=<?= $ord['id'] ?>" class="btn btn-accent btn-sm">
                  <i class="fa-solid fa-credit-card"></i> Pay Now (₹<?= number_format($ord['total_amount'], 2) ?>)
                </a>
              <?php endif; ?>
              <span class="badge <?= $ord['order_status'] === 'completed' ? 'badge-success' : ($ord['order_status'] === 'out_for_delivery' ? 'badge-warning' : 'badge-info') ?>" style="font-size: 0.85rem; padding: 0.35rem 0.8rem;">
                <?= ucfirst(str_replace('_', ' ', $ord['order_status'])) ?>
              </span>
              <a href="/orders/<?= $ord['id'] ?>" class="btn btn-primary btn-sm">
                View & Track <i class="fa-solid fa-arrow-right"></i>
              </a>
            </div>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; gap: 0.75rem; align-items: center;">
              <?php foreach ($ord['preview_items'] as $it): ?>
                <img src="<?= htmlspecialchars($it['image_url']) ?>" title="<?= htmlspecialchars($it['product_title_en']) ?>" style="width: 54px; height: 54px; border-radius: var(--radius-md); object-fit: cover; border: 1px solid var(--color-border);">
              <?php endforeach; ?>
            </div>

            <div style="text-align: right;">
              <div style="font-size: 0.85rem; color: var(--color-text-muted);">Total Order Amount</div>
              <div style="font-size: 1.4rem; font-weight: 800; color: var(--color-primary);">₹<?= number_format($ord['total_amount'], 2) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
