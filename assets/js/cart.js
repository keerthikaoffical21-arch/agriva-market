/**
 * AGRIVA Client-Side Reactive Shopping Cart
 */

const AgrivaCart = {
  items: JSON.parse(localStorage.getItem('agriva_cart') || '[]'),

  isAuthenticated() {
    return Boolean(window.AGRIVA_AUTH && window.AGRIVA_AUTH.isLoggedIn);
  },

  requireAuthRedirect() {
    const current = encodeURIComponent(window.location.pathname + window.location.search);
    AgrivaApp.showToast('error', 'Login Required', 'Please login to purchase produce on AGRIVA.');
    setTimeout(() => {
      window.location.href = `/login?redirect=${current}`;
    }, 700);
  },

  init() {
    this.updateBadge();
    this.bindEvents();
  },

  getItems() {
    return this.isAuthenticated() ? this.items : [];
  },

  save() {
    localStorage.setItem('agriva_cart', JSON.stringify(this.items));
    this.updateBadge();
    window.dispatchEvent(new CustomEvent('agriva:cartUpdated', { detail: { items: this.items } }));
  },

  addItem(productId, title, price, unit = 'kg', image = '', qty = 1) {
    if (!this.isAuthenticated()) {
      this.requireAuthRedirect();
      return;
    }
    productId = parseInt(productId);
    qty = parseFloat(qty) || 1;

    const existing = this.items.find(i => i.product_id === productId);
    if (existing) {
      existing.quantity += qty;
    } else {
      this.items.push({
        product_id: productId,
        title: title,
        unit_price: parseFloat(price),
        unit: unit,
        image_url: image,
        quantity: qty
      });
    }

    this.save();
    AgrivaApp.showToast('success', AgrivaI18n.t('item_added_cart'), `${title} (${qty} ${unit})`);
  },

  buyNow(productId, title, price, unit = 'kg', image = '') {
    if (!this.isAuthenticated()) {
      this.requireAuthRedirect();
      return;
    }
    this.items = [{
      product_id: parseInt(productId),
      title: title,
      unit_price: parseFloat(price),
      unit: unit,
      image_url: image,
      quantity: 1
    }];
    this.save();
    window.location.href = '/checkout';
  },

  updateQuantity(productId, qty) {
    productId = parseInt(productId);
    qty = parseFloat(qty);

    const index = this.items.findIndex(i => i.product_id === productId);
    if (index !== -1) {
      if (qty <= 0) {
        this.items.splice(index, 1);
      } else {
        this.items[index].quantity = qty;
      }
      this.save();
    }
  },

  removeItem(productId) {
    productId = parseInt(productId);
    this.items = this.items.filter(i => i.product_id !== productId);
    this.save();
    AgrivaApp.showToast('info', 'Item Removed', 'Product removed from your cart.');
  },

  clear() {
    this.items = [];
    this.save();
  },

  getCount() {
    return this.items.reduce((sum, item) => sum + (item.quantity > 0 ? 1 : 0), 0);
  },

  getTotal() {
    return this.items.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
  },

  updateBadge() {
    const badges = document.querySelectorAll('.cart-counter, .nav-cart-badge');
    const count = this.isAuthenticated() ? this.getCount() : 0;
    badges.forEach(b => {
      b.textContent = count;
      b.style.display = count > 0 ? 'inline-flex' : 'none';
    });
  },

  bindEvents() {
    document.addEventListener('click', e => {
      // Add to cart button
      const addBtn = e.target.closest('.btn-add-to-cart');
      if (addBtn) {
        const id = addBtn.dataset.id;
        const title = addBtn.dataset.title;
        const price = addBtn.dataset.price;
        const unit = addBtn.dataset.unit || 'kg';
        const img = addBtn.dataset.image || '';
        const qtyInput = document.querySelector(`.qty-input[data-id="${id}"]`);
        const qty = qtyInput ? parseFloat(qtyInput.value) : 1;

        this.addItem(id, title, price, unit, img, qty);
      }

      // Buy now button
      const buyBtn = e.target.closest('.btn-buy-now');
      if (buyBtn) {
        const id = buyBtn.dataset.id;
        const title = buyBtn.dataset.title;
        const price = buyBtn.dataset.price;
        const unit = buyBtn.dataset.unit || 'kg';
        const img = buyBtn.dataset.image || '';
        this.buyNow(id, title, price, unit, img);
      }
    });
  }
};

document.addEventListener('DOMContentLoaded', () => AgrivaCart.init());
