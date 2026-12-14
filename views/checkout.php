<?php
use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Core\Session;

if (!Auth::isLoggedIn()) {
    Response::redirect('/login?redirect=/checkout');
}

require_once __DIR__ . '/layout/header.php';

$user = Auth::user();
$isLoggedIn = Auth::isLoggedIn();
$customerProfile = $user['customer_profile'] ?? [];
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 0.5rem;">
    Harvest Cart & Checkout
  </h1>
  <p style="color: var(--color-text-muted); margin-bottom: 2rem;">
    Review fresh items, choose fulfillment mode, and confirm your order directly with the farmers.
  </p>

  <div id="empty-cart-view" style="display: none; text-align: center; padding: 4rem 2rem; background: var(--color-surface); border-radius: var(--radius-lg); border: 1px solid var(--color-border);">
    <i class="fa-solid fa-basket-shopping fa-3x" style="color: var(--color-text-light); margin-bottom: 1.25rem;"></i>
    <h3 style="font-size: 1.4rem; font-weight: 700; margin-bottom: 0.5rem;">Your harvest cart is empty</h3>
    <p style="color: var(--color-text-muted); margin-bottom: 1.5rem;">Explore today's fresh harvests directly from verified farms.</p>
    <a href="/catalog" class="btn btn-primary">Browse Fresh Produce</a>
  </div>

  <div id="checkout-content-grid" style="display: grid; grid-template-columns: 1fr 420px; gap: 2.5rem;">
    <!-- Left Column: Items by Farmer & Fulfillment Selection -->
    <div>
      <!-- 1. Cart Items Container -->
      <div class="card" style="margin-bottom: 2rem;">
        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between;">
          <span>Items in Your Cart</span>
          <button type="button" class="btn btn-outline btn-sm" onclick="AgrivaCart.clear(); renderCheckout();" style="color: var(--color-danger); border-color: var(--color-danger-subtle);">Clear All</button>
        </h3>

        <div id="cart-items-list" style="display: flex; flex-direction: column; gap: 1rem;">
          <!-- Dynamically populated by JS -->
        </div>
      </div>

      <!-- 2. Fulfillment Selector -->
      <div class="card" style="margin-bottom: 2rem;">
        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1rem;">
          Choose Fulfillment Method
        </h3>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
          <!-- Option: Home Delivery -->
          <label style="border: 2px solid var(--color-primary); background: var(--color-primary-subtle); border-radius: var(--radius-md); padding: 1.25rem; cursor: pointer; display: flex; flex-direction: column; gap: 0.5rem;" id="label-home-delivery">
            <div style="display: flex; align-items: center; justify-content: space-between;">
              <div style="font-weight: 700; font-size: 1.05rem; display: flex; align-items: center; gap: 0.5rem;">
                <input type="radio" name="fulfillment_type" value="home_delivery" checked onchange="toggleFulfillment('home_delivery')">
                <i class="fa-solid fa-truck-fast"></i> Home Delivery
              </div>
              <span class="badge badge-primary">₹35.00</span>
            </div>
            <p style="font-size: 0.82rem; color: var(--color-text-muted); line-height: 1.4;">
              Doorstep delivery by partner with Live Tracking and Handover OTP.
            </p>
          </label>

          <!-- Option: Self Pickup -->
          <label style="border: 2px solid var(--color-border); background: var(--color-surface); border-radius: var(--radius-md); padding: 1.25rem; cursor: pointer; display: flex; flex-direction: column; gap: 0.5rem;" id="label-self-pickup">
            <div style="display: flex; align-items: center; justify-content: space-between;">
              <div style="font-weight: 700; font-size: 1.05rem; display: flex; align-items: center; gap: 0.5rem;">
                <input type="radio" name="fulfillment_type" value="self_pickup" onchange="toggleFulfillment('self_pickup')">
                <i class="fa-solid fa-person-walking"></i> Farm Pickup
              </div>
              <span class="badge badge-organic">FREE (₹0)</span>
            </div>
            <p style="font-size: 0.82rem; color: var(--color-text-muted); line-height: 1.4;">
              Collect directly from the farmer. Pay directly at the farm counter.
            </p>
          </label>
        </div>

        <!-- Home Delivery Address Form -->
        <div id="home-delivery-fields">
          <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.75rem;">Delivery Destination</h4>
          <div class="form-group">
            <label class="form-label">Street Address & Landmark</label>
            <input type="text" id="deliv-address" class="form-control" placeholder="House/Flat No, Apartment, Street" value="<?= htmlspecialchars($customerProfile['default_address'] ?? 'Flat 4B, Emerald Heights, Race Course Road') ?>">
          </div>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group">
              <label class="form-label">City / Town</label>
              <input type="text" id="deliv-city" class="form-control" value="<?= htmlspecialchars($customerProfile['city'] ?? 'Coimbatore') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Pincode</label>
              <input type="text" id="deliv-pincode" class="form-control" value="<?= htmlspecialchars($customerProfile['pincode'] ?? '641018') ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Delivery Notes for Driver</label>
            <input type="text" id="deliv-instructions" class="form-control" placeholder="e.g. Ring bell, leave with security, call upon arrival">
          </div>
        </div>

        <!-- Self Pickup Instructions Box -->
        <div id="self-pickup-fields" style="display: none; background: var(--color-surface-subtle); padding: 1.25rem; border-radius: var(--radius-md); border-left: 4px solid var(--color-sprout-dark);">
          <h4 style="font-size: 1rem; font-weight: 700; color: var(--color-sprout-dark); margin-bottom: 0.5rem;">
            <i class="fa-solid fa-map-pin"></i> Farm Pickup Details
          </h4>
          <p style="font-size: 0.88rem; color: var(--color-text-main); line-height: 1.5;">
            Upon order confirmation, you will receive a <strong>4-digit Pickup PIN</strong> and direct farm coordinates. You can arrive at the farm anytime during open hours (7:00 AM - 6:30 PM).
          </p>
        </div>
      </div>
    </div>

    <!-- Right Column: Order Ledger & Payment Selector -->
    <div>
      <div class="card" style="position: sticky; top: 90px;">
        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem;">
          Payment & Total
        </h3>

        <!-- Financial Breakdown -->
        <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.95rem; margin-bottom: 1.5rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--color-border);">
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Products Subtotal</span>
            <span style="font-weight: 700;" id="summary-subtotal">₹0.00</span>
          </div>
          <div style="display: flex; justify-content: space-between;" id="summary-delivery-row">
            <span style="color: var(--color-text-muted);">AGRIVA Delivery Fee</span>
            <span style="font-weight: 700;" id="summary-delivery">₹35.00</span>
          </div>
          <div style="display: flex; justify-content: space-between;" id="summary-platform-row">
            <span style="color: var(--color-text-muted);">Platform Convenience Fee</span>
            <span style="font-weight: 700;" id="summary-platform">₹10.00</span>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 1.25rem; font-weight: 800; color: var(--color-primary); padding-top: 0.5rem; border-top: 1px dashed var(--color-border);">
            <span>Grand Total</span>
            <span id="summary-grand-total">₹0.00</span>
          </div>
        </div>

        <!-- Payment Method Selection -->
        <div style="margin-bottom: 1.5rem;">
          <label class="form-label" style="margin-bottom: 0.75rem;">Select Payment Method</label>

          <div style="display: flex; flex-direction: column; gap: 0.6rem;" id="payment-options-container">
            <label style="display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem; border: 1.5px solid var(--color-border); border-radius: var(--radius-md); cursor: pointer;">
              <input type="radio" name="payment_method" value="online_card_upi" checked>
              <div>
                <div style="font-weight: 700; font-size: 0.95rem;"><i class="fa-solid fa-credit-card" style="color: var(--color-primary);"></i> Online Payment (UPI / Cards)</div>
                <div style="font-size: 0.75rem; color: var(--color-text-muted);">Instant simulated gateway payment</div>
              </div>
            </label>

            <label style="display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem; border: 1.5px solid var(--color-border); border-radius: var(--radius-md); cursor: pointer;">
              <input type="radio" name="payment_method" value="cash_on_delivery">
              <div>
                <div style="font-weight: 700; font-size: 0.95rem;"><i class="fa-solid fa-money-bill-wave" style="color: var(--color-accent);"></i> Cash on Delivery (COD)</div>
                <div style="font-size: 0.75rem; color: var(--color-text-muted);">Pay cash/UPI directly at delivery</div>
              </div>
            </label>
          </div>
        </div>

        <?php if ($isLoggedIn): ?>
          <button type="button" class="btn btn-primary btn-lg" style="width: 100%;" id="btn-place-order" onclick="submitCheckout()">
            <i class="fa-solid fa-lock"></i> Confirm & Place Order
          </button>
        <?php else: ?>
          <a href="/login?redirect=/checkout" class="btn btn-accent btn-lg" style="width: 100%; text-align: center;">
            <i class="fa-solid fa-right-to-bracket"></i> Login to Place Order
          </a>
        <?php endif; ?>

        <p style="font-size: 0.75rem; color: var(--color-text-muted); text-align: center; margin-top: 1rem;">
          <i class="fa-solid fa-shield-halved"></i> 100% Guaranteed Fresh Harvest or Instant Refund
        </p>
      </div>
    </div>
  </div>
