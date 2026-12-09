<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/variants.php';

$product_id = (int)($_GET['id'] ?? 0);
$product    = null;

if ($product_id > 0) {
    $stmt = $conn->prepare("SELECT p.*, c.name AS category_name
                            FROM products p
                            LEFT JOIN categories c ON p.category_id = c.category_id
                            WHERE p.product_id = ?
                            LIMIT 1");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $product = $res ? $res->fetch_assoc() : null;
    if ($res) {
        $res->free();
    }
    $stmt->close();
}

if (!$product) {
    set_flash('error', 'That hoodie could not be found.');
    header('Location: shop.php');
    exit;
}

function product_swatch_hex(string $colorName): string {
    $c = strtolower(trim($colorName));
    if (str_contains($c, 'indigo') || str_contains($c, 'navy')) return '#1E3A5F';
    if (str_contains($c, 'sand')) return '#CDB78F';
    if (str_contains($c, 'chalk') || str_contains($c, 'ecru') || str_contains($c, 'oat')) return '#EFECE4';
    if (str_contains($c, 'slate') || str_contains($c, 'basalt') || str_contains($c, 'grey') || str_contains($c, 'stone')) return '#6B7278';
    if (str_contains($c, 'black') || str_contains($c, 'charcoal') || str_contains($c, 'obsidian')) return '#222220';
    if (str_contains($c, 'sage') || str_contains($c, 'moss') || str_contains($c, 'olive') || str_contains($c, 'pine')) return '#5B6E58';
    if (str_contains($c, 'terracotta') || str_contains($c, 'rust') || str_contains($c, 'ochre')) return '#9A3B2E';
    if (str_contains($c, 'espresso')) return '#4A3628';
    return '#1E3A5F';
}

$colors_list   = product_color_options($product);
$sizes_list    = product_size_options($product);
$default_color = $colors_list[0];
$default_size  = in_array('M', $sizes_list, true) ? 'M' : $sizes_list[0];
$stock         = (int)$product['stock'];
$image         = resolve_image((string)$product['image']);

/**
 * Photo for one color. Colored photos sit next to the main image and are named
 * <main-image-name>-<color>.jpg, e.g. hoodie-indigo.jpg -> hoodie-indigo-midnight.jpg.
 * A color that has no photo of its own falls back to the main image.
 */
function product_color_image(string $mainImage, string $color): string {
    $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($color)), '-');
    $dot  = strrpos($mainImage, '.');
    if ($slug === '' || $dot === false) {
        return $mainImage;
    }
    $stem = substr($mainImage, 0, $dot);
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $candidate = $stem . '-' . $slug . '.' . $ext;
        if (is_file(__DIR__ . '/' . $candidate)) {
            return $candidate;
        }
    }
    return $mainImage;
}

// The first color is what the main image shows; every other color looks for its own photo.
$color_images = [];
foreach ($colors_list as $cIdx => $colName) {
    $color_images[$colName] = ($cIdx === 0) ? $image : product_color_image($image, $colName);
}

