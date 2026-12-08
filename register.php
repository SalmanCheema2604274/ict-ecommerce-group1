<?php
require_once __DIR__ . '/includes/db_connect.php';

$page_title  = 'Create Account — Karigar Loom';
$active_page = 'login';

$redirect = (string)($_GET['redirect'] ?? ($_POST['redirect'] ?? 'shop.php'));
if (!preg_match('~^[A-Za-z0-9_-]+\.php(#[\w-]+)?$~', $redirect)) {
    $redirect = 'shop.php';
}
$self_url = ($redirect !== 'shop.php')
    ? 'register.php?redirect=' . rawurlencode($redirect)
    : 'register.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid or expired security token. Please try again.');
        header('Location: ' . $self_url);
        exit;
    }

    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';

    if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 6 || mb_strlen($address) < 5) {
        set_flash('error', 'Please fill all fields (password must be at least 6 characters).');
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, 'customer')");
        $stmt->bind_param('sssss', $name, $email, $hash, $phone, $address);
        if ($stmt->execute()) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$conn->insert_id;
            $_SESSION['name']    = $name;
            $_SESSION['email']   = $email;
            $_SESSION['address'] = $address;
            $_SESSION['role']    = 'customer';
            $stmt->close();
            set_flash('success', 'Account created! Welcome to Karigar Loom, ' . $name . '.');
            header('Location: ' . $redirect);
            exit;
        }
        $stmt->close();
        set_flash('error', 'That email address is already registered.');
    }
}

$login_href = ($redirect !== 'shop.php')
    ? 'login.php?redirect=' . rawurlencode($redirect)
    : 'login.php';

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="auth-card">
      <p class="eyebrow">Customer Registration</p>
      <h1 style="font-size:1.85rem;margin-top:0.35rem;margin-bottom:0.65rem;">Create Account</h1>
      <?php if ($redirect === 'shop.php#checkout-section'): ?>
        <p class="muted-text" style="margin-bottom:1.15rem;font-size:0.86rem;">
          Sign up or sign in to complete your order &mdash; your shopping bag is saved.
        </p>
      <?php else: ?>
        <div style="margin-bottom:0.6rem;"></div>
      <?php endif; ?>
      <form action="<?= e($self_url) ?>" method="POST" id="register-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
        <div class="form-group">
          <label class="form-label" for="r-name">Full Name *</label>
          <input type="text" id="r-name" name="name" class="form-input" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="r-email">Email Address *</label>
          <input type="email" id="r-email" name="email" class="form-input" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="r-phone">Phone Number *</label>
          <input type="tel" id="r-phone" name="phone" class="form-input" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="r-address">Shipping Address *</label>
          <textarea id="r-address" name="address" rows="2" class="form-textarea" required></textarea>
        </div>
        <div class="form-group">
          <label class="form-label" for="r-password">Password (min 6 chars) *</label>
          <input type="password" id="r-password" name="password" class="form-input" required>
        </div>
        <span class="field-error" id="err-register"></span>
        <button type="submit" class="btn btn-primary btn-block">Register &amp; Continue</button>
      </form>
      <p class="muted-text" style="margin-top:1rem;font-size:0.85rem;">
        Already have an account? <a href="<?= e($login_href) ?>" class="text-link">Sign in</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
