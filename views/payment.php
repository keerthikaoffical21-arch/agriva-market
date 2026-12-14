<?php
require_once __DIR__ . '/layout/header.php';

use Agriva\Core\Auth;

$currentUser = Auth::user();
$orderNumber = htmlspecialchars($order['order_number'] ?? ('ORD-' . $order['id']));
$amountFormatted = number_format((float)$payment['amount'], 2);
$currentStatus = $payment['status'] ?? 'initiated';
$verificationStatus = $payment['verification_status'] ?? 'unverified';
$utrNumber = htmlspecialchars($payment['utr_number'] ?? '');
?>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 1080px;">
  <!-- Breadcrumb -->
  <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.25rem;">
    <a href="/" style="color: var(--color-text-muted);">Home</a> / 
    <a href="/customer/orders" style="color: var(--color-text-muted);">Orders</a> / 
    <span style="color: var(--color-primary); font-weight: 600;">Payment for #<?= $orderNumber ?></span>
  </div>

  <!-- Security Header Banner -->
  <div style="background: linear-gradient(135deg, #062b1f 0%, #0e5b42 100%); border-radius: var(--radius-lg); padding: 1.5rem 2rem; color: #ffffff; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem; box-shadow: 0 10px 25px -5px rgba(14, 91, 66, 0.3);">
    <div style="display: flex; align-items: center; gap: 1rem;">
      <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(255, 255, 255, 0.15); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #fbbf24; backdrop-filter: blur(4px);">
        <i class="fa-solid fa-shield-halved"></i>
      </div>
      <div>
        <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.08em; color: #fef08a; font-weight: 700;" data-i18n="pay_escrow">
          AGRIVA Secure Escrow Gateway
        </div>
        <h1 style="font-size: 1.5rem; font-weight: 800; margin: 0; color: #ffffff;" data-i18n="pay_title">
          Complete Online Payment
        </h1>
        <div style="font-size: 0.82rem; color: rgba(255, 255, 255, 0.85);" data-i18n="pay_security_note">
          256-Bit SSL Encrypted • Direct Farmer Remittance • Zero Middlemen
        </div>
      </div>
    </div>

    <!-- Timer Countdown -->
    <div style="background: rgba(0, 0, 0, 0.25); border: 1px solid rgba(255, 255, 255, 0.2); padding: 0.6rem 1.25rem; border-radius: var(--radius-md); text-align: right;">
      <div style="font-size: 0.7rem; color: rgba(255, 255, 255, 0.75); text-transform: uppercase;">Session Expires In</div>
      <div id="payment-timer" style="font-size: 1.35rem; font-weight: 800; color: #fef3c7; font-family: monospace; letter-spacing: 0.05em;">
        19:59
      </div>
    </div>
  </div>

  <!-- Main 2-Column Payment Grid -->
  <div style="display: grid; grid-template-columns: 1fr 380px; gap: 2rem; align-items: start;" id="payment-layout-grid">

    <!-- Left Column: Payment Options & Interactive UI -->
    <div>
      <!-- Live Status Banner -->
      <div class="card" id="status-card" style="margin-bottom: 1.75rem; border-left: 4px solid var(--color-primary); transition: all 0.3s ease;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
          <div>
            <div style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); font-weight: 700;" data-i18n="pay_live_status">
              Live Payment Status
            </div>
            <div style="display: flex; align-items: center; gap: 0.6rem; margin-top: 0.25rem;">
              <span id="status-pulse-dot" style="width: 12px; height: 12px; border-radius: 50%; background: #eab308; display: inline-block; box-shadow: 0 0 0 0 rgba(234, 179, 8, 0.7); animation: pulse 1.5s infinite;"></span>
              <span id="payment-status-text" style="font-size: 1.15rem; font-weight: 800; color: var(--color-text-main);">
                <?= strtoupper($currentStatus) ?>
              </span>
              <span class="badge" id="verification-status-badge" style="background: var(--color-surface-subtle); color: var(--color-text-muted);">
                <?= ucfirst(str_replace('_', ' ', $verificationStatus)) ?>
              </span>
            </div>
            <div id="status-description" style="font-size: 0.85rem; color: var(--color-text-muted); margin-top: 0.35rem;">
              <?php if ($currentStatus === 'paid'): ?>
                ✓ Verified and confirmed. Your fresh produce order is being prepared!
              <?php elseif ($currentStatus === 'verification_pending'): ?>
                ⏳ UTR reference submitted. Awaiting verification check...
              <?php else: ?>
                Please scan the QR code using any UPI app or choose sandbox simulation below.
              <?php endif; ?>
            </div>
          </div>

          <div id="status-action-container">
            <?php if ($currentStatus === 'paid'): ?>
              <a href="/orders/<?= $order['id'] ?>" class="btn btn-primary">
                <i class="fa-solid fa-circle-check"></i> View Confirmed Order
              </a>
            <?php else: ?>
              <button type="button" class="btn btn-outline btn-sm" onclick="checkLiveStatus(true)">
                <i class="fa-solid fa-rotate"></i> Refresh Status
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Payment Method Navigation Tabs -->
      <div class="card" style="padding: 0; overflow: hidden; margin-bottom: 2rem;">
        <div style="display: flex; border-bottom: 1px solid var(--color-border); background: var(--color-surface-subtle);">
          <button type="button" id="tab-btn-upi" class="pay-tab-btn active" onclick="switchPayTab('upi')" style="flex: 1; padding: 1.1rem 1.5rem; font-weight: 700; border: none; background: transparent; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.6rem; border-bottom: 3px solid var(--color-primary); color: var(--color-primary); transition: all 0.2s ease;">
            <i class="fa-solid fa-qrcode" style="font-size: 1.1rem;"></i>
            <span data-i18n="pay_tab_qr">Instant UPI QR Code</span>
          </button>
          <button type="button" id="tab-btn-sandbox" class="pay-tab-btn" onclick="switchPayTab('sandbox')" style="flex: 1; padding: 1.1rem 1.5rem; font-weight: 700; border: none; background: transparent; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.6rem; border-bottom: 3px solid transparent; color: var(--color-text-muted); transition: all 0.2s ease;">
            <i class="fa-solid fa-vial-circle-check" style="font-size: 1.1rem;"></i>
            <span data-i18n="pay_tab_sandbox">Test Gateway (Sandbox Demo)</span>
          </button>
        </div>

        <div style="padding: 2rem;">
          <!-- 1. UPI Payment Tab Content -->
          <div id="pay-content-upi">
            <div style="display: grid; grid-template-columns: 240px 1fr; gap: 2rem; align-items: center; margin-bottom: 2rem;" id="upi-grid-wrap">
              <!-- QR Code Card -->
              <div style="background: #ffffff; padding: 1.25rem; border-radius: var(--radius-lg); border: 2px solid #e2e8f0; text-align: center; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);">
                <div style="font-size: 0.72rem; font-weight: 800; color: #0e5b42; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 0.5rem;" data-i18n="pay_scan_title">
                  Scan & Pay Any UPI App
                </div>
                <!-- Dynamic QR Code Image generated from standard UPI URL -->
                <div style="background: #f8fafc; border-radius: var(--radius-sm); padding: 0.5rem; margin-bottom: 0.5rem; display: inline-block;">
                  <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&format=svg&data=<?= urlencode($upiUri) ?>" 
                       alt="AGRIVA UPI QR Code" 
                       style="width: 190px; height: 190px; display: block; border-radius: 4px;"
                       id="qr-image">
                </div>
                <div style="display: flex; justify-content: center; gap: 0.5rem; font-size: 1.1rem; color: #475569; margin-top: 0.4rem;">
                  <i class="fa-brands fa-google-pay" title="GPay"></i>
                  <i class="fa-solid fa-mobile-screen-button" title="PhonePe"></i>
                  <i class="fa-solid fa-wallet" title="Paytm"></i>
                  <i class="fa-solid fa-building-columns" title="BHIM"></i>
                </div>
              </div>

              <!-- UPI Details & Instructions -->
              <div>
                <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 0.25rem;" data-i18n="pay_vpa_label">Configured AGRIVA VPA / UPI ID</div>
                <div style="display: flex; align-items: center; gap: 0.75rem; background: var(--color-surface-subtle); padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1.5px dashed var(--color-border); margin-bottom: 1.25rem;">
                  <div style="font-size: 1.05rem; font-weight: 800; color: var(--color-primary); font-family: monospace;" id="upi-id-text">
                    <?= htmlspecialchars($upiId) ?>
                  </div>
                  <button type="button" class="btn btn-outline btn-sm" onclick="copyUpiId()" style="margin-left: auto;">
                    <i class="fa-solid fa-copy"></i> Copy
                  </button>
                </div>

                <div style="margin-bottom: 1.25rem;">
                  <div style="font-size: 0.85rem; color: var(--color-text-muted);">Verified Payee Name:</div>
                  <div style="font-weight: 700; color: var(--color-text-main); font-size: 0.95rem;">
                    <?= htmlspecialchars($payeeName) ?> <span class="badge badge-organic" style="font-size: 0.7rem;"><i class="fa-solid fa-check"></i> Merchant Verified</span>
                  </div>
                </div>

                <!-- Deep Link for Mobile Devices -->
                <div style="margin-bottom: 1.5rem;">
                  <a href="<?= htmlspecialchars($upiUri) ?>" class="btn btn-accent btn-lg" style="width: 100%; text-align: center; justify-content: center; display: inline-flex;">
                    <i class="fa-solid fa-bolt"></i> <span data-i18n="pay_open_app">Open in UPI App (GPay / PhonePe / Paytm)</span>
                  </a>
                  <div style="font-size: 0.75rem; color: var(--color-text-muted); text-align: center; margin-top: 0.4rem;">
                    Works directly on mobile smartphones with UPI apps installed.
                  </div>
                </div>
              </div>
            </div>

            <!-- "I Have Completed Payment" / UTR Reference Form -->
            <div style="background: var(--color-surface-subtle); border-radius: var(--radius-lg); padding: 1.75rem; border: 1.5px solid var(--color-border);">
              <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.5rem;">
                <i class="fa-solid fa-circle-check" style="color: var(--color-primary); font-size: 1.2rem;"></i>
                <h3 style="font-size: 1.15rem; font-weight: 800; margin: 0;" data-i18n="pay_submit_step">Step 2: Submit 12-Digit UPI Reference (UTR)</h3>
              </div>
              <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.25rem;">
                After paying from your UPI app, enter your 12-digit UTR / Transaction ID and click <strong>I Have Paid</strong> to get your instant receipt and live order tracking.
              </p>

              <form id="utr-form" onsubmit="submitUtrVerification(event)">
                <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                  <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 700;">
                      12-Digit UPI Reference / UTR Number <span style="color: var(--color-danger);">*</span>
                    </label>
                    <input type="text" 
                           id="utr-input" 
                           name="utr_number" 
                           class="form-control" 
                           placeholder="e.g. 987654321123" 
                           value="<?= $utrNumber ?>"
                           required 
                           minlength="12"
                           maxlength="12"
                           pattern="\d{12}"
                           inputmode="numeric"
                           oninput="this.value = this.value.replace(/\D/g, '').slice(0, 12)"
                           style="font-family: monospace; font-size: 1.05rem; font-weight: 700; letter-spacing: 0.08em;"
                           <?= ($currentStatus === 'paid') ? 'disabled' : '' ?>>
                  </div>

                  <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 700;">Your Name / Payer Name (Optional)</label>
                    <input type="text" 
                           id="payer-name-input" 
                           name="payer_name" 
                           class="form-control" 
                           placeholder="e.g. <?= htmlspecialchars($order['customer_name'] ?? 'Kavitha S') ?>"
                           value="<?= htmlspecialchars($payment['payer_name'] ?? ($order['customer_name'] ?? '')) ?>"
                           <?= ($currentStatus === 'paid') ? 'disabled' : '' ?>>
                  </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-top: 1.25rem;">
                  <div style="font-size: 0.78rem; color: var(--color-text-muted);">
                    <i class="fa-solid fa-lock"></i> Strict audit logging prevents duplicate or manipulated transactions.
                  </div>

                  <button type="submit" 
                          id="btn-submit-utr" 
                          class="btn btn-primary btn-lg" 
                          <?= ($currentStatus === 'paid') ? 'disabled' : '' ?>>
                    <i class="fa-solid fa-circle-check"></i> <span data-i18n="pay_completed_btn">I Have Paid</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- 2. Sandbox Test Payment Gateway Tab Content -->
          <div id="pay-content-sandbox" style="display: none;">
            <div style="background: #fef3c7; border: 1.5px solid #f59e0b; border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
              <i class="fa-solid fa-triangle-exclamation" style="color: #b45309; font-size: 1.2rem;"></i>
              <div style="font-size: 0.85rem; color: #92400e;">
                <strong>Safe Sandbox Simulator:</strong> No live banking credentials or real money are processed. This safe gateway demo tests edge cases and order confirmation flows without spoofing real gateway transactions.
              </div>
            </div>

            <!-- Simulated Credit/Debit Card Form -->
            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 1.5rem; background: var(--color-surface-subtle);">
              <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between;">
                <span>Simulated Card / NetBanking Input</span>
                <span style="font-size: 0.75rem; color: var(--color-text-muted);">Test Mode</span>
              </h4>

              <div class="form-group">
                <label class="form-label">Simulated Card Number</label>
                <div style="position: relative;">
                  <input type="text" class="form-control" value="4111 •••• •••• 1111" readonly style="font-family: monospace;">
                  <i class="fa-brands fa-cc-visa" style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); font-size: 1.4rem; color: #2563eb;"></i>
                </div>
              </div>

              <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                  <label class="form-label">Expiry</label>
                  <input type="text" class="form-control" value="12 / 28" readonly>
                </div>
                <div class="form-group">
                  <label class="form-label">CVV</label>
                  <input type="password" class="form-control" value="888" readonly>
                </div>
              </div>
            </div>

            <!-- Simulation Controls -->
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
              <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-main);">
                Select Simulated Gateway Scenario:
              </div>

              <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.75rem;">
                <button type="button" 
                        class="btn btn-primary" 
                        onclick="runGatewaySimulation('success')"
                        id="btn-sim-success"
                        <?= ($currentStatus === 'paid') ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-circle-check"></i> Simulate Success
                </button>

                <button type="button" 
                        class="btn btn-outline" 
                        style="color: var(--color-danger); border-color: var(--color-danger);"
                        onclick="runGatewaySimulation('failed')"
                        id="btn-sim-fail"
                        <?= ($currentStatus === 'paid') ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-circle-xmark"></i> Simulate Decline
                </button>

                <button type="button" 
                        class="btn btn-outline" 
                        onclick="runGatewaySimulation('cancelled')"
                        id="btn-sim-cancel"
                        <?= ($currentStatus === 'paid') ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-ban"></i> Simulate Cancel
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Column: Order Summary & Financial Breakdown -->
    <div>
      <div class="card" style="position: sticky; top: 1.5rem;">
        <h3 style="font-size: 1.15rem; font-weight: 800; margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between;">
          <span data-i18n="pay_invoice_summary">Order Invoice Summary</span>
          <span class="badge badge-primary" style="font-size: 0.75rem;">#<?= $orderNumber ?></span>
        </h3>

        <!-- Payable Amount Callout -->
        <div style="background: linear-gradient(135deg, rgba(14, 91, 66, 0.08) 0%, rgba(217, 119, 6, 0.08) 100%); border: 1.5px solid var(--color-border); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem; text-align: center;">
          <div style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); font-weight: 700;" data-i18n="pay_exact_amount">
            Exact Payable Amount
          </div>
          <div style="font-size: 2.2rem; font-weight: 900; color: var(--color-primary); margin: 0.25rem 0;" id="summary-grand-total">
            ₹<?= $amountFormatted ?>
          </div>
          <div style="font-size: 0.75rem; color: var(--color-text-muted);">
            Inclusive of fresh harvests, farmer net rates & delivery
          </div>
        </div>

        <!-- Ledger Line Items -->
        <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.9rem; margin-bottom: 1.5rem; border-bottom: 1px dashed var(--color-border); padding-bottom: 1.25rem;">
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Produce Subtotal</span>
            <span style="font-weight: 600;">₹<?= number_format((float)$order['total_products_amount'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Delivery Fee</span>
            <span style="font-weight: 600;">₹<?= number_format((float)$order['delivery_fee'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Platform Convenience Fee</span>
            <span style="font-weight: 600;">₹<?= number_format((float)$order['platform_fee'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 1.1rem; color: var(--color-primary); padding-top: 0.5rem; border-top: 1px solid var(--color-border);">
            <span>Total Payable</span>
            <span>₹<?= $amountFormatted ?></span>
          </div>
        </div>

        <!-- Customer & Delivery Details -->
        <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.5rem;">
          <div style="margin-bottom: 0.5rem;">
            <strong style="color: var(--color-text-main);">Customer:</strong> <?= htmlspecialchars($order['customer_name'] ?? $currentUser['full_name']) ?>
          </div>
          <div style="margin-bottom: 0.5rem;">
            <strong style="color: var(--color-text-main);">Phone:</strong> <?= htmlspecialchars($order['customer_phone'] ?? $currentUser['phone']) ?>
          </div>
          <div style="margin-bottom: 0.5rem;">
            <strong style="color: var(--color-text-main);">Delivery Address:</strong><br>
            <?= htmlspecialchars($order['delivery_address']) ?>, <?= htmlspecialchars($order['delivery_city']) ?> - <?= htmlspecialchars($order['delivery_pincode']) ?>
          </div>
          <div>
            <strong style="color: var(--color-text-main);">Transaction Ref:</strong><br>
            <span style="font-family: monospace; font-size: 0.8rem;"><?= htmlspecialchars($payment['transaction_reference']) ?></span>
          </div>
        </div>

        <a href="/orders/<?= $order['id'] ?>" class="btn btn-outline" style="width: 100%; text-align: center; justify-content: center;">
          <i class="fa-solid fa-arrow-left"></i> Return to Order Details
        </a>
      </div>
    </div>
  </div>
</div>

<style>
@keyframes pulse {
  0% {
    box-shadow: 0 0 0 0 rgba(234, 179, 8, 0.7);
  }
  70% {
    box-shadow: 0 0 0 8px rgba(234, 179, 8, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(234, 179, 8, 0);
  }
}
@media (max-width: 860px) {
  #payment-layout-grid {
    grid-template-columns: 1fr !important;
  }
  #upi-grid-wrap {
    grid-template-columns: 1fr !important;
  }
}
</style>

<script>
const ORDER_ID = <?= (int)$order['id'] ?>;
const PAYMENT_ID = <?= (int)$payment['id'] ?>;
let pollTimer = null;
let countdownSecs = <?= (int)($sessionTimeoutMins * 60) ?>;

// Countdown Timer
function startTimer() {
  const el = document.getElementById('payment-timer');
  const interval = setInterval(() => {
    countdownSecs--;
    if (countdownSecs <= 0) {
      clearInterval(interval);
      el.textContent = 'EXPIRED';
      el.style.color = '#ef4444';
      AgrivaApp.showToast('error', 'Session Expired', 'Payment window has expired. Please refresh to renew session.');
      return;
    }
    const mins = Math.floor(countdownSecs / 60);
    const secs = countdownSecs % 60;
    el.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
  }, 1000);
}

// Switch Tabs
function switchPayTab(tab) {
  const upiTab = document.getElementById('tab-btn-upi');
  const sandTab = document.getElementById('tab-btn-sandbox');
  const upiContent = document.getElementById('pay-content-upi');
  const sandContent = document.getElementById('pay-content-sandbox');

  if (tab === 'upi') {
    upiTab.style.borderColor = 'var(--color-primary)';
    upiTab.style.color = 'var(--color-primary)';
    sandTab.style.borderColor = 'transparent';
    sandTab.style.color = 'var(--color-text-muted)';
    upiContent.style.display = 'block';
    sandContent.style.display = 'none';
  } else {
    sandTab.style.borderColor = 'var(--color-primary)';
    sandTab.style.color = 'var(--color-primary)';
    upiTab.style.borderColor = 'transparent';
    upiTab.style.color = 'var(--color-text-muted)';
    sandContent.style.display = 'block';
    upiContent.style.display = 'none';
  }
}

// Copy UPI ID to clipboard
function copyUpiId() {
  const upi = document.getElementById('upi-id-text').textContent.trim();
  navigator.clipboard.writeText(upi).then(() => {
    AgrivaApp.showToast('success', 'Copied!', `UPI ID ${upi} copied to clipboard.`);
  }).catch(() => {
    AgrivaApp.showToast('info', 'UPI ID', upi);
  });
}

// Check live payment status via polling
async function checkLiveStatus(isManual = false) {
  try {
    const res = await fetch(`/api/payment/${ORDER_ID}/status`);
    const data = await res.json();

    if (data.success && data.payment) {
      const p = data.payment;
      updateStatusUi(p.status, p.verification_status);

      if (p.status === 'paid') {
        clearInterval(pollTimer);
        AgrivaApp.showToast('success', 'Payment Confirmed!', 'Your payment has been verified. Redirecting to your order...');
        setTimeout(() => {
          window.location.href = `/orders/${ORDER_ID}`;
        }, 1800);
      } else if (isManual) {
        AgrivaApp.showToast('info', 'Status Refreshed', `Current status: ${p.status.toUpperCase()} (${p.verification_status})`);
      }
    }
  } catch (e) {
    console.error('Polling error:', e);
  }
}

// Update Status Badge UI
function updateStatusUi(status, verificationStatus) {
  const statusText = document.getElementById('payment-status-text');
  const badge = document.getElementById('verification-status-badge');
  const dot = document.getElementById('status-pulse-dot');
  const card = document.getElementById('status-card');
  const desc = document.getElementById('status-description');
  const actionContainer = document.getElementById('status-action-container');

  statusText.textContent = status.toUpperCase();
  badge.textContent = verificationStatus.replace('_', ' ').toUpperCase();

  if (status === 'paid') {
    dot.style.background = '#22c55e';
    dot.style.animation = 'none';
    card.style.borderLeftColor = '#22c55e';
    card.style.background = '#f0fdf4';
    badge.className = 'badge badge-success';
    desc.textContent = '✓ Verified and confirmed. Your fresh produce order is being prepared!';
    actionContainer.innerHTML = `<a href="/orders/${ORDER_ID}" class="btn btn-primary"><i class="fa-solid fa-circle-check"></i> View Confirmed Order</a>`;
    document.getElementById('btn-submit-utr').disabled = true;
    document.getElementById('utr-input').disabled = true;
  } else if (status === 'verification_pending') {
    dot.style.background = '#0284c7';
    card.style.borderLeftColor = '#0284c7';
    badge.className = 'badge badge-info';
    desc.textContent = '⏳ UTR reference submitted. Staff verification is in progress.';
  } else if (status === 'failed') {
    dot.style.background = '#ef4444';
    dot.style.animation = 'none';
    card.style.borderLeftColor = '#ef4444';
    badge.className = 'badge badge-danger';
    desc.textContent = '✕ Payment transaction was declined or failed. Please retry or contact support.';
  }
}

// Submit UTR Number
async function submitUtrVerification(e) {
  e.preventDefault();
  const utrInput = document.getElementById('utr-input');
  const payerNameInput = document.getElementById('payer-name-input');
  const btn = document.getElementById('btn-submit-utr');

  const utr = utrInput.value.replace(/\D/g, '').trim();
  if (!/^\d{12}$/.test(utr)) {
    AgrivaApp.showToast('error', '12-Digit UTR Required', 'Please enter exactly 12 numeric digits (e.g. 987654321123).');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Confirming Payment...';

  try {
    const res = await fetch('/api/payment/verify-upi', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        payment_id: PAYMENT_ID,
        utr_number: utr,
        payer_name: payerNameInput.value.trim()
      })
    });

    const data = await res.json();
    if (data.success) {
      clearInterval(pollTimer);
      AgrivaApp.showToast('success', 'Payment Confirmed!', data.message);
      updateStatusUi('paid', 'verified');
      setTimeout(() => {
        window.location.href = data.redirect || `/orders/${ORDER_ID}?receipt=1`;
      }, 900);
    } else {
      AgrivaApp.showToast('error', 'Submission Error', data.message);
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-circle-check"></i> I Have Paid';
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-circle-check"></i> I Have Paid';
  }
}

// Run Safe Sandbox Gateway Simulation
async function runGatewaySimulation(scenario) {
  const btn = document.getElementById(`btn-sim-${scenario === 'success' ? 'success' : (scenario === 'failed' ? 'fail' : 'cancel')}`);
  const originalHtml = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';

  try {
    const res = await fetch('/api/payment/simulate-gateway', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        payment_id: PAYMENT_ID,
        scenario: scenario
      })
    });

    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Simulation Result', data.message);
      updateStatusUi(data.status, 'verified');
      setTimeout(() => {
        window.location.href = `/orders/${ORDER_ID}`;
      }, 1500);
    } else {
      AgrivaApp.showToast('warning', 'Simulation Result', data.message);
      updateStatusUi(data.status || 'failed', 'rejected');
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  } finally {
    btn.disabled = false;
    btn.innerHTML = originalHtml;
  }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
  startTimer();
  // Poll every 3 seconds for real-time status updates
  pollTimer = setInterval(() => checkLiveStatus(false), 3000);
});
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
