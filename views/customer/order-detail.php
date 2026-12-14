<?php
require_once __DIR__ . '/../layout/header.php';

use Agriva\Models\Order;
use Agriva\Core\Auth;

$orderId = (int)($id ?? $_GET['id'] ?? 1);
$order = Order::getById($orderId);

if (!$order) {
    echo "<div class='container' style='padding: 4rem 1.5rem; text-align: center;'><h2>Order Not Found</h2><a href='/customer/orders' class='btn btn-primary'>View Orders</a></div>";
    require_once __DIR__ . '/../layout/footer.php';
    exit;
}

$showReceiptHighlight = !empty($_GET['receipt']) && $order['payment_status'] === 'paid';
$isPaid = ($order['payment_status'] === 'paid');

// Compute Stepper progress step index (1 to 5)
$statusMap = [
    'placed' => 1,
    'confirmed' => 2,
    'ready_for_dispatch' => 3,
    'ready_for_pickup' => 3,
    'out_for_delivery' => 4,
    'completed' => 5,
    'cancelled' => 0
];
$currentStep = $statusMap[$order['order_status']] ?? 1;

// If delivery_status is further ahead, sync step accurately
if (!empty($order['delivery_status'])) {
    if ($order['delivery_status'] === 'delivered') $currentStep = max($currentStep, 5);
    elseif (in_array($order['delivery_status'], ['picked_up_from_farm', 'out_for_delivery'], true)) $currentStep = max($currentStep, 4);
    elseif (in_array($order['delivery_status'], ['assigned', 'partner_accepted', 'going_to_farm'], true)) $currentStep = max($currentStep, 3);
}

$progressPct = match ($currentStep) {
    1 => 20,
    2 => 45,
    3 => 65,
    4 => 85,
    5 => 100,
    default => 0
};

$liveHeadline = match ($currentStep) {
    1 => 'Order Placed — Waiting for Farm Confirmation',
    2 => 'Confirmed & Harvesting Fresh at Farm',
    3 => $order['fulfillment_type'] === 'home_delivery' ? 'Packed & Delivery Partner Assigned' : 'Packed & Ready for Farm Pickup',
    4 => 'Out for Delivery — On the Way to Your Doorstep!',
    5 => 'Delivered Successfully — Enjoy Your Fresh Harvest!',
    default => 'Order Cancelled'
};
?>

