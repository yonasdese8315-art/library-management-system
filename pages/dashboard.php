<?php
// Legacy redirect — this page moved
require_once __DIR__ . '/../config/session.php';
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . (isAdmin() ? '/admin/dashboard.php' : '/user/dashboard.php'));
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
