<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$http_host = strtolower($_SERVER['HTTP_HOST'] ?? '');
if ($http_host === '' || str_starts_with($http_host, 'localhost') || str_starts_with($http_host, '127.0.0.1')) {
    // Local XAMPP development credentials
    $DB_HOST = 'localhost';
    $DB_USER = 'root';
    $DB_PASS = '';
    $DB_NAME = 'group1_store';
} else {
    // Live InfinityFree hosting credentials (karigarloom.free.nf)
    $DB_HOST = 'sql209.infinityfree.com';
    $DB_USER = 'if0_43613117';
    $DB_PASS = 'kK2zY422Ch';
    $DB_NAME = 'if0_43613117_group1_store';
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Setup Required</title>';
    echo '<style>body{font-family:system-ui,sans-serif;background:#FAF8F4;color:#191917;padding:3rem;max-width:680px;margin:auto;line-height:1.6}';
    echo '.box{background:#F2EFE8;border:1px solid #d5d0c5;border-radius:8px;padding:1.75rem}code{background:#e7e2d7;padding:2px 6px;border-radius:4px}</style></head><body>';
    echo '<div class="box"><h2>Database Connection Pending (<code>group1_store</code>)</h2>';
    echo '<p>Could not connect to MySQL: <strong>' . htmlspecialchars($conn->connect_error) . '</strong></p>';
    echo '<ol><li>Open <strong>XAMPP Control Panel</strong> and start <strong>Apache</strong> and <strong>MySQL</strong>.</li>';
    echo '<li>Visit <code>http://localhost/phpmyadmin</code>, click <strong>Import</strong>, and import <code>database/database.sql</code>.</li>';
    echo '<li>Reload <code>http://localhost/ict-ecommerce-group1</code>.</li></ol></div></body></html>';
    exit;
}

$conn->set_charset('utf8mb4');

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_pkr(float $amount): string {
    return 'Rs. ' . number_format($amount, 0);
}

function resolve_image(string $path): string {
    $clean = ltrim(trim($path), '/');
    if ($clean === '') {
        return 'assets/images/hoodie-indigo.jpg';
    }
    return str_starts_with($clean, 'images/') ? 'assets/' . $clean : $clean;
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}

function is_admin(): bool {
    return is_logged_in() && (($_SESSION['role'] ?? '') === 'admin');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
