<?php
require_once __DIR__ . '/includes/db_connect.php';

$page_title  = 'Sign In — Karigar Loom';
$active_page = 'login';

$redirect = (string)($_GET['redirect'] ?? ($_POST['redirect'] ?? 'index.php'));
if (!preg_match('~^[A-Za-z0-9_-]+\.php(#[\w-]+)?$~', $redirect)) {
    $redirect = 'index.php';
}
$self_url = ($redirect !== 'index.php')
    ? 'login.php?redirect=' . rawurlencode($redirect)
    : 'login.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid or expired security token. Please try again.');
        header('Location: ' . $self_url);
        exit;
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT user_id, name, email, password, address, role FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['address'] = $user['address'];
        $_SESSION['role']    = $user['role'];
        set_flash('success', 'Welcome back, ' . $user['name'] . '!');
        $destination = ($user['role'] === 'admin') ? 'admin.php' : $redirect;
        header('Location: ' . $destination);
        exit;
    }
    set_flash('error', 'Invalid email or password.');
}

$register_href = ($redirect !== 'index.php')
    ? 'register.php?redirect=' . rawurlencode($redirect)
    : 'register.php';

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="auth-card">
      <p class="eyebrow">Member &amp; Admin Access</p>
      <h1 style="font-size:1.85rem;margin-top:0.35rem;margin-bottom:0.65rem;">Sign In</h1>
      <?php if ($redirect === 'shop.php#checkout-section'): ?>
        <p class="muted-text" style="margin-bottom:1.15rem;font-size:0.86rem;">
          Sign in to continue to checkout &mdash; your shopping bag is saved.
        </p>
      <?php else: ?>
        <div style="margin-bottom:0.6rem;"></div>
      <?php endif; ?>
      <form action="<?= e($self_url) ?>" method="POST" id="login-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
        <div class="form-group">
          <label class="form-label" for="l-email">Email Address</label>
          <input type="email" id="l-email" name="email" class="form-input" required>
          <span class="field-error" id="err-login-email"></span>
        </div>
        <div class="form-group">
          <label class="form-label" for="l-pass">Password</label>
          <input type="password" id="l-pass" name="password" class="form-input" required>
          <span class="field-error" id="err-login-pass"></span>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
      </form>
      <p class="muted-text" style="margin-top:1rem;font-size:0.85rem;">
        New to Karigar Loom? <a href="<?= e($register_href) ?>" class="text-link">Create an account</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
