/**
 * AGRIVA Bilingual Translation Dictionary & Localization Engine
 * English & Tamil (தமிழ்)
 */

const AgrivaI18n = {
  currentLang: localStorage.getItem('agriva_lang') || 'en',

  translations: {
    // Brand & Header
    'brand_name': { en: 'AGRIVA', ta: 'அக்ரிவா' },
    'tagline': { en: 'Direct from Nature to Your Doorstep', ta: 'இயற்கையின் மடியிலிருந்து உங்கள் இல்லத்திற்கு' },
    'nav_home': { en: 'Home', ta: 'முகப்பு' },
    'nav_products': { en: 'Products', ta: 'பொருட்கள்' },
    'nav_catalog': { en: 'Browse Produce', ta: 'பண்ணைப் பொருட்கள்' },
    'nav_farmers': { en: 'Partner Farmers', ta: 'விவசாயிகள்' },
    'nav_how_it_works': { en: 'How it Works', ta: 'செயல்படும் முறை' },
    'nav_cart': { en: 'Cart', ta: 'கூடை' },
    'nav_login': { en: 'Login', ta: 'உள்நுழை' },
    'nav_register': { en: 'Register', ta: 'பதிவு செய்' },
    'nav_dashboard': { en: 'Dashboard', ta: 'டாஷ்போர்டு' },
    'nav_orders': { en: 'My Orders', ta: 'என் ஆர்டர்கள்' },
    'nav_logout': { en: 'Logout', ta: 'வெளியேறு' },

    // Hero Section
    'hero_pill': { en: '🌾 Zero Middlemen • 100% Direct from Farm', ta: '🌾 இடைத்தரகர்கள் இல்லை • 100% நேரடி பண்ணை' },
    'hero_title_1': { en: 'Fresh Harvests from Local Farms,', ta: 'உள்ளூர் பண்ணைகளின் புதிய அறுவடை,' },
    'hero_title_2': { en: 'Delivered at True Prices.', ta: 'நேர்மையான விலையில் உங்கள் இல்லத்தில்.' },
    'hero_desc': { en: 'Connect directly with certified farmers across Tamil Nadu. Enjoy same-day harvested vegetables, tree-ripened fruits, A2 cow milk and cold-pressed oils.', ta: 'தமிழ்நாட்டின் இயற்கை விவசாயிகளுடன் நேரடியாக இணையுங்கள். அன்றே அறுவடை செய்யப்பட்ட காய்கறிகள், நாட்டுப் பழங்கள், A2 பால் மற்றும் மரச்செக்கு எண்ணெய்கள் பெறுங்கள்.' },
    'search_placeholder': { en: 'Search tomatoes, A2 milk, mangoes, farm name...', ta: 'தக்காளி, A2 பால், மாம்பழம், பண்ணை பெயர் தேடவும்...' },
    'all_categories': { en: 'All Categories', ta: 'அனைத்து பிரிவுகள்' },
    'search_btn': { en: 'Search Produce', ta: 'தேடுக' },
    'stat_farmers': { en: 'Verified Farmers', ta: 'உறுதிசெய்த விவசாயிகள்' },
    'stat_products': { en: 'Fresh Produce Items', ta: 'பண்ணைப் பொருட்கள்' },
    'stat_rating': { en: 'Customer Trust Rating', ta: 'வாடிக்கையாளர் மதிப்பீடு' },

    // Product Card
    'add_to_cart': { en: 'Add to Cart', ta: 'கூடையில் சேர்' },
    'buy_now': { en: 'Buy Now', ta: 'உடனே வாங்கு' },
    'organic': { en: '100% Organic', ta: '100% இயற்கை' },
    'fresh_today': { en: 'Harvested Today', ta: 'இன்று அறுவடை' },
    'out_of_stock': { en: 'Sold Out Today', ta: 'இன்று முடிந்தது' },
    'remaining': { en: 'left today', ta: 'இன்று உள்ளது' },
    'view_details': { en: 'View Farm Details', ta: 'பண்ணை விவரங்கள்' },

    // Checkout & Cart
    'order_summary': { en: 'Order Summary', ta: 'ஆர்டர் சுருக்கம்' },
    'fulfillment_mode': { en: 'Choose Fulfillment Mode', ta: 'டெலிவரி முறையை தேர்வு செய்க' },
    'self_pickup': { en: 'Self Pickup at Farm', ta: 'பண்ணையில் நேரடி பிக்கப்' },
    'self_pickup_desc': { en: 'Direct payment to farmer • 0 Delivery Fee • Scheduled pickup time', ta: 'விவசாயியிடம் நேரடி கட்டணம் • டெலிவரி கட்டணம் இல்லை • குறிப்பிட்ட நேரத்தில் பெறலாம்' },
    'home_delivery': { en: 'AGRIVA Home Delivery', ta: 'AGRIVA வீட்டு டெலிவரி' },
    'home_delivery_desc': { en: 'Doorstep delivery by partner • Live tracking • Online / COD', ta: 'வீட்டுக்கே வந்து டெலிவரி • நேரலை கண்காணிப்பு • ஆன்லைன் / COD' },
    'delivery_address': { en: 'Delivery Address', ta: 'டெலிவரி முகவரி' },
    'payment_method': { en: 'Payment Method', ta: 'கட்டண முறை' },
    'online_payment': { en: 'Online Payment (UPI, Cards, NetBanking)', ta: 'ஆன்லைன் கட்டணம் (UPI, கார்டுகள்)' },
    'cash_on_delivery': { en: 'Cash on Delivery (COD)', ta: 'பொருளைப் பெற்று பணம் செலுத்துதல்' },
    'place_order_btn': { en: 'Confirm & Place Order', ta: 'ஆர்டரை உறுதி செய்க' },

    // Online Payment Module
    'pay_title': { en: 'Complete Online Payment', ta: 'ஆன்லைன் கட்டணத்தை முடிக்கவும்' },
    'pay_escrow': { en: 'AGRIVA Secure Escrow Gateway', ta: 'AGRIVA பாதுகாப்பான கட்டண வாயில்' },
    'pay_security_note': { en: '256-Bit SSL Encrypted • Direct Farmer Remittance • Zero Middlemen', ta: '256-பிட் SSL பாதுகாப்பு • விவசாயிகளுக்கு நேரடி பட்டுவாடா • இடைத்தரகர்கள் இல்லை' },
    'pay_live_status': { en: 'Live Payment Status', ta: 'நேரலை கட்டண நிலை' },
    'pay_tab_qr': { en: 'Instant UPI QR Code', ta: 'உடனடி UPI QR குறியீடு' },
    'pay_tab_sandbox': { en: 'Test Gateway (Sandbox Demo)', ta: 'பரிசோதனை வாயில் (டெமோ)' },
    'pay_scan_title': { en: 'Scan & Pay Any UPI App', ta: 'எந்தவொரு UPI செயலியிலும் ஸ்கேன் செய்யவும்' },
    'pay_vpa_label': { en: 'Configured AGRIVA VPA / UPI ID', ta: 'அக்ரிவா UPI முகவரி' },
    'pay_open_app': { en: 'Open in UPI App (GPay / PhonePe / Paytm)', ta: 'UPI செயலியில் திறக்கவும்' },
    'pay_submit_step': { en: 'Step 2: Submit 12-Digit UPI Reference (UTR)', ta: 'படி 2: 12 இலக்க UPI குறிப்பு எண்ணை (UTR) உள்ளிடவும்' },
    'pay_completed_btn': { en: 'I Have Completed Payment', ta: 'நான் கட்டணம் செலுத்திவிட்டேன்' },
    'pay_invoice_summary': { en: 'Order Invoice Summary', ta: 'ஆர்டர் விலைப்பட்டியல் சுருக்கம்' },
    'pay_exact_amount': { en: 'Exact Payable Amount', ta: 'செலுத்த வேண்டிய துல்லியமான தொகை' },

    // Notifications & Messages
    'login_success': { en: 'Login Successful! Welcome back.', ta: 'உள்நுழைவு வெற்றிகரமாக முடிந்தது! நல்வரவு.' },
    'order_placed_success': { en: 'Order Placed Successfully!', ta: 'ஆர்டர் வெற்றிகரமாக பதிவு செய்யப்பட்டது!' },
    'item_added_cart': { en: 'Item added to your harvest cart!', ta: 'பொருள் உங்கள் கூடையில் சேர்க்கப்பட்டது!' },

    // Multi-Role Dashboards
    'farmer_portal': { en: 'Farmer Harvest Portal', ta: 'விவசாயி அறுவடை தளம்' },
    'daily_availability_title': { en: "Today's Harvest Availability & Price Engine", ta: 'இன்றைய அறுவடை இருப்பு மற்றும் விலை மேலாண்மை' },
    'delivery_portal': { en: 'Delivery Partner Portal', ta: 'டெலிவரி கூட்டாளர் தளம்' },
    'staff_portal': { en: 'Staff Operations Portal', ta: 'பணியாளர் செயல்பாட்டு தளம்' },
    'admin_portal': { en: 'Super Admin Command Center', ta: 'தலைமை நிர்வாகக் கட்டுப்பாட்டு தளம்' }
  },

  init() {
    this.applyLanguage(this.currentLang);
    this.bindEvents();
  },

  t(key) {
    if (this.translations[key]) {
      return this.translations[key][this.currentLang] || this.translations[key]['en'];
    }
    return key;
  },

  setLanguage(lang) {
    if (!['en', 'ta'].includes(lang)) return;
    this.currentLang = lang;
    localStorage.setItem('agriva_lang', lang);
    document.documentElement.lang = lang;
    document.body.setAttribute('lang', lang);

    // Sync with backend session
    fetch('/api/auth/switch-lang', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `lang=${lang}`
    }).catch(() => {});

    this.applyLanguage(lang);

    // Update active pill UI
    document.querySelectorAll('.lang-btn').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.lang === lang);
    });

    // Fire custom event
    window.dispatchEvent(new CustomEvent('agriva:languageChanged', { detail: { lang } }));
  },

  applyLanguage(lang) {
    document.querySelectorAll('[data-i18n]').forEach(el => {
      const key = el.getAttribute('data-i18n');
      if (this.translations[key]) {
        const text = this.translations[key][lang] || this.translations[key]['en'];
        if (el.tagName === 'INPUT' && el.hasAttribute('placeholder')) {
          el.placeholder = text;
        } else {
          el.textContent = text;
        }
      }
    });

    document.querySelectorAll('.bilingual-text').forEach(el => {
      const enText = el.getAttribute('data-en');
      const taText = el.getAttribute('data-ta');
      if (enText && taText) {
        el.textContent = (lang === 'ta') ? taText : enText;
      }
    });
  },

  bindEvents() {
    document.addEventListener('click', e => {
      const btn = e.target.closest('.lang-btn');
      if (btn && btn.dataset.lang) {
        this.setLanguage(btn.dataset.lang);
      }
    });
  }
};

document.addEventListener('DOMContentLoaded', () => AgrivaI18n.init());
