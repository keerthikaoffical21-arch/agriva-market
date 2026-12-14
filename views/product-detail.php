<?php
require_once __DIR__ . '/layout/header.php';

use Agriva\Models\Product;
use Agriva\Models\Review;

$productId = (int)($id ?? $_GET['id'] ?? 1);
$product = Product::getById($productId);

if (!$product) {
    echo "<div class='container' style='padding: 4rem 1.5rem; text-align: center;'><h2>Product Not Found</h2><a href='/catalog' class='btn btn-primary'>Browse Catalog</a></div>";
    require_once __DIR__ . '/layout/footer.php';
    exit;
}

$reviews = Review::getByProduct($productId);
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <!-- Breadcrumb -->
  <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.5rem;">
    <a href="/">Home</a> / <a href="/catalog">Produce</a> / <a href="/catalog?category=<?= htmlspecialchars($product['category_slug']) ?>"><?= htmlspecialchars($product['category_name_en']) ?></a> / <span><?= htmlspecialchars($product['title_en']) ?></span>
  </div>

  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3.5rem; margin-bottom: 4rem;">
    <!-- Left: Image Gallery & Freshness Badges -->
    <div>
      <div style="border-radius: var(--radius-xl); overflow: hidden; border: 1px solid var(--color-border); background: #f8fafc; height: 420px; margin-bottom: 1rem; position: relative;">
        <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['title_en']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
        <div style="position: absolute; top: 1rem; left: 1rem; display: flex; gap: 0.5rem;">
          <?php if ($product['is_organic']): ?>
            <span class="badge badge-organic" style="font-size: 0.85rem; padding: 0.4rem 0.8rem;"><i class="fa-solid fa-leaf"></i> 100% Organic Certified</span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Right: Pricing, Availability & Actions -->
    <div>
      <span class="badge badge-primary" style="margin-bottom: 0.75rem;">
        <?= htmlspecialchars($currentLang === 'ta' ? $product['category_name_ta'] : $product['category_name_en']) ?>
      </span>

      <h1 style="font-size: 2.3rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 0.5rem; line-height: 1.2;">
        <?= htmlspecialchars($currentLang === 'ta' ? $product['title_ta'] : $product['title_en']) ?>
      </h1>

      <div style="display: flex; align-items: center; gap: 1.5rem; margin-bottom: 1.5rem; font-size: 0.95rem;">
        <div style="color: #d97706; font-weight: 700;">
          ★ <?= number_format($product['rating'], 1) ?> (<?= $product['reviews_count'] ?> customer reviews)
        </div>
        <div style="color: var(--color-text-muted);">
          <i class="fa-solid fa-location-dot" style="color: var(--color-primary);"></i> <?= htmlspecialchars($product['farm_district']) ?>
        </div>
      </div>

      <!-- Price Box -->
      <div style="background: var(--color-surface); border: 1.5px solid var(--color-border); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 2rem;">
        <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 0.75rem;">
          <div>
            <span style="font-size: 2.2rem; font-weight: 800; color: var(--color-primary);">
              ₹<?= number_format($product['current_price'], 2) ?>
            </span>
            <span style="font-size: 1rem; color: var(--color-text-muted); font-weight: 600;">
              / <?= htmlspecialchars($product['unit_value']) ?>
            </span>
          </div>

          <?php if ($product['is_available_today'] && $product['today_remaining_qty'] > 0): ?>
            <span class="badge badge-success" style="font-size: 0.85rem; padding: 0.35rem 0.8rem;">
              <i class="fa-solid fa-circle-check"></i> In Stock Today: <?= $product['today_remaining_qty'] ?> <?= htmlspecialchars($product['unit']) ?>
            </span>
          <?php else: ?>
            <span class="badge badge-danger" style="font-size: 0.85rem; padding: 0.35rem 0.8rem;">
              Sold Out Today
            </span>
          <?php endif; ?>
        </div>

        <p style="font-size: 0.85rem; color: var(--color-sprout-dark); font-weight: 600;">
          <i class="fa-solid fa-sun"></i> <?= htmlspecialchars($currentLang === 'ta' ? $product['harvest_notes_ta'] : $product['harvest_notes_en']) ?>
        </p>

        <?php if ($product['is_available_today'] && $product['today_remaining_qty'] > 0): ?>
          <?php if ($isLoggedIn): ?>
            <div style="display: flex; gap: 1rem; align-items: center; margin-top: 1.5rem;">
              <div style="display: flex; align-items: center; border: 1.5px solid var(--color-border); border-radius: var(--radius-md); overflow: hidden;">
                <button type="button" style="border: none; background: var(--color-surface-subtle); padding: 0.75rem 1rem; cursor: pointer; font-weight: 800;" onclick="let q = document.getElementById('product-qty'); if(q.value > 1) q.value--;">-</button>
                <input type="number" id="product-qty" value="1" min="1" max="<?= $product['today_remaining_qty'] ?>" class="qty-input" data-id="<?= $product['id'] ?>" style="width: 55px; text-align: center; border: none; font-weight: 700; font-size: 1rem; outline: none;">
                <button type="button" style="border: none; background: var(--color-surface-subtle); padding: 0.75rem 1rem; cursor: pointer; font-weight: 800;" onclick="let q = document.getElementById('product-qty'); if(q.value < <?= $product['today_remaining_qty'] ?>) q.value++;">+</button>
              </div>

              <button type="button" class="btn btn-outline btn-add-to-cart" 
                      style="flex: 1; padding: 0.85rem;"
                      data-id="<?= $product['id'] ?>" 
                      data-title="<?= htmlspecialchars($currentLang === 'ta' ? $product['title_ta'] : $product['title_en']) ?>"
                      data-price="<?= $product['current_price'] ?>"
                      data-unit="<?= htmlspecialchars($product['unit']) ?>"
                      data-image="<?= htmlspecialchars($product['image_url']) ?>">
                <i class="fa-solid fa-cart-plus"></i> <span data-i18n="add_to_cart">Add to Cart</span>
              </button>

              <button type="button" class="btn btn-primary btn-buy-now" 
                      style="flex: 1; padding: 0.85rem;"
                      data-id="<?= $product['id'] ?>" 
                      data-title="<?= htmlspecialchars($currentLang === 'ta' ? $product['title_ta'] : $product['title_en']) ?>"
                      data-price="<?= $product['current_price'] ?>"
                      data-unit="<?= htmlspecialchars($product['unit']) ?>"
                      data-image="<?= htmlspecialchars($product['image_url']) ?>">
                <span data-i18n="buy_now">Buy Now</span>
              </button>
            </div>
          <?php else: ?>
            <div style="margin-top: 1.5rem;">
              <a href="/login?redirect=<?= urlencode('/product/' . $product['id']) ?>" class="btn btn-primary" style="width: 100%; padding: 0.9rem; text-align: center;">
                <i class="fa-solid fa-lock"></i> Login to Purchase This Harvest
              </a>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <!-- Produce Description -->
      <div style="margin-bottom: 2rem;">
        <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.6rem;">About This Harvest</h4>
        <p style="color: var(--color-text-muted); line-height: 1.7; font-size: 0.95rem;">
          <?= nl2br(htmlspecialchars($currentLang === 'ta' && $product['description_ta'] ? $product['description_ta'] : $product['description_en'])) ?>
        </p>
      </div>

      <!-- Farm Info Card -->
      <div class="card" style="background: var(--color-surface-subtle); border: 1.5px solid var(--color-border);">
        <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 0.75rem;">
          <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--color-primary); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
            <i class="fa-solid fa-tractor"></i>
          </div>
          <div>
            <h4 style="font-size: 1.1rem; font-weight: 700;">
              <?= htmlspecialchars($currentLang === 'ta' && $product['farm_name_ta'] ? $product['farm_name_ta'] : $product['farm_name']) ?>
            </h4>
            <div style="font-size: 0.85rem; color: var(--color-text-muted);">
              Cultivated by <?= htmlspecialchars($product['farmer_name']) ?> • Verified Farmer
            </div>
          </div>
        </div>
        <p style="font-size: 0.85rem; color: var(--color-text-muted); line-height: 1.5;">
          <i class="fa-solid fa-location-arrow"></i> <?= htmlspecialchars($product['farm_address']) ?>
        </p>
        <p style="font-size: 0.82rem; color: var(--color-primary); margin-top: 0.5rem; font-weight: 600;">
          <i class="fa-solid fa-person-walking"></i> Pickup Instructions: <?= htmlspecialchars($product['pickup_instructions']) ?>
        </p>
      </div>
    </div>
  </div>

  <!-- Customer Reviews Section -->
  <div style="border-top: 1px solid var(--color-border); padding-top: 3rem;">
    <h3 style="font-size: 1.6rem; font-weight: 800; margin-bottom: 1.5rem;">
      Customer Ratings & Verified Feedback (<?= count($reviews) ?>)
    </h3>

    <?php if (empty($reviews)): ?>
      <p style="color: var(--color-text-muted);">No reviews submitted yet for this harvest. Be the first to try it!</p>
    <?php else: ?>
      <div class="grid grid-cols-2" style="gap: 1.5rem;">
        <?php foreach ($reviews as $rev): ?>
          <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
              <div style="display: flex; align-items: center; gap: 0.6rem;">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--color-primary-subtle); color: var(--color-primary); display: flex; align-items: center; justify-content: center; font-weight: 700;">
                  <?= strtoupper(substr($rev['customer_name'], 0, 1)) ?>
                </div>
                <div>
                  <div style="font-weight: 700; font-size: 0.95rem;"><?= htmlspecialchars($rev['customer_name']) ?></div>
                  <div style="font-size: 0.75rem; color: var(--color-success); font-weight: 600;"><i class="fa-solid fa-circle-check"></i> Verified Purchase</div>
                </div>
              </div>
              <div style="color: #d97706; font-weight: 700;">
                <?= str_repeat('★', $rev['rating']) ?>
              </div>
            </div>

            <p style="font-size: 0.9rem; color: var(--color-text-main); line-height: 1.5;">
              <?= htmlspecialchars($currentLang === 'ta' && $rev['comment_ta'] ? $rev['comment_ta'] : $rev['comment_en']) ?>
            </p>

            <?php if (!empty($rev['farmer_reply'])): ?>
              <div style="margin-top: 1rem; background: var(--color-surface-subtle); padding: 0.75rem 1rem; border-radius: var(--radius-sm); font-size: 0.82rem; border-left: 3px solid var(--color-primary);">
                <strong>Farmer Response:</strong> <?= htmlspecialchars($rev['farmer_reply']) ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
