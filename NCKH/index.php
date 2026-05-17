<?php
// index.php - Trang gốc: redirect dựa theo role
require_once __DIR__ . '/includes/config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: dangnhap.php'); exit;
}
if ($_SESSION['quyen'] === 'admin') {
    header('Location: admin/index.php'); exit;
} else {
    header('Location: giaovien/index.php'); exit;
}