<style>
  @media print {
    .agriva-navbar, .floating-cart-btn, footer, .no-print { display: none !important; }
    body { background: #ffffff !important; }
    .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
  }
</style>

<div class="container" style="padding: 2.5rem 1.5rem;">
  <!-- Breadcrumb -->
  <div class="no-print" style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.25rem;">
    <a href="/">Home</a> / <a href="/customer/orders">My Orders</a> / <span><?= htmlspecialchars($order['order_number']) ?></span>
  </div>

  <?php if ($showReceiptHighlight): ?>
    <div class="no-print" style="background: linear-gradient(135deg, #065f46 0%, #0e5b42 100%); color: #ffffff; padding: 1.5rem 2rem; border-radius: var(--radius-lg); margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
      <div style="display: flex; align-items: center; gap: 1rem;">
        <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
          <i class="fa-solid fa-circle-check"></i>
        </div>
        <div>
          <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0;">Payment Successful! Receipt Generated</h2>
          <p style="margin: 0.2rem 0 0 0; font-size: 0.88rem; color: rgba(255,255,255,0.9);">
            <?php if (!empty($order['payment_utr'])): ?>
              UTR <strong><?= htmlspecialchars($order['payment_utr']) ?></strong> verified •
            <?php endif; ?>
            Live tracking is now active below.
          </p>
        </div>
      </div>
      <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
        <a href="/orders/<?= $order['id'] ?>/receipt-pdf" download="AGRIVA-Receipt-<?= htmlspecialchars($order['order_number']) ?>.pdf" class="btn btn-accent btn-sm">
          <i class="fa-solid fa-file-pdf"></i> Download PDF Receipt
        </a>
        <button type="button" class="btn btn-outline btn-sm" onclick="window.print()" style="color: #ffffff; border-color: rgba(255,255,255,0.5);">
          <i class="fa-solid fa-print"></i> Print
        </button>
        <a href="#live-tracking-card" class="btn btn-outline btn-sm" style="color: #ffffff; border-color: rgba(255,255,255,0.5);">
          <i class="fa-solid fa-location-crosshairs"></i> Track Order
        </a>
      </div>
    </div>
  <?php endif; ?>

  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
    <div>
      <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
        <h1 style="font-size: 2.1rem; font-weight: 800; color: var(--color-text-main); margin: 0;">
          Order #<?= htmlspecialchars($order['order_number']) ?>
        </h1>
        <span class="badge <?= $order['fulfillment_type'] === 'home_delivery' ? 'badge-primary' : 'badge-organic' ?>" style="font-size: 0.9rem;">
          <i class="fa-solid <?= $order['fulfillment_type'] === 'home_delivery' ? 'fa-truck-fast' : 'fa-person-walking' ?>"></i>
          <?= $order['fulfillment_type'] === 'home_delivery' ? 'Home Delivery' : 'Self Pickup at Farm' ?>
        </span>
        <span class="badge <?= $isPaid ? 'badge-success' : 'badge-warning' ?>" style="font-size: 0.85rem;">
          <?= $isPaid ? 'PAID' : strtoupper($order['payment_status']) ?>
        </span>
      </div>
      <p style="color: var(--color-text-muted); font-size: 0.95rem; margin-top: 0.35rem;">
        Placed on <?= date('d F Y, h:i A', strtotime($order['created_at'])) ?>
      </p>
    </div>

    <!-- Handover Verification Code Box -->
    <?php if ($order['fulfillment_type'] === 'home_delivery' && !empty($order['delivery_handover_otp'])): ?>
      <div style="background: var(--color-primary-subtle); border: 2px dashed var(--color-primary); padding: 1rem 1.75rem; border-radius: var(--radius-lg); text-align: center;">
        <div style="font-size: 0.78rem; font-weight: 700; color: var(--color-primary); text-transform: uppercase; letter-spacing: 0.05em;">
          Delivery Handover OTP
        </div>
        <div style="font-size: 1.8rem; font-weight: 900; color: var(--color-primary); letter-spacing: 0.15em;">
          <?= htmlspecialchars($order['delivery_handover_otp']) ?>
        </div>
        <div style="font-size: 0.75rem; color: var(--color-text-muted);">Share with delivery driver upon arrival</div>
      </div>
    <?php endif; ?>
  </div>

  <!-- LIVE FOOD / HARVEST TRACKING CARD -->
  <div class="card" id="live-tracking-card" style="margin-bottom: 2.5rem; padding: 2rem; border-top: 4px solid var(--color-primary);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <div style="display: flex; align-items: center; gap: 0.6rem;">
          <span style="width: 10px; height: 10px; border-radius: 50%; background: <?= $currentStep === 0 ? '#ef4444' : '#22c55e' ?>; display: inline-block;"></span>
          <span style="font-size: 0.78rem; text-transform: uppercase; font-weight: 800; color: var(--color-primary); letter-spacing: 0.06em;">
            Live Produce & Delivery Tracking
          </span>
        </div>
        <h3 id="live-tracking-headline" style="font-size: 1.35rem; font-weight: 800; margin: 0.35rem 0 0 0;">
          <?= htmlspecialchars($liveHeadline) ?>
        </h3>
      </div>

      <div class="no-print" style="display: flex; align-items: center; gap: 0.75rem;">
        <span id="live-sync-time" style="font-size: 0.78rem; color: var(--color-text-muted);">
          Live sync active
        </span>
        <button type="button" class="btn btn-outline btn-sm" onclick="refreshLiveTracking(true)">
          <i class="fa-solid fa-rotate"></i> Refresh
        </button>
      </div>
    </div>

    <!-- Animated Progress Bar -->
    <div style="background: var(--color-surface-subtle); height: 10px; border-radius: 999px; overflow: hidden; margin-bottom: 1.75rem;">
      <div id="live-progress-bar" style="width: <?= $progressPct ?>%; height: 100%; background: linear-gradient(90deg, #16a34a 0%, #0e5b42 100%); border-radius: 999px; transition: width 0.5s ease;"></div>
    </div>

    <!-- Stepper Timeline -->
    <div class="timeline-stepper" id="tracking-stepper">
      <div class="step-item <?= $currentStep >= 1 ? ($currentStep == 1 ? 'active' : 'completed') : '' ?>" data-step="1">
        <div class="step-circle"><i class="fa-solid fa-file-invoice"></i></div>
        <div class="step-label">Order Placed</div>
        <div class="step-time"><?= date('h:i A', strtotime($order['created_at'])) ?></div>
      </div>

      <div class="step-item <?= $currentStep >= 2 ? ($currentStep == 2 ? 'active' : 'completed') : '' ?>" data-step="2">
        <div class="step-circle"><i class="fa-solid fa-tractor"></i></div>
        <div class="step-label">Farm Packing</div>
        <div class="step-time" data-step-time="2"><?= $currentStep >= 2 ? 'Confirmed' : 'Pending' ?></div>
      </div>

      <div class="step-item <?= $currentStep >= 3 ? ($currentStep == 3 ? 'active' : 'completed') : '' ?>" data-step="3">
        <div class="step-circle"><i class="fa-solid <?= $order['fulfillment_type'] === 'home_delivery' ? 'fa-box-open' : 'fa-map-pin' ?>"></i></div>
        <div class="step-label"><?= $order['fulfillment_type'] === 'home_delivery' ? 'Dispatch Assigned' : 'Ready at Farm' ?></div>
        <div class="step-time" data-step-time="3"><?= $currentStep >= 3 ? 'Ready' : 'Pending' ?></div>
      </div>

      <div class="step-item <?= $currentStep >= 4 ? ($currentStep == 4 ? 'active' : 'completed') : '' ?>" data-step="4">
        <div class="step-circle"><i class="fa-solid fa-truck-fast"></i></div>
        <div class="step-label">Out for Delivery</div>
        <div class="step-time" data-step-time="4"><?= $currentStep >= 4 ? 'On the Way' : 'Pending' ?></div>
      </div>

      <div class="step-item <?= $currentStep >= 5 ? 'completed' : '' ?>" data-step="5">
        <div class="step-circle"><i class="fa-solid fa-circle-check"></i></div>
        <div class="step-label">Delivered</div>
        <div class="step-time" data-step-time="5"><?= $currentStep >= 5 ? 'Completed' : 'Pending' ?></div>
      </div>
    </div>

    <?php if ($order['fulfillment_type'] === 'home_delivery'): ?>
      <div style="margin-top: 1.5rem; padding: 1rem 1.25rem; background: var(--color-surface-subtle); border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.85rem;">
          <div style="width: 42px; height: 42px; border-radius: 50%; background: var(--color-primary-subtle); color: var(--color-primary); display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
            <i class="fa-solid fa-motorcycle"></i>
          </div>
          <div id="live-driver-info">
            <?php if (!empty($order['delivery_partner_name'])): ?>
              <div style="font-weight: 800; font-size: 0.95rem;">
                Partner: <?= htmlspecialchars($order['delivery_partner_name']) ?> (<?= htmlspecialchars($order['delivery_partner_phone']) ?>)
              </div>
              <div style="font-size: 0.8rem; color: var(--color-text-muted);">
                <?= strtoupper(str_replace('_', ' ', $order['vehicle_type'] ?? 'Two Wheeler')) ?>
                <?= !empty($order['vehicle_number']) ? ' • ' . htmlspecialchars($order['vehicle_number']) : '' ?>
                • Status: <strong><?= ucwords(str_replace('_', ' ', $order['delivery_status'] ?? 'assigned')) ?></strong>
              </div>
            <?php else: ?>
              <div style="font-weight: 700; font-size: 0.95rem;">Matching nearest delivery partner...</div>
              <div style="font-size: 0.8rem; color: var(--color-text-muted);">Status: <?= ucwords(str_replace('_', ' ', $order['delivery_status'] ?? 'searching_partner')) ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-primary);">
          <i class="fa-solid fa-clock"></i>
          <?= $currentStep === 5 ? 'Delivered' : 'Est. Delivery: Same-Day Fresh Window' ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- OFFICIAL PAYMENT RECEIPT CARD -->
  <div class="card" id="official-receipt-card" style="margin-bottom: 2.5rem; border: 1.5px solid var(--color-border);">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px dashed var(--color-border); padding-bottom: 1.25rem; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <div style="font-size: 0.78rem; font-weight: 800; color: var(--color-primary); text-transform: uppercase; letter-spacing: 0.08em;">
          AGRIVA OFFICIAL RECEIPT
        </div>
        <h3 style="font-size: 1.35rem; font-weight: 800; margin: 0.25rem 0;">
          Receipt #RCPT-<?= htmlspecialchars($order['order_number']) ?>
        </h3>
        <div style="font-size: 0.82rem; color: var(--color-text-muted);">
          Paid By: <strong><?= htmlspecialchars($order['payment_payer_name'] ?: $order['customer_name']) ?></strong>
          • Date: <?= !empty($order['payment_paid_at']) ? date('d M Y, h:i A', strtotime($order['payment_paid_at'])) : date('d M Y, h:i A', strtotime($order['created_at'])) ?>
        </div>
      </div>

      <div style="text-align: right;">
        <span class="badge <?= $isPaid ? 'badge-success' : 'badge-warning' ?>" style="font-size: 0.85rem; padding: 0.4rem 0.85rem;">
          <?= $isPaid ? '✓ PAYMENT CONFIRMED' : strtoupper($order['payment_status']) ?>
        </span>
        <?php if (!empty($order['payment_utr'])): ?>
          <div style="font-family: monospace; font-size: 0.85rem; font-weight: 800; margin-top: 0.4rem; color: var(--color-primary);">
            UTR: <?= htmlspecialchars($order['payment_utr']) ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($order['payment_txn_ref'])): ?>
          <div style="font-family: monospace; font-size: 0.75rem; color: var(--color-text-muted);">
            Ref: <?= htmlspecialchars($order['payment_txn_ref']) ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
      <div style="font-size: 0.9rem; color: var(--color-text-muted);">
        Products: <strong>₹<?= number_format((float)$order['total_products_amount'], 2) ?></strong>
        &nbsp;•&nbsp; Delivery: <strong>₹<?= number_format((float)$order['delivery_fee'], 2) ?></strong>
        &nbsp;•&nbsp; Platform Fee: <strong>₹<?= number_format((float)$order['platform_fee'], 2) ?></strong>
      </div>
      <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
        <div style="font-size: 1.35rem; font-weight: 900; color: var(--color-primary);">
          Total <?= $isPaid ? 'Paid' : 'Payable' ?>: ₹<?= number_format((float)$order['total_amount'], 2) ?>
        </div>
        <a href="/orders/<?= $order['id'] ?>/receipt-pdf" download="AGRIVA-Receipt-<?= htmlspecialchars($order['order_number']) ?>.pdf" class="btn btn-primary btn-sm no-print">
          <i class="fa-solid fa-file-pdf"></i> Download PDF Receipt
        </a>
        <button type="button" class="btn btn-outline btn-sm no-print" onclick="window.print()">
          <i class="fa-solid fa-print"></i> Print
        </button>
      </div>
    </div>
  </div>

  <div style="display: grid; grid-template-columns: 1fr 380px; gap: 2.5rem;">
    <!-- Left: Sub Orders by Farmer -->
    <div>
      <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 1.25rem;">
        Farmer-Wise Harvest Breakdown (<?= count($order['farmer_orders']) ?> Farms)
      </h3>

      <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <?php foreach ($order['farmer_orders'] as $sub): ?>
          <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
              <div>
                <div style="font-weight: 800; font-size: 1.1rem; color: var(--color-primary);">
                  <i class="fa-solid fa-tractor"></i> <?= htmlspecialchars($sub['farm_name']) ?>
                </div>
                <div style="font-size: 0.82rem; color: var(--color-text-muted);">
                  Farmer: <?= htmlspecialchars($sub['farmer_name']) ?> (<?= htmlspecialchars($sub['farmer_phone']) ?>) • <?= htmlspecialchars($sub['farm_district']) ?>
                </div>
              </div>

              <div style="text-align: right;">
                <span class="badge <?= $sub['status'] === 'completed' ? 'badge-success' : 'badge-primary' ?>">
                  <?= ucfirst($sub['status']) ?>
                </span>
                <?php if ($order['fulfillment_type'] === 'self_pickup'): ?>
                  <div style="font-size: 0.8rem; font-weight: 700; color: var(--color-accent); margin-top: 0.3rem;">
                    Pickup PIN: <?= htmlspecialchars($sub['pickup_pin']) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- Items -->
            <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1rem;">
              <?php foreach ($sub['items'] as $item): ?>
                <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.95rem;">
                  <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <img src="<?= htmlspecialchars($item['image_url']) ?>" style="width: 44px; height: 44px; border-radius: var(--radius-sm); object-fit: cover;">
                    <div>
                      <div style="font-weight: 700;"><?= htmlspecialchars($item['product_title_en']) ?></div>
                      <div style="font-size: 0.8rem; color: var(--color-text-muted);">
                        <?= $item['quantity'] ?> <?= htmlspecialchars($item['unit']) ?> × ₹<?= number_format($item['unit_price'], 2) ?>
                      </div>
                    </div>
                  </div>
                  <div style="font-weight: 800;">₹<?= number_format($item['item_subtotal'], 2) ?></div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Review Button if completed -->
            <?php if ($order['order_status'] === 'completed'): ?>
              <div class="no-print" style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed var(--color-border); display: flex; justify-content: flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick="openReviewModal(<?= $sub['farmer_id'] ?>, '<?= htmlspecialchars($sub['farm_name']) ?>')">
                  <i class="fa-solid fa-star" style="color: #d97706;"></i> Write Farmer Review
                </button>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Right: Summary & Fulfillment info -->
    <div>
      <!-- Delivery / Pickup Info -->
      <div class="card" style="margin-bottom: 1.5rem;">
        <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">
          <?= $order['fulfillment_type'] === 'home_delivery' ? 'Delivery Information' : 'Pickup Instructions' ?>
        </h4>

        <?php if ($order['fulfillment_type'] === 'home_delivery'): ?>
          <p style="font-size: 0.9rem; color: var(--color-text-main); margin-bottom: 0.5rem;">
            <strong>Address:</strong> <?= htmlspecialchars($order['delivery_address']) ?>, <?= htmlspecialchars($order['delivery_city']) ?> - <?= htmlspecialchars($order['delivery_pincode']) ?>
          </p>
          <?php if (!empty($order['delivery_partner_name'])): ?>
            <div style="background: var(--color-surface-subtle); padding: 0.75rem; border-radius: var(--radius-sm); margin-top: 1rem; font-size: 0.85rem;">
              <strong>Delivery Driver:</strong> <?= htmlspecialchars($order['delivery_partner_name']) ?> (<?= htmlspecialchars($order['delivery_partner_phone']) ?>)
            </div>
          <?php endif; ?>
        <?php else: ?>
          <p style="font-size: 0.9rem; color: var(--color-text-main);">
            Please visit the farm during open hours (7:00 AM - 6:30 PM) and show your <strong>Pickup PIN</strong> to collect the packed basket.
          </p>
        <?php endif; ?>
      </div>

      <!-- Payment Ledger -->
      <div class="card">
        <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">Financial Summary</h4>
        <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.95rem; margin-bottom: 1rem;">
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Products Subtotal</span>
            <span>₹<?= number_format($order['total_products_amount'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Delivery Fee</span>
            <span>₹<?= number_format($order['delivery_fee'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Platform Convenience Fee</span>
            <span>₹<?= number_format($order['platform_fee'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 1.25rem; color: var(--color-primary); padding-top: 0.5rem; border-top: 1px dashed var(--color-border);">
            <span>Total <?= $isPaid ? 'Paid' : 'Payable' ?></span>
            <span>₹<?= number_format($order['total_amount'], 2) ?></span>
          </div>
        </div>

        <div style="background: var(--color-surface-subtle); padding: 0.85rem; border-radius: var(--radius-sm); font-size: 0.85rem;">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <strong>Payment:</strong>
            <?php 
              $pBadgeClass = 'badge-success';
              if ($order['payment_status'] === 'initiated') $pBadgeClass = 'badge-warning';
              elseif ($order['payment_status'] === 'verification_pending') $pBadgeClass = 'badge-info';
              elseif ($order['payment_status'] === 'failed') $pBadgeClass = 'badge-danger';
              elseif ($order['payment_status'] === 'cancelled') $pBadgeClass = 'badge-outline';
            ?>
            <span class="badge <?= $pBadgeClass ?>"><?= strtoupper($order['payment_status']) ?></span>
          </div>
          <div style="font-size: 0.75rem; color: var(--color-text-muted); margin-top: 0.25rem;">
            Method: <?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?>
          </div>

          <?php if ($order['payment_method'] === 'online_card_upi' && $order['payment_status'] !== 'paid'): ?>
            <a href="/payment?order_id=<?= $order['id'] ?>" class="btn btn-accent btn-sm no-print" style="width: 100%; margin-top: 0.75rem; justify-content: center; text-align: center;">
              <i class="fa-solid fa-qrcode"></i> Complete Online Payment (QR / UTR)
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Review Modal -->
<div class="modal-overlay" id="review-modal">
  <div class="modal-card">
    <button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
    <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 0.5rem;">Rate & Review Farm Harvest</h3>
    <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.5rem;" id="review-farm-title">Review for Farm</p>

    <form id="review-form" onsubmit="submitReview(event)">
      <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
      <input type="hidden" id="modal-farmer-id" name="farmer_id" value="">

      <div class="form-group">
        <label class="form-label">Your Rating</label>
        <select name="rating" class="form-control">
          <option value="5">★★★★★ - Excellent 5 Stars</option>
          <option value="4">★★★★☆ - Very Good 4 Stars</option>
          <option value="3">★★★☆☆ - Average 3 Stars</option>
          <option value="2">★★☆☆☆ - Poor 2 Stars</option>
          <option value="1">★☆☆☆☆ - Bad 1 Star</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Review in English</label>
        <textarea name="comment_en" class="form-control" rows="3" placeholder="How was the freshness and taste of the produce?"></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">விமர்சனம் (தமிழ் - விருப்பத்தேர்வு)</label>
        <textarea name="comment_ta" class="form-control" rows="2" placeholder="பொருட்களின் தரம் மற்றும் சுவை எப்படி இருந்தது?"></textarea>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">
        Submit Verified Review
      </button>
    </form>
  </div>
</div>

<script>
const TRACKING_ORDER_ID = <?= (int)$order['id'] ?>;
const STEP_MAP = {
  placed: 1,
  confirmed: 2,
  ready_for_dispatch: 3,
  ready_for_pickup: 3,
  out_for_delivery: 4,
  completed: 5,
  cancelled: 0
};

async function refreshLiveTracking(showToast = false) {
  try {
    const res = await fetch(`/api/orders/${TRACKING_ORDER_ID}`);
    const data = await res.json();
    if (!data.success || !data.order) return;

    const ord = data.order;
    let step = STEP_MAP[ord.order_status] ?? 1;
    if (ord.delivery_status === 'delivered') step = Math.max(step, 5);
    else if (['picked_up_from_farm', 'out_for_delivery'].includes(ord.delivery_status)) step = Math.max(step, 4);
    else if (['assigned', 'partner_accepted', 'going_to_farm'].includes(ord.delivery_status)) step = Math.max(step, 3);

    const pctMap = { 1: 20, 2: 45, 3: 65, 4: 85, 5: 100, 0: 0 };
    const bar = document.getElementById('live-progress-bar');
    if (bar) bar.style.width = `${pctMap[step] ?? 20}%`;

    const headlines = {
      1: 'Order Placed — Waiting for Farm Confirmation',
      2: 'Confirmed & Harvesting Fresh at Farm',
      3: ord.fulfillment_type === 'home_delivery' ? 'Packed & Delivery Partner Assigned' : 'Packed & Ready for Farm Pickup',
      4: 'Out for Delivery — On the Way to Your Doorstep!',
      5: 'Delivered Successfully — Enjoy Your Fresh Harvest!',
      0: 'Order Cancelled'
    };
    const hl = document.getElementById('live-tracking-headline');
    if (hl) hl.textContent = headlines[step] || hl.textContent;

    document.querySelectorAll('#tracking-stepper .step-item').forEach(el => {
      const s = parseInt(el.dataset.step, 10);
      el.classList.remove('active', 'completed');
      if (step >= s && step > 0) {
        el.classList.add(step === s && step < 5 ? 'active' : 'completed');
      }
    });

    const driverBox = document.getElementById('live-driver-info');
    if (driverBox && ord.fulfillment_type === 'home_delivery') {
      if (ord.delivery_partner_name) {
        driverBox.innerHTML = `
          <div style="font-weight: 800; font-size: 0.95rem;">Partner: ${ord.delivery_partner_name} (${ord.delivery_partner_phone || ''})</div>
          <div style="font-size: 0.8rem; color: var(--color-text-muted);">Status: <strong>${(ord.delivery_status || 'assigned').replaceAll('_', ' ')}</strong></div>
        `;
      }
    }

    const syncEl = document.getElementById('live-sync-time');
    if (syncEl) syncEl.textContent = `Updated ${new Date().toLocaleTimeString()}`;

    if (showToast) {
      AgrivaApp.showToast('info', 'Tracking Updated', headlines[step] || 'Order status synced.');
    }
  } catch (err) {
    // silent polling catch
  }
}

document.addEventListener('DOMContentLoaded', () => {
  setInterval(() => refreshLiveTracking(false), 5000);
  <?php if ($showReceiptHighlight): ?>
  const dlKey = 'agriva_pdf_dl_' + TRACKING_ORDER_ID;
  if (!sessionStorage.getItem(dlKey)) {
    sessionStorage.setItem(dlKey, '1');
    setTimeout(() => {
      const a = document.createElement('a');
      a.href = `/orders/${TRACKING_ORDER_ID}/receipt-pdf`;
      a.download = `AGRIVA-Receipt-<?= htmlspecialchars($order['order_number']) ?>.pdf`;
      document.body.appendChild(a);
      a.click();
      a.remove();
    }, 600);
  }
  <?php endif; ?>
});

function openReviewModal(farmerId, farmName) {
  document.getElementById('modal-farmer-id').value = farmerId;
  document.getElementById('review-farm-title').textContent = `Review for ${farmName}`;
  document.getElementById('review-modal').classList.add('open');
}

async function submitReview(e) {
  e.preventDefault();
  const formData = new FormData(document.getElementById('review-form'));

  try {
    const res = await fetch('/api/reviews/submit', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      AgrivaApp.showToast('success', 'Thank you!', data.message);
      document.getElementById('review-modal').classList.remove('open');
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
