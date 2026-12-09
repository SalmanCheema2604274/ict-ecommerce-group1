  </main>

  <div class="cart-backdrop" id="cart-backdrop" hidden></div>
  <aside class="cart-drawer" id="cart-drawer" aria-label="Shopping Bag" hidden>
    <div class="cart-drawer-header">
      <div>
        <p class="eyebrow">Your Selection</p>
        <h2 class="drawer-title">Shopping Bag</h2>
      </div>
      <button type="button" class="icon-btn" id="close-cart-btn" aria-label="Close shopping bag">&times;</button>
    </div>

    <div class="cart-drawer-body" id="cart-drawer-items">
      <p class="muted-text">Your shopping bag is currently empty.</p>
    </div>

    <div class="cart-drawer-footer">
      <div class="summary-row">
        <span>Subtotal</span>
        <strong class="mono tabular-nums" id="drawer-subtotal">Rs. 0</strong>
      </div>
      <div class="summary-row">
        <span>Delivery (Free over Rs. 10,000)</span>
        <span class="mono tabular-nums" id="drawer-shipping">Rs. 0</span>
      </div>
      <div class="summary-row summary-total">
        <span>Estimated Total</span>
        <strong class="mono tabular-nums" id="drawer-total">Rs. 0</strong>
      </div>
      <?php if (is_logged_in()): ?>
        <a href="shop.php#checkout-section" class="btn btn-primary btn-block" id="drawer-checkout-link">
          Proceed to Checkout
        </a>
      <?php else: ?>
        <a href="register.php?redirect=shop.php%23checkout-section" class="btn btn-primary btn-block" id="drawer-checkout-link">
          Proceed to Checkout
        </a>
      <?php endif; ?>
    </div>
  </aside>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <p class="brand-wordmark">Karigar Loom</p>
          <p class="footer-desc">
            Small-batch artisanal hoodies milled in heavyweight organic cotton, vat-dyed in indigo, and finished with heritage chain-stitch embroidery.
          </p>
        </div>

        <div>
          <p class="footer-heading">Storefront</p>
          <ul class="footer-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="shop.php">Shop Hoodies</a></li>
            <li><a href="journal.php">Lookbook Blog</a></li>
            <li><a href="about.php">About Us &amp; Team</a></li>
          </ul>
        </div>

        <div>
          <p class="footer-heading">Account &amp; Studio</p>
          <ul class="footer-links">
            <?php if (is_logged_in()): ?>
              <li><a href="logout.php">Sign Out (<?= e($_SESSION['name'] ?? '') ?>)</a></li>
            <?php else: ?>
              <li><a href="login.php">Customer Sign In</a></li>
              <li><a href="register.php">Create Account</a></li>
            <?php endif; ?>
            <?php if (is_admin()): ?>
              <li><a href="admin.php">Admin Inventory Console</a></li>
            <?php endif; ?>
            <li><a href="contact.php">Contact Us</a></li>
          </ul>
        </div>

        <div>
          <p class="footer-heading">Campus Studio</p>
          <p class="footer-address">Air University, Sector E-9, Islamabad</p>
          <p class="footer-meta mono tabular-nums">+92 51 926 2557 &middot; hello@karigarloom.pk</p>
          <div class="social-links">
            <a href="https://instagram.com" target="_blank" rel="noreferrer">Instagram</a>
            <span>&middot;</span>
            <a href="https://facebook.com" target="_blank" rel="noreferrer">Facebook</a>
            <span>&middot;</span>
            <a href="https://youtube.com" target="_blank" rel="noreferrer">YouTube</a>
          </div>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; 2026 Karigar Loom. All rights reserved.</p>
        <p>Small-Batch Artisanal Hoodies &middot; Crafted in Islamabad, Pakistan</p>
      </div>
    </div>
  </footer>

  <script src="assets/js/main.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
