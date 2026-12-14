  <!-- Footer -->
  <footer style="background-color: var(--color-primary-dark); color: #ffffff; padding: 4rem 0 2rem 0; margin-top: auto; border-top: 1px solid rgba(255, 255, 255, 0.1);">
    <div class="container">
      <div class="grid grid-cols-4" style="gap: 3rem; margin-bottom: 3rem;">
        <div>
          <div style="font-size: 1.6rem; font-weight: 800; color: #fbbf24; margin-bottom: 0.75rem;">AGRIVA</div>
          <p style="font-size: 0.9rem; color: rgba(255, 255, 255, 0.75); line-height: 1.6; margin-bottom: 1.5rem;">
            Connecting conscious consumers directly with certified organic and natural farmers across Tamil Nadu. Fair pricing, zero middleman exploitation.
          </p>
          <div style="display: flex; gap: 0.75rem;">
            <a href="#" style="color: #ffffff; background: rgba(255, 255, 255, 0.1); width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;"><i class="fa-brands fa-whatsapp"></i></a>
            <a href="#" style="color: #ffffff; background: rgba(255, 255, 255, 0.1); width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;"><i class="fa-brands fa-instagram"></i></a>
            <a href="#" style="color: #ffffff; background: rgba(255, 255, 255, 0.1); width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;"><i class="fa-brands fa-youtube"></i></a>
          </div>
        </div>

        <div>
          <h4 style="font-size: 1rem; font-weight: 700; color: #ffffff; margin-bottom: 1.25rem; text-transform: uppercase; letter-spacing: 0.05em;">Categories</h4>
          <ul style="list-style: none; display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.9rem;">
            <li><a href="/catalog?category=vegetables" style="color: rgba(255, 255, 255, 0.75);">Farm Fresh Vegetables</a></li>
            <li><a href="/catalog?category=fruits" style="color: rgba(255, 255, 255, 0.75);">Orchard Fresh Fruits</a></li>
            <li><a href="/catalog?category=dairy-honey" style="color: rgba(255, 255, 255, 0.75);">Native A2 Milk & Honey</a></li>
            <li><a href="/catalog?category=grains-millets" style="color: rgba(255, 255, 255, 0.75);">Heritage Rice & Millets</a></li>
            <li><a href="/catalog?category=spices-herbs" style="color: rgba(255, 255, 255, 0.75);">Spices & Cold Oils</a></li>
          </ul>
        </div>

        <div>
          <h4 style="font-size: 1rem; font-weight: 700; color: #ffffff; margin-bottom: 1.25rem; text-transform: uppercase; letter-spacing: 0.05em;">Portals</h4>
          <ul style="list-style: none; display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.9rem;">
            <li><a href="/login" style="color: rgba(255, 255, 255, 0.75);">Customer Login</a></li>
            <li><a href="/login" style="color: rgba(255, 255, 255, 0.75);">Admin & Staff Portal</a></li>
            <li><a href="/register?role=farmer" style="color: rgba(255, 255, 255, 0.75);">Farmer Registration</a></li>
          </ul>
        </div>

        <div>
          <h4 style="font-size: 1rem; font-weight: 700; color: #ffffff; margin-bottom: 1.25rem; text-transform: uppercase; letter-spacing: 0.05em;">Agri Helpline</h4>
          <p style="font-size: 0.9rem; color: rgba(255, 255, 255, 0.75); margin-bottom: 0.75rem;">
            <i class="fa-solid fa-phone" style="color: #fbbf24; margin-right: 0.5rem;"></i> +91 800 424 7482
          </p>
          <p style="font-size: 0.9rem; color: rgba(255, 255, 255, 0.75); margin-bottom: 1.25rem;">
            <i class="fa-solid fa-envelope" style="color: #fbbf24; margin-right: 0.5rem;"></i> care@agriva.com
          </p>
          <div style="background: rgba(255, 255, 255, 0.1); padding: 0.75rem 1rem; border-radius: var(--radius-md); font-size: 0.8rem; color: #fef08a;">
            <i class="fa-solid fa-shield-halved"></i> 100% Secure Checkout & Fair Farmer Payouts
          </div>
        </div>
      </div>

      <div style="border-top: 1px solid rgba(255, 255, 255, 0.15); padding-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; color: rgba(255, 255, 255, 0.6); flex-wrap: wrap; gap: 1rem;">
        <div>© <?= date('Y') ?> AGRIVA Marketplace. Built with HTML5, CSS3, Vanilla JS, PHP & MySQL.</div>
        <div style="display: flex; gap: 1.5rem;">
          <span>Bilingual EN / தமிழ்</span>
          <span>Verified Organic Farms</span>
          <span>Coimbatore • Salem • Thanjavur</span>
        </div>
      </div>
    </div>
  </footer>

  <!-- Core Scripts -->
  <script src="/assets/js/i18n.js"></script>
  <script src="/assets/js/app.js"></script>
  <script src="/assets/js/cart.js"></script>
  <script src="/assets/js/drift-wall.js"></script>
</body>
</html>
