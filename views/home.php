<?php
require_once __DIR__ . '/layout/header.php';

use Agriva\Models\Product;
use Agriva\Core\Database;

$categories = Product::getCategories();
$featuredProducts = Product::getAllAvailable(['in_stock_only' => 1]);
$featuredProducts = array_slice($featuredProducts, 0, 8);

$db = Database::getConnection();
$farmers = $db->query("
    SELECT f.*, fm.farm_name, fm.farm_name_ta, fm.district, fm.about_story, fm.about_story_ta, fm.banner_image, fm.is_organic_certified, u.full_name as farmer_name, u.avatar_url 
    FROM farmers f 
    JOIN users u ON f.user_id = u.id 
    JOIN farms fm ON fm.farmer_id = f.id 
    LIMIT 4
")->fetchAll();
?>

<!-- 1. Hero Section -->
<section class="hero-section">
  <!-- DriftWall 3D Dynamic Farm Produce Wall -->
  <div id="hero-drift-wall" class="hero-drift-wall-container"></div>

  <!-- Video/Backdrop Overlay -->
  <div class="container hero-content">
    <div class="hero-pill" data-i18n="hero_pill">
      <i class="fa-solid fa-seedling"></i> Zero Middlemen • 100% Direct from Farm
    </div>

    <h1 class="hero-title">
      <span data-i18n="hero_title_1">Fresh Harvests from Local Farms,</span><br>
      <span class="highlight" data-i18n="hero_title_2">Delivered at True Prices.</span>
    </h1>

    <p class="hero-desc" data-i18n="hero_desc">
      Connect directly with certified farmers across Tamil Nadu. Enjoy same-day harvested vegetables, tree-ripened fruits, A2 cow milk and cold-pressed oils.
    </p>

    <!-- Search Form -->
    <form action="/catalog" method="GET" class="hero-search-box">
      <i class="fa-solid fa-magnifying-glass" style="color: var(--color-primary); margin-left: 0.75rem;"></i>
      <input type="text" name="search" placeholder="Search tomatoes, A2 milk, mangoes, farm name..." data-i18n="search_placeholder">
      <select name="category">
        <option value="" data-i18n="all_categories">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= htmlspecialchars($cat['slug']) ?>">
            <?= htmlspecialchars($currentLang === 'ta' ? $cat['name_ta'] : $cat['name_en']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary" data-i18n="search_btn">
        <i class="fa-solid fa-arrow-right"></i> Search
      </button>
    </form>

    <!-- Key Metrics Stats -->
    <div class="hero-stats">
      <div class="hero-stat-item">
        <span class="hero-stat-num">500+</span>
        <span class="hero-stat-label" data-i18n="stat_farmers">Verified Farmers</span>
      </div>
      <div class="hero-stat-item">
        <span class="hero-stat-num">100%</span>
        <span class="hero-stat-label">Zero Chemical Ripening</span>
      </div>
      <div class="hero-stat-item">
        <span class="hero-stat-num">4.9 ★</span>
        <span class="hero-stat-label" data-i18n="stat_rating">Customer Trust</span>
      </div>
    </div>
  </div>
</section>

<!-- 2. Categories Horizontal Bar -->
<section style="padding: 2rem 0; background: var(--color-surface); border-bottom: 1px solid var(--color-border);">
  <div class="container">
    <div class="category-chips-wrapper">
      <a href="/catalog" class="category-chip active">
        <i class="fa-solid fa-border-all"></i>
        <span>All Produce</span>
      </a>
      <?php foreach ($categories as $cat): ?>
        <a href="/catalog?category=<?= htmlspecialchars($cat['slug']) ?>" class="category-chip">
          <img src="<?= htmlspecialchars($cat['image_url']) ?>" alt="<?= htmlspecialchars($cat['name_en']) ?>">
          <span><?= htmlspecialchars($currentLang === 'ta' ? $cat['name_ta'] : $cat['name_en']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 3. Fresh Harvests Today Preview -->
<section style="padding: 4rem 0;">
  <div class="container">
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem;">
      <div>
        <div class="badge badge-fresh" style="margin-bottom: 0.5rem;">
          <i class="fa-solid fa-sun"></i> Live Today's Harvests
        </div>
        <h2 style="font-size: 2.2rem; font-weight: 800; color: var(--color-text-main);">
          Harvested Fresh Today
        </h2>
        <p style="color: var(--color-text-muted);">Daily price and stock updated directly by the farmers at sunrise.</p>
      </div>
      <a href="/catalog" class="btn btn-outline">
        View All Produce <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="grid grid-cols-4">
      <?php foreach ($featuredProducts as $prod): ?>
        <div class="product-card">
          <div class="product-image-wrap">
            <img src="<?= htmlspecialchars($prod['image_url']) ?>" alt="<?= htmlspecialchars($prod['title_en']) ?>" loading="lazy">
            <div class="product-badges">
              <?php if ($prod['is_organic']): ?>
                <span class="badge badge-organic"><i class="fa-solid fa-leaf"></i> Organic</span>
              <?php endif; ?>
            </div>
            <div class="product-farmer-tag">
              <i class="fa-solid fa-tractor"></i> <?= htmlspecialchars($currentLang === 'ta' && $prod['farm_name_ta'] ? $prod['farm_name_ta'] : $prod['farm_name']) ?>
            </div>
          </div>

          <div class="product-body">
            <div class="product-category"><?= htmlspecialchars($currentLang === 'ta' ? $prod['category_name_ta'] : $prod['category_name_en']) ?></div>
            <h3 class="product-title">
              <a href="/product/<?= $prod['id'] ?>" style="color: inherit;">
                <?= htmlspecialchars($currentLang === 'ta' ? $prod['title_ta'] : $prod['title_en']) ?>
              </a>
            </h3>

            <div class="product-meta">
              <span class="product-freshness">
                <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($currentLang === 'ta' ? $prod['harvest_notes_ta'] : $prod['harvest_notes_en']) ?>
              </span>
              <span style="font-weight: 600; font-size: 0.8rem; color: #d97706;">
                ★ <?= number_format($prod['rating'], 1) ?> (<?= $prod['reviews_count'] ?>)
              </span>
            </div>

            <div class="product-pricing-bar">
              <div>
                <span class="product-price">₹<?= number_format($prod['current_price'], 2) ?></span>
                <span class="product-unit">/ <?= htmlspecialchars($prod['unit_value']) ?></span>
              </div>
              <span class="badge badge-success" style="font-size: 0.72rem;">
                <?= $prod['today_remaining_qty'] ?> <?= htmlspecialchars($prod['unit']) ?> left
              </span>
            </div>

            <div class="product-actions">
              <?php if ($isLoggedIn): ?>
                <button type="button" class="btn btn-outline btn-sm btn-add-to-cart" 
                        style="flex: 1;"
                        data-id="<?= $prod['id'] ?>" 
                        data-title="<?= htmlspecialchars($currentLang === 'ta' ? $prod['title_ta'] : $prod['title_en']) ?>"
                        data-price="<?= $prod['current_price'] ?>"
                        data-unit="<?= htmlspecialchars($prod['unit']) ?>"
                        data-image="<?= htmlspecialchars($prod['image_url']) ?>">
                  <i class="fa-solid fa-cart-plus"></i> <span data-i18n="add_to_cart">Add</span>
                </button>

                <button type="button" class="btn btn-primary btn-sm btn-buy-now" 
                        data-id="<?= $prod['id'] ?>" 
                        data-title="<?= htmlspecialchars($currentLang === 'ta' ? $prod['title_ta'] : $prod['title_en']) ?>"
                        data-price="<?= $prod['current_price'] ?>"
                        data-unit="<?= htmlspecialchars($prod['unit']) ?>"
                        data-image="<?= htmlspecialchars($prod['image_url']) ?>">
                  <span data-i18n="buy_now">Buy</span>
                </button>
              <?php else: ?>
                <a href="/login?redirect=<?= urlencode($_SERVER['REQUEST_URI'] ?? '/') ?>" class="btn btn-outline btn-sm" style="width: 100%;">
                  <i class="fa-solid fa-lock"></i> Login to Purchase
                </a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 4. How AGRIVA Works -->
<section style="padding: 5rem 0; background: var(--color-surface); border-top: 1px solid var(--color-border); border-bottom: 1px solid var(--color-border);">
  <div class="container">
    <div style="text-align: center; max-width: 650px; margin: 0 auto 3.5rem auto;">
      <span class="badge badge-primary" style="margin-bottom: 0.75rem;">TRANSPARENT & FAIR</span>
      <h2 style="font-size: 2.3rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 0.75rem;">
        How AGRIVA Connects You
      </h2>
      <p style="color: var(--color-text-muted);">Two flexible ways to get 100% genuine farm harvests with zero middlemen exploitation.</p>
    </div>

    <div class="grid grid-cols-2" style="gap: 2.5rem;">
      <!-- Self Pickup Card -->
      <div class="card" style="border: 2px solid var(--color-border); position: relative; overflow: hidden;">
        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.25rem;">
          <div style="width: 54px; height: 54px; border-radius: var(--radius-md); background: #ecfdf5; color: var(--color-sprout-dark); display: flex; align-items: center; justify-content: center; font-size: 1.6rem;">
            <i class="fa-solid fa-person-walking"></i>
          </div>
          <div>
            <h3 style="font-size: 1.35rem; font-weight: 700;">Self Pickup at Farm</h3>
            <span class="badge badge-organic">0% Delivery Fee • Direct Farmer Pay</span>
          </div>
        </div>
        <p style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 1.5rem;">
          Visit the farm directly, experience the soil, meet the farmer family, and collect your fresh harvested produce with your unique Pickup PIN/QR.
        </p>
        <ul style="list-style: none; display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.9rem; color: var(--color-text-main);">
          <li><i class="fa-solid fa-circle-check" style="color: var(--color-success); margin-right: 0.5rem;"></i> Pay directly to farmer via Cash or UPI at farm.</li>
          <li><i class="fa-solid fa-circle-check" style="color: var(--color-success); margin-right: 0.5rem;"></i> Zero delivery charge or platform convenience fees.</li>
          <li><i class="fa-solid fa-circle-check" style="color: var(--color-success); margin-right: 0.5rem;"></i> Scheduled pickup time slot with directions.</li>
        </ul>
      </div>

      <!-- Home Delivery Card -->
      <div class="card" style="border: 2px solid var(--color-primary); position: relative; overflow: hidden; background: linear-gradient(180deg, var(--color-surface) 0%, var(--color-primary-subtle) 100%);">
        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.25rem;">
          <div style="width: 54px; height: 54px; border-radius: var(--radius-md); background: var(--color-primary); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.6rem;">
            <i class="fa-solid fa-truck-fast"></i>
          </div>
          <div>
            <h3 style="font-size: 1.35rem; font-weight: 700;">AGRIVA Home Delivery</h3>
            <span class="badge badge-primary">GPS Route • Verified Handover OTP</span>
          </div>
        </div>
        <p style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 1.5rem;">
          Our trained delivery partners collect fresh harvests directly from multiple partner farms and deliver straight to your doorstep.
        </p>
        <ul style="list-style: none; display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.9rem; color: var(--color-text-main);">
          <li><i class="fa-solid fa-circle-check" style="color: var(--color-primary); margin-right: 0.5rem;"></i> Combine products from multiple farmers in one order.</li>
          <li><i class="fa-solid fa-circle-check" style="color: var(--color-primary); margin-right: 0.5rem;"></i> Online Payment or Cash on Delivery (COD).</li>
          <li><i class="fa-solid fa-circle-check" style="color: var(--color-primary); margin-right: 0.5rem;"></i> Secure Handover OTP protects your package.</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- 5. Partner Farmers Spotlight -->
<section style="padding: 5rem 0;">
  <div class="container">
    <div style="text-align: center; max-width: 650px; margin: 0 auto 3.5rem auto;">
      <span class="badge badge-organic" style="margin-bottom: 0.75rem;">MEET THE PRODUCERS</span>
      <h2 style="font-size: 2.3rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 0.75rem;">
        Our Partner Farmers
      </h2>
      <p style="color: var(--color-text-muted);">Passionate cultivators practicing natural Jeevamrutham methods, heritage seed revival, and honest farming.</p>
    </div>

    <div class="grid grid-cols-4">
      <?php foreach ($farmers as $frm): ?>
        <div class="farmer-card">
          <div class="farmer-header">
            <img src="<?= htmlspecialchars($frm['avatar_url'] ?: '/assets/images/farmers/farmer-selvam.jpg') ?>" alt="<?= htmlspecialchars($frm['farmer_name']) ?>" class="farmer-avatar">
            <div>
              <h4 class="farmer-name"><?= htmlspecialchars($frm['farmer_name']) ?></h4>
              <div class="farmer-location">
                <i class="fa-solid fa-location-dot" style="color: var(--color-primary);"></i> <?= htmlspecialchars($frm['district']) ?>
              </div>
            </div>
          </div>

          <h5 style="font-size: 0.95rem; font-weight: 700; color: var(--color-primary); margin-bottom: 0.5rem;">
            <?= htmlspecialchars($currentLang === 'ta' && $frm['farm_name_ta'] ? $frm['farm_name_ta'] : $frm['farm_name']) ?>
          </h5>

          <p class="farm-story">
            <?= htmlspecialchars(substr($currentLang === 'ta' && $frm['about_story_ta'] ? $frm['about_story_ta'] : $frm['about_story'], 0, 110)) ?>...
          </p>

          <div style="display: flex; justify-content: space-between; align-items: center; margin-top: auto; padding-top: 0.75rem; border-top: 1px solid var(--color-border);">
            <span style="font-size: 0.85rem; font-weight: 700; color: #d97706;">
              ★ <?= number_format($frm['rating'], 1) ?> (<?= $frm['reviews_count'] ?> reviews)
            </span>
            <a href="/catalog?farmer_id=<?= $frm['id'] ?>" class="btn btn-outline btn-sm">
              View Produce
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 6. Call to Action Banner -->
<section style="padding: 5rem 0; background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%); color: #ffffff;">
  <div class="container" style="text-align: center; max-width: 750px;">
    <span class="badge" style="background: rgba(255, 255, 255, 0.2); color: #fef08a; margin-bottom: 1rem;">
      SUPPORT LOCAL AGRICULTURE
    </span>
    <h2 style="font-size: 2.6rem; font-weight: 800; margin-bottom: 1rem; line-height: 1.2;">
      Experience the Taste of Authentic Farm Fresh Produce
    </h2>
    <p style="font-size: 1.1rem; color: rgba(255, 255, 255, 0.85); margin-bottom: 2rem;">
      Order before 11:00 AM for same-day evening delivery directly to your home or schedule a farm pickup.
    </p>
    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
      <a href="/catalog" class="btn btn-accent btn-lg">
        <i class="fa-solid fa-basket-shopping"></i> Start Shopping Fresh
      </a>
      <a href="/register?role=farmer" class="btn btn-outline btn-lg" style="color: #ffffff; border-color: rgba(255, 255, 255, 0.5);">
        <i class="fa-solid fa-tractor"></i> Join as a Farmer
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
