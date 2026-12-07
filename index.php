<?php
require_once __DIR__ . '/includes/db_connect.php';

$page_title  = 'Karigar Loom — Artisanal Hoodies | Home';
$active_page = 'home';

$featured_products = [];
$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.featured = 1
        ORDER BY p.product_id ASC
        LIMIT 4";
if ($res = $conn->query($sql)) {
    while ($row = $res->fetch_assoc()) {
        $featured_products[] = $row;
    }
    $res->free();
}

$slides = [
    [
        'img'    => 'assets/images/hero-hoodie.jpg',
        'alt'    => 'Artisanal heavyweight cotton hoodies in warm chalk, deep indigo, and washed slate on an oak studio rack',
        'kicker' => 'Winter Fleece Edition · 500gsm',
        'title'  => 'Heavyweight hoodies milled by hand, built to outlast trends.',
        'sub'    => 'Small-batch organic loopback French terry, vat-dyed indigo tones, and chain-stitch embroidery rooted in Islamabad.',
    ],
    [
        'img'    => 'assets/images/atelier-craft.jpg',
        'alt'    => 'Garment artisans inspecting heavyweight indigo French terry fabric and chain-stitching inside a sunlit workshop',
        'kicker' => 'Studio Cut & Sew',
        'title'  => 'Every seam stitched for structure, warmth, and longevity.',
        'sub'    => 'Four-needle flatlock construction, enzyme-washed cotton rib cuffs, and zero synthetic filler.',
    ],
    [
        'img'    => 'assets/images/hoodie-indigo.jpg',
        'alt'    => 'Deep indigo garment-dyed 500gsm pullover hoodie with contrast flatlock seam stitching',
        'kicker' => 'Vat Indigo Archive',
        'title'  => 'Deep natural dye baths paired with contrast ecru stitching.',
        'sub'    => 'Designed for crisp mornings across Margalla foothills and late studio sessions at Air University E-9.',
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-slider" id="hero-slider" aria-label="Featured Hoodie Slider">
  <?php foreach ($slides as $idx => $s): ?>
    <div class="hero-slide <?= $idx === 0 ? 'is-active' : '' ?>">
      <img src="<?= e($s['img']) ?>" alt="<?= e($s['alt']) ?>">
      <div class="hero-overlay"></div>
      <div class="container hero-content">
        <p class="hero-kicker"><?= e($s['kicker']) ?></p>
        <h1 class="hero-title"><?= e($s['title']) ?></h1>
        <p class="hero-subtitle"><?= e($s['sub']) ?></p>
        <div class="hero-cta-row">
          <a href="shop.php" class="btn btn-primary">Explore the Shop &rarr;</a>
          <a href="journal.php" class="btn btn-outline hero-btn-secondary">Read Lookbook Blog</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="slider-dots" role="tablist" aria-label="Slide indicators">
    <?php foreach ($slides as $idx => $s): ?>
      <button type="button"
              class="slider-dot <?= $idx === 0 ? 'is-active' : '' ?>"
              aria-label="Go to slide <?= $idx + 1 ?>"></button>
    <?php endforeach; ?>
  </div>

  <div class="slider-controls">
    <button type="button" class="slider-btn" id="slider-prev" aria-label="Previous slide">&#8592;</button>
    <button type="button" class="slider-btn" id="slider-next" aria-label="Next slide">&#8594;</button>
  </div>
</section>

<section class="section section-bordered">
  <div class="container">
    <div class="grid-2" style="align-items:center;">
      <div>
        <p class="eyebrow">Karigar Loom · Islamabad Studio</p>
        <h2 class="section-title">Crafted from 100% combed long-staple cotton &amp; heritage stitchwork.</h2>
      </div>
      <div>
        <p class="muted-text" style="font-size:1rem;line-height:1.7;">
          Born at Air University, Sector E-9, Islamabad, Karigar Loom partners directly with local knitting mills, natural vat dye houses, and chain-stitch artisans to build 480–520gsm French terry hoodies made for years of daily wear.
        </p>
        <div style="margin-top:1.25rem;display:flex;gap:0.75rem;flex-wrap:wrap;">
          <a href="shop.php" class="btn btn-primary">Shop All 12 Hoodies</a>
          <a href="about.php" class="btn btn-outline">Meet Our 7-Member Team</a>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow">Curated Winter Drops</p>
        <h2 class="section-title">Featured Artisanal Hoodies</h2>
      </div>
      <a href="shop.php" class="btn btn-outline">View Complete Catalog &rarr;</a>
    </div>

    <div class="grid-4">
      <?php foreach ($featured_products as $p): ?>
        <article class="product-card">
          <div>
            <div class="product-media">
              <img src="<?= e(resolve_image($p['image'])) ?>" alt="<?= e($p['name']) ?>">
              <span class="badge-featured">Featured</span>
            </div>
            <div class="product-body">
              <p class="product-category"><?= e($p['category_name'] ?? 'Hoodie') ?></p>
              <h3 class="product-title"><?= e($p['name']) ?></h3>
              <p class="product-desc"><?= e($p['description']) ?></p>
            </div>
          </div>
          <div style="padding: 0 1.15rem 1.15rem;">
            <div class="product-footer">
              <div>
                <span class="product-price tabular-nums"><?= e(format_pkr((float)$p['price'])) ?></span>
                <span class="product-stock"><?= (int)$p['stock'] ?> in stock</span>
              </div>
              <button type="button"
                      class="btn btn-primary btn-sm"
                      data-add-to-cart
                      data-id="<?= (int)$p['product_id'] ?>"
                      data-name="<?= e($p['name']) ?>"
                      data-price="<?= e($p['price']) ?>"
                      data-image="<?= e(resolve_image($p['image'])) ?>"
                      data-stock="<?= (int)$p['stock'] ?>"
                      <?= (int)$p['stock'] <= 0 ? 'disabled' : '' ?>>
                <?= (int)$p['stock'] > 0 ? 'Add to Cart' : 'Sold Out' ?>
              </button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