$related_products = [];
$relStmt = $conn->prepare("SELECT p.*, c.name AS category_name
                           FROM products p
                           LEFT JOIN categories c ON p.category_id = c.category_id
                           WHERE p.product_id <> ?
                           ORDER BY (p.category_id = ?) DESC, p.featured DESC, p.product_id ASC
                           LIMIT 4");
$relStmt->bind_param('ii', $product_id, $product['category_id']);
$relStmt->execute();
$relRes = $relStmt->get_result();
while ($row = $relRes->fetch_assoc()) {
    $related_products[] = $row;
}
$relStmt->close();

$page_title  = $product['name'] . ' — Karigar Loom';
$active_page = 'shop';

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <nav class="breadcrumb-bar" aria-label="Breadcrumb">
      <a href="shop.php" class="text-link">&larr; Back to Shop</a>
      <span class="muted-text">&middot;</span>
      <span class="muted-text"><?= e($product['category_name'] ?? 'Hoodie') ?></span>
    </nav>

    <div class="product-detail"
         id="product-detail"
         data-product-detail
         data-stock="<?= $stock ?>"
         data-color-images="<?= e(json_encode($color_images, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
      <div class="product-media product-detail-media">
        <img src="<?= e($image) ?>" alt="<?= e($product['name']) ?>" data-product-image data-base-alt="<?= e($product['name']) ?>">
        <?php if ((int)$product['featured'] === 1): ?>
          <span class="badge-featured">Featured</span>
        <?php endif; ?>
      </div>

      <div class="product-detail-info">
        <div>
          <p class="product-category"><?= e($product['category_name'] ?? 'Hoodie') ?></p>
          <h1 class="section-title"><?= e($product['name']) ?></h1>
        </div>

        <div class="product-detail-price-row">
          <span class="product-detail-price tabular-nums"><?= e(format_pkr((float)$product['price'])) ?></span>
          <span class="product-stock"><?= $stock > 0 ? $stock . ' available in studio stock' : 'Currently out of stock' ?></span>
        </div>

        <p class="muted-text" style="font-size:1rem;line-height:1.7;">
          <?= e($product['description']) ?>
        </p>

        <div class="variant-block product-detail-variants">
          <div class="variant-group">
            <div class="variant-header">
              <span class="variant-label">Color:</span>
              <strong class="variant-selected-text" data-selected-color-label><?= e($default_color) ?></strong>
            </div>
            <div class="variant-pills" role="group" aria-label="Select color for <?= e($product['name']) ?>">
              <?php foreach ($colors_list as $cIdx => $col): ?>
                <button type="button"
                        class="color-pill <?= $cIdx === 0 ? 'is-selected' : '' ?>"
                        data-select-color="<?= e($col) ?>"
                        aria-pressed="<?= $cIdx === 0 ? 'true' : 'false' ?>"
                        title="<?= e($col) ?>">
                  <span class="color-dot" style="background: <?= e(product_swatch_hex($col)) ?>;"></span>
                  <span><?= e($col) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="variant-group">
            <div class="variant-header">
              <span class="variant-label">Size:</span>
              <strong class="variant-selected-text" data-selected-size-label><?= e($default_size) ?></strong>
            </div>
            <div class="variant-pills" role="group" aria-label="Select size for <?= e($product['name']) ?>">
              <?php foreach ($sizes_list as $sz):
                $isDefSz = ($sz === $default_size);
              ?>
                <button type="button"
                        class="size-pill <?= $isDefSz ? 'is-selected' : '' ?>"
                        data-select-size="<?= e($sz) ?>"
                        aria-pressed="<?= $isDefSz ? 'true' : 'false' ?>">
                  <?= e($sz) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="variant-group">
            <div class="variant-header">
              <span class="variant-label">Quantity:</span>
            </div>
            <div class="qty-controls" style="margin-top:0.1rem;">
              <button type="button" class="qty-btn" id="pd-qty-dec" aria-label="Decrease quantity" <?= $stock <= 0 ? 'disabled' : '' ?>>&minus;</button>
              <span class="mono tabular-nums" id="pd-qty" style="min-width:1.8rem;text-align:center;font-weight:600;">1</span>
              <button type="button" class="qty-btn" id="pd-qty-inc" aria-label="Increase quantity" <?= $stock <= 0 ? 'disabled' : '' ?>>+</button>
            </div>
          </div>
        </div>

        <div>
          <button type="button"
                  class="btn btn-primary btn-block"
                  data-add-to-cart
                  data-id="<?= (int)$product['product_id'] ?>"
                  data-name="<?= e($product['name']) ?>"
                  data-price="<?= e($product['price']) ?>"
                  data-image="<?= e($image) ?>"
                  data-stock="<?= $stock ?>"
                  data-selected-color="<?= e($default_color) ?>"
                  data-selected-size="<?= e($default_size) ?>"
                  data-qty="1"
                  <?= $stock <= 0 ? 'disabled' : '' ?>>
            <?= $stock > 0 ? 'Add to Bag' : 'Out of Stock' ?>
          </button>
          <p class="muted-text" style="margin-top:0.75rem;font-size:0.82rem;">
            100% combed organic cotton &middot; Free courier delivery above Rs. 10,000 &middot; Cash on Delivery &amp; Card checkout
          </p>
        </div>
      </div>
    </div>

    <?php if (count($related_products) > 0): ?>
      <div style="margin-top:4rem;">
        <div class="section-header" style="margin-bottom:1.5rem;">
          <div>
            <p class="eyebrow">Explore More Pieces</p>
            <h2 class="section-title">You May Also Like</h2>
          </div>
          <a href="shop.php" class="btn btn-outline">View Complete Catalog &rarr;</a>
        </div>

        <div class="grid-4">
          <?php foreach ($related_products as $rp): ?>
            <article class="product-card">
              <div>
                <a class="product-media" href="product.php?id=<?= (int)$rp['product_id'] ?>" aria-label="View <?= e($rp['name']) ?>">
                  <img src="<?= e(resolve_image($rp['image'])) ?>" alt="<?= e($rp['name']) ?>">
                  <?php if ((int)$rp['featured'] === 1): ?>
                    <span class="badge-featured">Featured</span>
                  <?php endif; ?>
                </a>
                <div class="product-body">
                  <p class="product-category"><?= e($rp['category_name'] ?? 'Hoodie') ?></p>
                  <h3 class="product-title"><a href="product.php?id=<?= (int)$rp['product_id'] ?>"><?= e($rp['name']) ?></a></h3>
                  <p class="product-desc"><?= e($rp['description']) ?></p>
                </div>
              </div>
              <div style="padding: 0 1.15rem 1.15rem;">
                <div class="product-footer">
                  <div>
                    <span class="product-price tabular-nums"><?= e(format_pkr((float)$rp['price'])) ?></span>
                    <span class="product-stock"><?= (int)$rp['stock'] ?> available</span>
                  </div>
                  <a href="product.php?id=<?= (int)$rp['product_id'] ?>"
                     class="btn <?= (int)$rp['stock'] > 0 ? 'btn-primary' : 'btn-outline' ?> btn-sm">
                    <?= (int)$rp['stock'] > 0 ? 'Select Options' : 'Out of Stock' ?>
                  </a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
