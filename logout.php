<?php
require_once __DIR__ . '/includes/db_connect.php';
$_SESSION = [];
session_destroy();
session_start();
set_flash('success', 'You have been signed out.');
header('Location: index.php');
exit;