</div>

<script>
let currentFulfillment = 'home_delivery';

async function renderCheckout() {
  const items = AgrivaCart.getItems();
  const emptyView = document.getElementById('empty-cart-view');
  const gridView = document.getElementById('checkout-content-grid');
  const list = document.getElementById('cart-items-list');

  if (!items || items.length === 0) {
    emptyView.style.display = 'block';
    gridView.style.display = 'none';
    return;
  }

  emptyView.style.display = 'none';
  gridView.style.display = 'grid';

  // Validate cart with backend
  try {
    const res = await fetch('/api/cart/validate', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ items: items })
    });
    const data = await res.json();

    if (data.success) {
      let html = '';
      data.items.forEach(item => {
        html += `
          <div style="display: flex; gap: 1rem; align-items: center; padding: 1rem; background: var(--color-surface-subtle); border-radius: var(--radius-md);">
            <img src="${item.image_url}" style="width: 65px; height: 65px; border-radius: var(--radius-sm); object-fit: cover;">
            <div style="flex: 1;">
              <div style="font-weight: 700; font-size: 1rem;">${item.title_en}</div>
              <div style="font-size: 0.8rem; color: var(--color-text-muted);">Farm: ${item.farm_name}</div>
              <div style="font-weight: 800; color: var(--color-primary); margin-top: 0.25rem;">₹${item.unit_price.toFixed(2)} / ${item.unit_value}</div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
              <button type="button" class="btn btn-outline btn-sm" onclick="AgrivaCart.updateQuantity(${item.product_id}, ${item.quantity - 1}); renderCheckout();">-</button>
              <span style="font-weight: 700; min-width: 24px; text-align: center;">${item.quantity}</span>
              <button type="button" class="btn btn-outline btn-sm" onclick="AgrivaCart.updateQuantity(${item.product_id}, ${item.quantity + 1}); renderCheckout();">+</button>
            </div>
            <div style="font-weight: 800; font-size: 1.1rem; min-width: 80px; text-align: right;">
              ₹${item.item_subtotal.toFixed(2)}
            </div>
            <button type="button" style="border: none; background: transparent; color: var(--color-danger); cursor: pointer; padding: 0.5rem;" onclick="AgrivaCart.removeItem(${item.product_id}); renderCheckout();">
              <i class="fa-solid fa-trash-can"></i>
            </button>
          </div>
        `;
      });
      list.innerHTML = html;

      // Update Ledger
      const subtotal = data.subtotal;
      document.getElementById('summary-subtotal').textContent = `₹${subtotal.toFixed(2)}`;

      const delivFee = (currentFulfillment === 'home_delivery') ? data.base_delivery_fee : 0.00;
      const platFee = (currentFulfillment === 'home_delivery') ? data.platform_fee : 0.00;

      document.getElementById('summary-delivery').textContent = `₹${delivFee.toFixed(2)}`;
      document.getElementById('summary-platform').textContent = `₹${platFee.toFixed(2)}`;

      const grandTotal = subtotal + delivFee + platFee;
      document.getElementById('summary-grand-total').textContent = `₹${grandTotal.toFixed(2)}`;
    }
  } catch (err) {
    console.error("Cart validation error:", err);
  }
}

