<?php
require_once __DIR__ . '/includes/db_connect.php';

$page_title  = 'Contact Us — Karigar Loom';
$active_page = 'contact';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid or expired security token. Please try again.');
        header('Location: contact.php');
        exit;
    }
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($phone) < 7 || mb_strlen($subject) < 3 || mb_strlen($message) < 10) {
        set_flash('error', 'Please complete all contact fields accurately before submitting.');
    } else {
        $stmt = $conn->prepare("INSERT INTO messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $name, $email, $phone, $subject, $message);
        if ($stmt->execute()) {
            $new_id = $conn->insert_id;
            $stmt->close();
            set_flash('success', 'Message #' . $new_id . ' received! Our Air University E-9 team will reply within one business day.');
            header('Location: contact.php');
            exit;
        }
        $stmt->close();
        set_flash('error', 'Could not save your message. Please try again.');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="eyebrow">Get in Touch</p>
        <h1 class="section-title">Contact Us &amp; Campus Studio</h1>
      </div>
    </div>

    <div class="contact-grid">
      <form action="contact.php" method="POST" id="contact-form" class="panel-card" novalidate>
        <?= csrf_field() ?>
        <h2 style="font-size:1.5rem;margin-bottom:1.25rem;">Send a Message</h2>
        <div class="grid-2" style="gap:1rem;">
          <div class="form-group">
            <label class="form-label" for="c-name">Full Name *</label>
            <input type="text" id="c-name" name="name" class="form-input" required>
            <span class="field-error" id="err-name"></span>
          </div>
          <div class="form-group">
            <label class="form-label" for="c-email">Email Address *</label>
            <input type="email" id="c-email" name="email" class="form-input" required>
            <span class="field-error" id="err-email"></span>
          </div>
        </div>

        <div class="grid-2" style="gap:1rem;">
          <div class="form-group">
            <label class="form-label" for="c-phone">Phone Number *</label>
            <input type="tel" id="c-phone" name="phone" class="form-input" placeholder="+92 300 5550101" required>
            <span class="field-error" id="err-phone"></span>
          </div>
          <div class="form-group">
            <label class="form-label" for="c-subject">Subject *</label>
            <input type="text" id="c-subject" name="subject" class="form-input" required>
            <span class="field-error" id="err-subject"></span>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="c-message">Message *</label>
          <textarea id="c-message" name="message" rows="5" class="form-textarea" required></textarea>
          <span class="field-error" id="err-message"></span>
        </div>

        <button type="submit" class="btn btn-primary">Send Message</button>
      </form>

      <div>
        <div class="panel-card">
          <h2 style="font-size:1.45rem;margin-bottom:1rem;">Air University E-9 Studio</h2>
          <p style="margin-bottom:0.65rem;"><strong>Address:</strong> Air University, Sector E-9 (PAF Complex), Islamabad 44000</p>
          <p style="margin-bottom:0.65rem;"><strong>Opening Hours:</strong> Mon–Fri 9:00 AM – 6:00 PM &middot; Sat 11:00 AM – 4:00 PM</p>
          <p style="margin-bottom:0.65rem;"><strong>Phone:</strong> <span class="mono">+92 51 926 2557</span></p>
          <p><strong>Email:</strong> hello@karigarloom.pk</p>
        </div>

        <div class="map-frame">
          <iframe title="Air University E-9 Campus Islamabad Map"
                  src="https://maps.google.com/maps?q=Air%20University%20Sector%20E-9%20Islamabad&t=&z=15&ie=UTF8&iwloc=&output=embed"
                  loading="lazy"></iframe>
          <div class="map-caption">
            <span>Air University, Sector E-9, Islamabad</span>
            <span class="mono">33.7138° N, 73.0247° E</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
