<?php
if (!isset($conn)) {
    require_once __DIR__ . '/db_connect.php';
}
$page_title  = $page_title ?? 'Karigar Loom — Artisanal Hoodies';
$active_page = $active_page ?? 'home';
$flash       = get_flash();

$nav_items = [
    ['id' => 'home',    'href' => 'index.php',   'label' => 'Home'],
    ['id' => 'about',   'href' => 'about.php',   'label' => 'About Us'],
    ['id' => 'shop',    'href' => 'shop.php',    'label' => 'Shop'],
    ['id' => 'journal', 'href' => 'journal.php', 'label' => 'Lookbook'],
    ['id' => 'contact', 'href' => 'contact.php', 'label' => 'Contact'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?></title>
  <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
  <link rel="stylesheet" href="assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand-wordmark">Karigar Loom</a>

      <nav class="primary-nav" aria-label="Primary Navigation">
        <?php foreach ($nav_items as $item): ?>
          <a href="<?= e($item['href']) ?>"
             class="nav-link <?= $active_page === $item['id'] ? 'is-active' : '' ?>">
            <?= e($item['label']) ?>
          </a>
        <?php endforeach; ?>
        <?php if (is_admin()): ?>
          <a href="admin.php" class="nav-link nav-admin <?= $active_page === 'admin' ? 'is-active' : '' ?>">
            Admin Console
          </a>
        <?php endif; ?>
      </nav>

      <div class="header-actions">
        <?php if (is_logged_in()): ?>
          <span class="user-pill" title="<?= e($_SESSION['email'] ?? '') ?>">
            <?= e(explode(' ', trim($_SESSION['name'] ?? 'Member'))[0]) ?>
          </span>
          <a href="logout.php" class="nav-auth-link">Logout</a>
        <?php else: ?>
          <a href="login.php" class="nav-auth-link <?= $active_page === 'login' ? 'is-active' : '' ?>">Sign In</a>
        <?php endif; ?>

        <button type="button" class="btn-bag" id="open-cart-btn" aria-label="Open shopping bag">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <path d="M16 10a4 4 0 0 1-8 0"></path>
          </svg>
          <span>Bag (<span id="nav-cart-count">0</span>)</span>
        </button>

        <button type="button" class="mobile-toggle" id="mobile-menu-toggle" aria-label="Toggle Menu" aria-expanded="false">
          &#9776;
        </button>
      </div>
    </div>

    <div class="mobile-drawer" id="mobile-drawer" hidden>
      <div class="container mobile-drawer-inner">
        <?php foreach ($nav_items as $item): ?>
          <a href="<?= e($item['href']) ?>"
             class="mobile-nav-link <?= $active_page === $item['id'] ? 'is-active' : '' ?>">
            <?= e($item['label']) ?>
          </a>
        <?php endforeach; ?>
        <?php if (is_admin()): ?>
          <a href="admin.php" class="mobile-nav-link <?= $active_page === 'admin' ? 'is-active' : '' ?>">
            Admin Console
          </a>
        <?php endif; ?>
        <div class="mobile-drawer-footer">
          <?php if (is_logged_in()): ?>
            <span>Signed in as <strong><?= e($_SESSION['name'] ?? '') ?></strong></span>
            <a href="logout.php" class="text-link">Logout</a>
          <?php else: ?>
            <a href="login.php" class="text-link">Sign In</a>
            <span>&middot;</span>
            <a href="register.php" class="text-link">Create Account</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="container" style="padding-top: 1.25rem;">
      <div class="flash-banner <?= $flash['type'] === 'error' ? 'flash-error' : 'flash-success' ?>" role="status">
        <?= e($flash['message']) ?>
      </div>
    </div>
  <?php endif; ?>

  <main class="site-main">
