<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/variants.php';

if (!is_admin()) {
    set_flash('error', 'Administrator sign-in required to access the Admin Console.');
    header('Location: login.php?redirect=admin.php');
    exit;
}

$page_title  = 'Admin Console — Karigar Loom';
$active_page = 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid or expired security token. Please try again.');
        header('Location: admin.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add_product') {
        $name   = trim($_POST['name'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $price  = (float)($_POST['price'] ?? 0);
        $stock  = (int)($_POST['stock'] ?? 0);
        $cat_id = (int)($_POST['category_id'] ?? 1);
        $feat   = isset($_POST['featured']) ? 1 : 0;
        $image  = trim($_POST['image'] ?? 'assets/images/hoodie-indigo.jpg');
        if ($image === '') {
            $image = 'assets/images/hoodie-indigo.jpg';
        }

        $colors = variant_clean_list((string)($_POST['colors'] ?? ''), 255, 40);
        $sizes  = variant_clean_list((string)($_POST['sizes'] ?? ''), 100, 10);

        $stmt = $conn->prepare("INSERT INTO products (name, description, price, stock, image, category_id, featured, colors, sizes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('ssdisiiss', $name, $desc, $price, $stock, $image, $cat_id, $feat, $colors, $sizes);
        }
        if ($stmt && $stmt->execute()) {
            set_flash('success', 'Product "' . $name . '" added to catalog.');
        } else {
            set_flash('error', 'Failed to add product.');
        }
        if ($stmt) {
            $stmt->close();
        }
        header('Location: admin.php');
        exit;
    }

    if ($action === 'edit_product') {
        $pid    = (int)($_POST['product_id'] ?? 0);
        $name   = trim($_POST['name'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $price  = (float)($_POST['price'] ?? 0);
        $stock  = (int)($_POST['stock'] ?? 0);
        $cat_id = (int)($_POST['category_id'] ?? 1);
        $feat   = isset($_POST['featured']) ? 1 : 0;
        $image  = trim($_POST['image'] ?? 'assets/images/hoodie-indigo.jpg');
        if ($image === '') {
            $image = 'assets/images/hoodie-indigo.jpg';
        }

        $colors = variant_clean_list((string)($_POST['colors'] ?? ''), 255, 40);
        $sizes  = variant_clean_list((string)($_POST['sizes'] ?? ''), 100, 10);

        $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, image=?, category_id=?, featured=?, colors=?, sizes=? WHERE product_id=?");
        if ($stmt) {
            $stmt->bind_param('ssdisiissi', $name, $desc, $price, $stock, $image, $cat_id, $feat, $colors, $sizes, $pid);
        }
        if ($stmt && $stmt->execute()) {
            set_flash('success', 'Product #' . $pid . ' updated.');
        } else {
            set_flash('error', 'Failed to update product #' . $pid . '.');
        }
        if ($stmt) {
            $stmt->close();
        }
        header('Location: admin.php');
        exit;
    }

    if ($action === 'delete_product') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->bind_param('i', $pid);
        if ($stmt->execute()) {
            set_flash('success', 'Product #' . $pid . ' deleted.');
        } else {
            set_flash('error', 'Cannot delete product #' . $pid . ' because it is referenced in existing orders.');
        }
        $stmt->close();
        header('Location: admin.php');
        exit;
    }

    if ($action === 'update_order') {
        $oid    = (int)($_POST['order_id'] ?? 0);
        $status = trim($_POST['status'] ?? 'Pending');
        $allowed_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
        if (!in_array($status, $allowed_statuses, true)) {
            $status = 'Pending';
        }
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param('si', $status, $oid);
        if ($stmt->execute()) {
            set_flash('success', 'Order #' . $oid . ' status updated to ' . $status . '.');
        } else {
            set_flash('error', 'Failed to update order #' . $oid . '.');
        }
        $stmt->close();
        header('Location: admin.php');
        exit;
    }
}

$categories = $conn->query("SELECT * FROM categories ORDER BY category_id ASC")->fetch_all(MYSQLI_ASSOC);
$products   = $conn->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.product_id ASC")->fetch_all(MYSQLI_ASSOC);
$orders_res = $conn->query("SELECT o.*, u.name AS customer_name, u.email AS customer_email,
                                   GROUP_CONCAT(CONCAT(p.name, IF(oi.selected_color <> '' OR oi.selected_size <> '', CONCAT(' (', CONCAT_WS(' / ', NULLIF(oi.selected_color, ''), NULLIF(oi.selected_size, '')), ')'), ''), ' x', oi.quantity) SEPARATOR ', ') AS items_summary
                            FROM orders o
                            JOIN users u ON o.user_id = u.user_id
                            LEFT JOIN order_items oi ON o.order_id = oi.order_id
                            LEFT JOIN products p ON oi.product_id = p.product_id
                            GROUP BY o.order_id
                            ORDER BY o.order_date DESC");
$orders     = $orders_res ? $orders_res->fetch_all(MYSQLI_ASSOC) : [];
$messages   = $conn->query("SELECT * FROM messages ORDER BY sent_at DESC")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow">Inventory, Orders &amp; Inquiries</p>
        <h1 class="section-title">Admin Console</h1>
      </div>
    </div>

    <div class="panel-card" style="margin-bottom:2.5rem;">
      <h2 style="font-size:1.4rem;margin-bottom:1rem;">Add New Hoodie Product</h2>
      <form action="admin.php" method="POST" class="grid-3" style="gap:1rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_product">
        <div>
          <label class="form-label" for="add-name">Product Name *</label>
          <input type="text" id="add-name" name="name" class="form-input" required>
        </div>
        <div>
          <label class="form-label" for="add-cat">Category *</label>
          <select id="add-cat" name="category_id" class="form-select">
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['category_id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label" for="add-price">Price (PKR) *</label>
          <input type="number" id="add-price" step="1" min="0" name="price" class="form-input" required>
        </div>
        <div>
          <label class="form-label" for="add-stock">Stock *</label>
          <input type="number" id="add-stock" min="0" name="stock" class="form-input" value="15" required>
        </div>
        <div>
          <label class="form-label" for="add-image">Image Path *</label>
          <input type="text" id="add-image" name="image" class="form-input" value="assets/images/hoodie-indigo.jpg" required>
        </div>
        <div style="display:flex;align-items:center;gap:0.5rem;padding-top:1.5rem;">
          <input type="checkbox" id="add-feat" name="featured" value="1">
          <label for="add-feat">Featured on Home Page</label>
        </div>
        <div>
          <label class="form-label" for="add-colors">Colors (comma-separated)</label>
          <input type="text" id="add-colors" name="colors" class="form-input" maxlength="255" placeholder="Indigo, Chalk, Ecru">
          <small class="muted-text" style="display:block;margin-top:0.3rem;font-size:0.74rem;">The first color uses the main image. Other colors use <code>&lt;image-name&gt;-&lt;color&gt;.jpg</code> if that photo exists.</small>
        </div>
        <div>
          <label class="form-label" for="add-sizes">Sizes (comma-separated)</label>
          <input type="text" id="add-sizes" name="sizes" class="form-input" maxlength="100" value="S,M,L,XL">
        </div>
        <div style="grid-column:1 / -1;">
          <label class="form-label" for="add-desc">Description *</label>
          <textarea id="add-desc" name="description" rows="2" class="form-textarea" required></textarea>
        </div>
        <div><button type="submit" class="btn btn-primary">Add Product</button></div>
      </form>
    </div>

    <h2 style="font-size:1.45rem;margin-bottom:1rem;">Manage Catalog Products (<?= count($products) ?>)</h2>

    <?php foreach ($products as $p): $pid = (int)$p['product_id']; ?>
      <form id="edit-product-<?= $pid ?>" action="admin.php" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit_product">
        <input type="hidden" name="product_id" value="<?= $pid ?>">
      </form>
      <form id="delete-product-<?= $pid ?>" action="admin.php" method="POST" onsubmit="return confirm('Delete product #<?= $pid ?>?');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_product">
        <input type="hidden" name="product_id" value="<?= $pid ?>">
      </form>
    <?php endforeach; ?>

    <div class="table-wrap" style="margin-bottom:2.5rem;">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Product, Description, Image Path, Colors &amp; Sizes</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Featured</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): $pid = (int)$p['product_id']; ?>
            <tr>
              <td class="mono">#<?= $pid ?></td>
              <td>
                <div style="display:flex;gap:0.65rem;align-items:flex-start;">
                  <img src="<?= e(resolve_image($p['image'])) ?>"
                       alt="<?= e($p['name']) ?>"
                       style="width:54px;height:42px;object-fit:cover;border-radius:4px;border:1px solid var(--border-subtle);flex-shrink:0;">
                  <div style="flex:1;display:flex;flex-direction:column;gap:0.4rem;">
                    <input type="text"
                           name="name"
                           value="<?= e($p['name']) ?>"
                           form="edit-product-<?= $pid ?>"
                           class="form-input"
                           aria-label="Product #<?= $pid ?> name"
                           required>
                    <input type="text"
                           name="description"
                           value="<?= e($p['description']) ?>"
                           form="edit-product-<?= $pid ?>"
                           class="form-input"
                           aria-label="Product #<?= $pid ?> description"
                           required>
                    <input type="text"
                           name="image"
                           value="<?= e($p['image']) ?>"
                           form="edit-product-<?= $pid ?>"
                           class="form-input mono"
                           style="font-size:0.8rem;"
                           aria-label="Product #<?= $pid ?> image path"
                           required>
                    <input type="text"
                           name="colors"
                           value="<?= e($p['colors'] ?? '') ?>"
                           form="edit-product-<?= $pid ?>"
                           class="form-input"
                           style="font-size:0.8rem;"
                           maxlength="255"
                           placeholder="Colors (comma-separated)"
                           aria-label="Product #<?= $pid ?> colors">
                    <input type="text"
                           name="sizes"
                           value="<?= e($p['sizes'] ?? '') ?>"
                           form="edit-product-<?= $pid ?>"
                           class="form-input"
                           style="font-size:0.8rem;"
                           maxlength="100"
                           placeholder="Sizes (comma-separated)"
                           aria-label="Product #<?= $pid ?> sizes">
                  </div>
                </div>
              </td>
              <td>
                <select name="category_id"
                        form="edit-product-<?= $pid ?>"
                        class="form-select"
                        aria-label="Product #<?= $pid ?> category">
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['category_id'] ?>" <?= (int)$c['category_id'] === (int)$p['category_id'] ? 'selected' : '' ?>>
                      <?= e($c['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td>
                <input type="number"
                       step="1"
                       min="0"
                       name="price"
                       value="<?= e($p['price']) ?>"
                       form="edit-product-<?= $pid ?>"
                       class="form-input"
                       style="width:100px;"
                       aria-label="Product #<?= $pid ?> price"
                       required>
              </td>
              <td>
                <input type="number"
                       min="0"
                       name="stock"
                       value="<?= (int)$p['stock'] ?>"
                       form="edit-product-<?= $pid ?>"
                       class="form-input"
                       style="width:75px;"
                       aria-label="Product #<?= $pid ?> stock"
                       required>
              </td>
              <td>
                <input type="checkbox"
                       name="featured"
                       value="1"
                       form="edit-product-<?= $pid ?>"
                       aria-label="Product #<?= $pid ?> featured"
                       <?= (int)$p['featured'] === 1 ? 'checked' : '' ?>>
              </td>
              <td>
                <div style="display:flex;gap:0.4rem;">
                  <button type="submit" form="edit-product-<?= $pid ?>" class="btn btn-primary btn-sm">Save</button>
                  <button type="submit" form="delete-product-<?= $pid ?>" class="btn btn-danger btn-sm">Delete</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2 style="font-size:1.45rem;margin-bottom:1rem;">Customer Orders (<?= count($orders) ?>)</h2>
    <div class="table-wrap" style="margin-bottom:2.5rem;">
      <table class="data-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Items &amp; Address</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): $oid = (int)$o['order_id']; ?>
            <tr>
              <td class="mono">#<?= $oid ?><br><small><?= e($o['order_date']) ?></small></td>
              <td><?= e($o['customer_name']) ?><br><small><?= e($o['customer_email']) ?></small></td>
              <td><strong><?= e($o['items_summary'] ?? '') ?></strong><br><small><?= e($o['address']) ?></small></td>
              <td class="mono"><?= e(format_pkr((float)$o['total_amount'])) ?></td>
              <td>
                <form action="admin.php" method="POST" style="display:flex;gap:0.4rem;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_order">
                  <input type="hidden" name="order_id" value="<?= $oid ?>">
                  <select name="status" class="form-select" aria-label="Order #<?= $oid ?> status">
                    <?php foreach (['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-outline btn-sm">Update</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2 style="font-size:1.45rem;margin-bottom:1rem;">Contact Inquiries (<?= count($messages) ?>)</h2>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>Sender</th><th>Subject</th><th>Message</th><th>Received</th></tr></thead>
        <tbody>
          <?php foreach ($messages as $msg): ?>
            <tr>
              <td class="mono">#<?= (int)$msg['message_id'] ?></td>
              <td><?= e($msg['name']) ?><br><small><?= e($msg['email']) ?> &middot; <?= e($msg['phone']) ?></small></td>
              <td><strong><?= e($msg['subject']) ?></strong></td>
              <td><?= e($msg['message']) ?></td>
              <td class="mono"><?= e($msg['sent_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
