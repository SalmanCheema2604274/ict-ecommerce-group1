<?php
require_once __DIR__ . '/includes/db_connect.php';

$page_title  = 'Shop Artisanal Hoodies — Karigar Loom';
$active_page = 'shop';

$categories = [];
if ($catRes = $conn->query("SELECT category_id, name FROM categories ORDER BY category_id ASC")) {
    while ($row = $catRes->fetch_assoc()) {
        $categories[] = $row;
    }
    $catRes->free();
}

$products = [];
$prodSql = "SELECT p.*, c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            ORDER BY p.featured DESC, p.product_id ASC";
if ($prodRes = $conn->query($prodSql)) {
    while ($row = $prodRes->fetch_assoc()) {
        $products[] = $row;
    }
    $prodRes->free();
}

$user_orders = [];
if (is_logged_in()) {
    $uid = (int)$_SESSION['user_id'];
    $oStmt = $conn->prepare("SELECT o.order_id, o.order_date, o.total_amount, o.address, o.status,
                                    GROUP_CONCAT(CONCAT(p.name,
                                        IF(oi.selected_color <> '' OR oi.selected_size <> '',
                                           CONCAT(' [', CONCAT_WS(', ', NULLIF(oi.selected_color, ''), IF(oi.selected_size <> '', CONCAT('Size ', oi.selected_size), NULL)), ']'),
                                           ''),
                                        ' (x', oi.quantity, ')') SEPARATOR ', ') AS items_list
                             FROM orders o
                             LEFT JOIN order_items oi ON o.order_id = oi.order_id
                             LEFT JOIN products p ON oi.product_id = p.product_id
                             WHERE o.user_id = ?
                             GROUP BY o.order_id
                             ORDER BY o.order_date DESC");
    // If the query cannot be prepared (e.g. database not migrated yet) show an empty history
    // instead of crashing the whole shop page.
    if ($oStmt) {
        $oStmt->bind_param('i', $uid);
        if ($oStmt->execute() && ($uRes = $oStmt->get_result())) {
            while ($row = $uRes->fetch_assoc()) {
                $user_orders[] = $row;
            }
        }
        $oStmt->close();
    }
}

$order_placed = isset($_GET['order_placed']) && $_GET['order_placed'] === '1';

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($order_placed): ?>
  <script>window.CLEAR_KARIGAR_CART = true;</script>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow">Small-Batch Studio Catalog</p>
        <h1 class="section-title">Shop Artisanal Hoodies</h1>
      </div>
      <p class="muted-text">
        Showing <strong id="shop-visible-count"><?= count($products) ?></strong> of <?= count($products) ?> pieces
      </p>
    </div>

    <div class="shop-toolbar">
      <div class="filter-pills" role="group" aria-label="Filter by category">
        <button type="button" class="filter-pill is-active" data-category-filter="all">All Styles</button>
        <?php foreach ($categories as $cat): ?>
          <button type="button"
                  class="filter-pill"
                  data-category-filter="<?= (int)$cat['category_id'] ?>">
            <?= e($cat['name']) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="shop-search-group">
        <input type="search"
               id="shop-search-input"
               class="form-input"
               style="min-width:220px;"
               placeholder="Search fabric, color, or fit..."
               aria-label="Search hoodies">
        <select id="shop-sort-select" class="form-select" style="width:auto;" aria-label="Sort products">
          <option value="featured">Sort: Featured</option>
          <option value="price-asc">Price: Low to High</option>
          <option value="price-desc">Price: High to Low</option>
        </select>
      </div>
    </div>

    <div class="grid-4" id="shop-products-grid">
      <?php foreach ($products as $p): ?>
        <article class="product-card"
                 data-id="<?= (int)$p['product_id'] ?>"
                 data-category="<?= (int)$p['category_id'] ?>"
                 data-price="<?= e($p['price']) ?>"
                 data-featured="<?= (int)$p['featured'] ?>"
                 data-search="<?= e($p['name'] . ' ' . $p['description'] . ' ' . ($p['category_name'] ?? '') . ' ' . ($p['colors'] ?? '')) ?>">
          <div>
            <a class="product-media" href="product.php?id=<?= (int)$p['product_id'] ?>" aria-label="View <?= e($p['name']) ?>">
              <img src="<?= e(resolve_image($p['image'])) ?>" alt="<?= e($p['name']) ?>">
              <?php if ((int)$p['featured'] === 1): ?>
                <span class="badge-featured">Featured</span>
              <?php endif; ?>
            </a>
            <div class="product-body">
              <p class="product-category"><?= e($p['category_name'] ?? 'Hoodie') ?></p>
              <h2 class="product-title"><a href="product.php?id=<?= (int)$p['product_id'] ?>"><?= e($p['name']) ?></a></h2>
              <p class="product-desc"><?= e($p['description']) ?></p>
            </div>
          </div>

          <div style="padding: 0 1.15rem 1.15rem;">
            <div class="product-footer">
              <div>
                <span class="product-price tabular-nums"><?= e(format_pkr((float)$p['price'])) ?></span>
                <span class="product-stock"><?= (int)$p['stock'] ?> available</span>
              </div>
              <a href="product.php?id=<?= (int)$p['product_id'] ?>"
                 class="btn <?= (int)$p['stock'] > 0 ? 'btn-primary' : 'btn-outline' ?> btn-sm">
                <?= (int)$p['stock'] > 0 ? 'Select Options' : 'Out of Stock' ?>
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="checkout-box" id="checkout-section">
      <p class="eyebrow">Order Placement</p>
      <h2 class="section-title" style="font-size:1.75rem;">Bag Summary &amp; Checkout</h2>

      <div class="checkout-grid">
        <div>
          <h3 style="font-size:1.1rem;margin-bottom:0.85rem;">Items in Your Shopping Bag</h3>
          <div id="checkout-items-summary" style="background:#fff;border:1px solid var(--border-subtle);border-radius:8px;padding:1rem;">
            <p class="muted-text">Loading bag items...</p>
          </div>

          <div style="margin-top:1rem;background:#fff;border:1px solid var(--border-subtle);border-radius:8px;padding:1rem;">
            <div class="summary-row">
              <span>Merchandise Subtotal</span>
              <strong class="mono tabular-nums" id="checkout-subtotal">Rs. 0</strong>
            </div>
            <div class="summary-row">
              <span>Courier Delivery (Free above Rs. 10,000)</span>
              <span class="mono tabular-nums" id="checkout-shipping">Rs. 0</span>
            </div>
            <div class="summary-row summary-total" style="margin-bottom:0;">
              <span>Total Payable (<span id="checkout-payment-label">Cash on Delivery</span>)</span>
              <strong class="mono tabular-nums" id="checkout-total">Rs. 0</strong>
            </div>
          </div>
        </div>

        <div>
          <h3 style="font-size:1.1rem;margin-bottom:0.85rem;">Shipping &amp; Customer Verification</h3>
          <?php if (!is_logged_in()): ?>
            <div style="background:#fff;border:1px solid var(--border-subtle);border-radius:8px;padding:1.5rem;">
              <p style="font-weight:600;margin-bottom:0.5rem;">Sign in required to complete checkout</p>
              <p class="muted-text" style="margin-bottom:1.15rem;">
                Only authenticated customers can place orders so your delivery address and order history remain linked to your account.
              </p>
              <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                <a href="register.php?redirect=shop.php%23checkout-section" class="btn btn-primary">Create Account &amp; Checkout</a>
                <a href="login.php?redirect=shop.php%23checkout-section" class="btn btn-outline">Sign In to Checkout</a>
              </div>
            </div>
          <?php else: ?>
            <form action="checkout.php" method="POST" id="checkout-form" style="background:#fff;border:1px solid var(--border-subtle);border-radius:8px;padding:1.5rem;">
              <?= csrf_field() ?>
              <input type="hidden" name="cart_json" id="checkout-cart-json" value="[]">

              <div class="form-group">
                <label class="form-label" for="checkout-name">Customer Name</label>
                <input type="text" id="checkout-name" class="form-input" value="<?= e($_SESSION['name'] ?? '') ?>" disabled>
              </div>

              <div class="form-group">
                <label class="form-label" for="checkout-address">Delivery Address *</label>
                <textarea id="checkout-address"
                          name="address"
                          rows="3"
                          class="form-textarea"
                          required><?= e($_SESSION['address'] ?? '') ?></textarea>
              </div>

              <div class="form-group">
                <span class="form-label" id="payment-method-group-label">Payment Method *</span>
                <div class="payment-methods" role="radiogroup" aria-labelledby="payment-method-group-label">
                  <label class="payment-option is-selected" for="pay-cod">
                    <input type="radio" id="pay-cod" name="payment_method" value="cod" checked>
                    <div class="payment-option-body">
                      <div class="payment-option-top">
                        <strong>Cash on Delivery (COD)</strong>
                        <span class="payment-badge">Default</span>
                      </div>
                      <span class="payment-option-sub">Pay in cash upon courier arrival at your doorstep.</span>
                    </div>
                  </label>

                  <label class="payment-option" for="pay-card">
                    <input type="radio" id="pay-card" name="payment_method" value="card">
                    <div class="payment-option-body">
                      <div class="payment-option-top">
                        <strong>Credit / Debit Card</strong>
                        <span class="card-brands mono">VISA &middot; MC &middot; PAYPAK</span>
                      </div>
                      <span class="payment-option-sub">Pay securely with Visa, Mastercard, PayPak, or UnionPay.</span>
                    </div>
                  </label>
                </div>
              </div>

              <div class="card-details-panel" id="card-payment-fields" hidden>
                <div class="form-group">
                  <label class="form-label" for="card-name">Cardholder Name *</label>
                  <input type="text"
                         id="card-name"
                         name="card_name"
                         class="form-input"
                         autocomplete="cc-name"
                         placeholder="Name on card">
                </div>

                <div class="form-group">
                  <label class="form-label" for="card-number">Card Number *</label>
                  <input type="text"
                         id="card-number"
                         name="card_number"
                         class="form-input mono"
                         inputmode="numeric"
                         maxlength="19"
                         autocomplete="cc-number"
                         placeholder="4532 0151 1283 4242">
                </div>

                <div class="card-split-row">
                  <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" for="card-expiry">Expiry Date *</label>
                    <input type="text"
                           id="card-expiry"
                           name="card_expiry"
                           class="form-input mono"
                           inputmode="numeric"
                           maxlength="5"
                           autocomplete="cc-exp"
                           placeholder="MM/YY">
                  </div>
                  <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" for="card-cvv">CVV / CVC *</label>
                    <input type="password"
                           id="card-cvv"
                           name="card_cvv"
                           class="form-input mono"
                           inputmode="numeric"
                           maxlength="4"
                           autocomplete="cc-csc"
                           placeholder="123">
                  </div>
                </div>
              </div>

              <span class="field-error" id="err-checkout"></span>

              <button type="submit" id="checkout-submit-btn" class="btn btn-primary btn-block" style="margin-top:0.5rem;">
                Confirm &amp; Place Order
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if (is_logged_in()): ?>
      <div style="margin-top:3rem;">
        <div class="section-header" style="margin-bottom:1.25rem;">
          <div>
            <p class="eyebrow">Account Order History</p>
            <h2 class="section-title" style="font-size:1.55rem;">Your Placed Orders (<?= count($user_orders) ?>)</h2>
          </div>
        </div>
        <?php if (count($user_orders) === 0): ?>
          <p class="muted-text">No orders placed under this account yet.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Order #</th>
                  <th>Date</th>
                  <th>Items Ordered</th>
                  <th>Delivery Address</th>
                  <th>Total</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($user_orders as $uo): ?>
                  <tr>
                    <td class="mono">#<?= (int)$uo['order_id'] ?></td>
                    <td class="mono"><?= e($uo['order_date']) ?></td>
                    <td><?= e($uo['items_list'] ?? '—') ?></td>
                    <td><?= e($uo['address']) ?></td>
                    <td class="mono"><?= e(format_pkr((float)$uo['total_amount'])) ?></td>
                    <td><strong><?= e($uo['status']) ?></strong></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
