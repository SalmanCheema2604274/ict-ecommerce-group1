<?php
require_once __DIR__ . '/includes/db_connect.php';

$page_title  = 'Editorial Lookbook Blog — Karigar Loom';
$active_page = 'journal';

$posts = [];
if ($res = $conn->query("SELECT * FROM posts ORDER BY post_date DESC, post_id ASC")) {
    while ($row = $res->fetch_assoc()) {
        $posts[] = $row;
    }
    $res->free();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow">Fabric Notes, Dye Baths &amp; Seasonal Drops</p>
        <h1 class="section-title">Editorial Lookbook Blog</h1>
      </div>
      <p class="muted-text"><?= count($posts) ?> Studio Dispatches</p>
    </div>

    <div class="grid-3">
      <?php foreach ($posts as $post):
        $formatted_date = date('M j, Y', strtotime($post['post_date']));
        $img_src = resolve_image($post['image']);
      ?>
        <article class="post-card">
          <div>
            <div class="post-media">
              <img src="<?= e($img_src) ?>" alt="<?= e($post['title']) ?>">
            </div>
            <div class="post-body">
              <p class="post-date tabular-nums"><?= e($formatted_date) ?></p>
              <h2 class="post-title"><?= e($post['title']) ?></h2>
              <p class="post-excerpt"><?= e($post['description']) ?></p>
            </div>
          </div>

          <div style="padding: 0 1.25rem 1.25rem;">
            <button type="button"
                    class="btn btn-outline btn-sm"
                    data-open-post
                    data-post-title="<?= e($post['title']) ?>"
                    data-post-date="<?= e($formatted_date) ?>"
                    data-post-image="<?= e($img_src) ?>"
                    data-post-desc="<?= e($post['description']) ?>">
              Open Story &amp; Lightbox &rarr;
            </button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<div class="modal-backdrop" id="post-lightbox-modal" role="dialog" aria-modal="true" aria-labelledby="lightbox-title" hidden>
  <div class="modal-card">
    <div class="modal-header">
      <span class="eyebrow" id="lightbox-date">Studio Dispatch</span>
      <button type="button" class="icon-btn" id="lightbox-close" aria-label="Close reader">&times;</button>
    </div>
    <div class="modal-body">
      <img id="lightbox-image" src="" alt="">
      <h2 id="lightbox-title" style="font-size:1.65rem;margin-bottom:0.85rem;"></h2>
      <p id="lightbox-desc" style="color:var(--ink-muted);line-height:1.75;font-size:0.98rem;"></p>

      <div style="margin-top:1.75rem;padding-top:1rem;border-top:1px solid var(--border-subtle);display:flex;justify-content:space-between;">
        <button type="button" class="btn btn-outline btn-sm" id="lightbox-prev">&larr; Previous Story</button>
        <button type="button" class="btn btn-outline btn-sm" id="lightbox-next">Next Story &rarr;</button>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
