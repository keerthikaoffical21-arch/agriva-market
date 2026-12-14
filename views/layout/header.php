<?php
use Agriva\Core\Auth;
use Agriva\Core\Session;
use Agriva\Core\I18n;

$currentUser = Auth::user();
$isLoggedIn = Auth::isLoggedIn();
$currentRole = Auth::role();
$currentLang = Session::getLang();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= APP_NAME ?> - <?= $currentLang === 'ta' ? APP_TAGLINE_TA : APP_TAGLINE_EN ?></title>
  <meta name="description" content="AGRIVA connects customers directly with certified farmers across Tamil Nadu. Farm fresh produce, daily harvest pricing, and fast delivery.">

  <!-- Core CSS -->
  <link rel="stylesheet" href="/assets/css/design-system.css">
  <link rel="stylesheet" href="/assets/css/components.css">

  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <script>
    window.AGRIVA_AUTH = {
      isLoggedIn: <?= $isLoggedIn ? 'true' : 'false' ?>,
      role: <?= json_encode($currentRole) ?>
    };
  </script>
</head>
<body class="lang-<?= $currentLang ?>">

  <!-- Primary Navigation Bar -->
  <header class="agriva-navbar">
    <div class="container">
      <div class="nav-wrapper">
        <!-- Logo -->
        <a href="/" class="brand-logo">
          <svg viewBox="0 0 24 24" width="34" height="34">
            <path d="M12 2C6.48 2 2 6.48 2 12c0 3.84 2.16 7.18 5.36 8.87.12-.4.27-.88.45-1.44.55-1.74 1.4-4.4 2.6-7.39.29-.72.63-1.45 1.01-2.18.5-1 1.08-1.95 1.72-2.83.64.88 1.22 1.83 1.72 2.83.38.73.72 1.46 1.01 2.18 1.2 2.99 2.05 5.65 2.6 7.39.18.56.33 1.04.45 1.44C20.84 19.18 23 15.84 23 12c0-5.52-4.48-10-10-10zm0 18c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
          </svg>
          <div>
            <div>AGRIVA</div>
            <div class="brand-tagline bilingual-text" data-en="Farm Direct Marketplace" data-ta="நேரடி பண்ணை சந்தை">
              <?= $currentLang === 'ta' ? 'நேரடி பண்ணை சந்தை' : 'Farm Direct Marketplace' ?>
            </div>
          </div>
        </a>

        <!-- Nav Links -->
        <ul class="nav-links">
          <?php 
            $currUri = $_SERVER['REQUEST_URI'] ?? '/'; 
            $isHome = ($currUri === '/' || $currUri === '');
            $isProducts = (strpos($currUri, '/product') !== false || strpos($currUri, '/catalog') !== false);
          ?>
          <li><a href="/" class="nav-link <?= $isHome ? 'active' : '' ?>"><i class="fa-solid fa-house"></i> <span data-i18n="nav_home"><?= $currentLang === 'ta' ? 'முகப்பு' : 'Home' ?></span></a></li>
          <li><a href="/products" class="nav-link <?= $isProducts ? 'active' : '' ?>"><i class="fa-solid fa-store"></i> <span data-i18n="nav_products"><?= $currentLang === 'ta' ? 'பொருட்கள்' : 'Products' ?></span></a></li>
          <li><a href="/products?organic_only=1" class="nav-link"><i class="fa-solid fa-leaf"></i> <span data-i18n="organic"><?= $currentLang === 'ta' ? '100% இயற்கை' : '100% Organic' ?></span></a></li>
          <?php if ($isLoggedIn): ?>
            <?php if ($currentRole === 'customer'): ?>
              <li><a href="/customer/orders" class="nav-link"><i class="fa-solid fa-box"></i> <span data-i18n="nav_orders">My Orders</span></a></li>
            <?php elseif ($currentRole === 'farmer'): ?>
              <li><a href="/farmer/daily-availability" class="nav-link"><i class="fa-solid fa-calendar-check"></i> <span>Daily Availability</span></a></li>
              <li><a href="/farmer/orders" class="nav-link"><i class="fa-solid fa-clipboard-list"></i> <span>Farm Orders</span></a></li>
            <?php elseif ($currentRole === 'delivery_partner'): ?>
              <li><a href="/delivery/tasks" class="nav-link"><i class="fa-solid fa-route"></i> <span>Active Trips</span></a></li>
            <?php elseif ($currentRole === 'staff'): ?>
              <li><a href="/staff/dashboard" class="nav-link"><i class="fa-solid fa-shield-halved"></i> <span>Staff Hub</span></a></li>
            <?php elseif ($currentRole === 'super_admin'): ?>
              <li><a href="/admin/dashboard" class="nav-link"><i class="fa-solid fa-gauge-high"></i> <span>Master Admin</span></a></li>
              <li><a href="/staff/dashboard" class="nav-link"><i class="fa-solid fa-shield-halved"></i> <span>Staff Ops</span></a></li>
            <?php endif; ?>
          <?php endif; ?>
        </ul>

        <!-- Action Items -->
        <div class="nav-actions">
          <!-- Bilingual Switcher -->
          <div class="lang-switcher">
            <button type="button" class="lang-btn <?= $currentLang === 'en' ? 'active' : '' ?>" data-lang="en">EN</button>
            <button type="button" class="lang-btn <?= $currentLang === 'ta' ? 'active' : '' ?>" data-lang="ta">தமிழ்</button>
          </div>

          <!-- Theme Toggle -->
          <button type="button" class="btn btn-outline btn-sm btn-icon" id="theme-toggle-btn" title="Toggle Theme">
            <i class="fa-solid fa-moon"></i>
          </button>

          <!-- Cart Link (Logged-in users only) -->
          <?php if ($isLoggedIn): ?>
            <a href="/cart" class="btn btn-outline btn-sm" title="View Cart">
              <i class="fa-solid fa-cart-shopping"></i>
              <span class="badge badge-warning nav-cart-badge" style="display: none;">0</span>
            </a>
          <?php else: ?>
            <a href="/login?redirect=/checkout" class="btn btn-outline btn-sm" title="Login to Purchase">
              <i class="fa-solid fa-lock"></i>
              <span style="font-size: 0.78rem;">Cart</span>
            </a>
          <?php endif; ?>

          <!-- User Session Action -->
          <?php if ($isLoggedIn): ?>
            <a href="<?= Auth::getDashboardRoute($currentRole) ?>" class="btn btn-primary btn-sm">
              <i class="fa-solid fa-user-circle"></i>
              <span><?= htmlspecialchars(explode(' ', $currentUser['full_name'])[0]) ?></span>
            </a>
            <a href="/logout" class="btn btn-outline btn-sm" title="Logout">
              <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
          <?php else: ?>
            <a href="/login" class="btn btn-outline btn-sm" data-i18n="nav_login">Login</a>
            <a href="/register" class="btn btn-primary btn-sm" data-i18n="nav_register">Register</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </header>

  <!-- Floating Cart Trigger (Logged-in users only) -->
  <?php if ($isLoggedIn): ?>
    <div class="floating-cart-btn" onclick="window.location.href='/cart'" title="View Harvest Cart">
      <i class="fa-solid fa-basket-shopping fa-xl"></i>
      <span class="cart-counter">0</span>
    </div>
  <?php endif; ?>
