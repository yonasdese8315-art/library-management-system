<?php
require_once __DIR__ . '/config/session.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        // Regular users land on Browse Books — no dashboard
        header('Location: ' . BASE_URL . '/user/books.php');
    }
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