function toggleFulfillment(mode) {
  currentFulfillment = mode;
  const homeFields = document.getElementById('home-delivery-fields');
  const selfFields = document.getElementById('self-pickup-fields');
  const delivRow = document.getElementById('summary-delivery-row');
  const platRow = document.getElementById('summary-platform-row');

  const labelHome = document.getElementById('label-home-delivery');
  const labelSelf = document.getElementById('label-self-pickup');

  if (mode === 'self_pickup') {
    homeFields.style.display = 'none';
    selfFields.style.display = 'block';
    delivRow.style.display = 'none';
    platRow.style.display = 'none';

    labelSelf.style.borderColor = 'var(--color-primary)';
    labelSelf.style.background = 'var(--color-primary-subtle)';
    labelHome.style.borderColor = 'var(--color-border)';
    labelHome.style.background = 'var(--color-surface)';
  } else {
    homeFields.style.display = 'block';
    selfFields.style.display = 'none';
    delivRow.style.display = 'flex';
    platRow.style.display = 'flex';

    labelHome.style.borderColor = 'var(--color-primary)';
    labelHome.style.background = 'var(--color-primary-subtle)';
    labelSelf.style.borderColor = 'var(--color-border)';
    labelSelf.style.background = 'var(--color-surface)';
  }

  renderCheckout();
}

async function submitCheckout() {
  const items = AgrivaCart.getItems();
  if (!items || items.length === 0) {
    AgrivaApp.showToast('error', 'Empty Cart', 'Please add items before checking out.');
    return;
  }

  const btn = document.getElementById('btn-place-order');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Order...';

  const payload = {
    items: items,
    fulfillment_type: currentFulfillment,
    payment_method: document.querySelector('input[name="payment_method"]:checked')?.value || 'online_card_upi',
    address: document.getElementById('deliv-address')?.value || '',
    city: document.getElementById('deliv-city')?.value || '',
    pincode: document.getElementById('deliv-pincode')?.value || '',
    instructions: document.getElementById('deliv-instructions')?.value || ''
  };

  try {
    const res = await fetch('/api/orders/checkout', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (data.success) {
      AgrivaCart.clear();
      AgrivaApp.showToast('success', 'Order Placed!', data.message);
      setTimeout(() => {
        window.location.href = data.redirect || `/orders/${data.order_id}`;
      }, 700);
    } else {
      AgrivaApp.showToast('error', 'Checkout Error', data.message);
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-lock"></i> Confirm & Place Order';
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-lock"></i> Confirm & Place Order';
  }
}

document.addEventListener('DOMContentLoaded', () => renderCheckout());
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
