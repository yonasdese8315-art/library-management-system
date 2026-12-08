<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/user/buy_book.php');
    exit;
}

$bookId   = (int)($_POST['book_id']  ?? 0);
$quantity = max(1, (int)($_POST['quantity'] ?? 1));
$note     = trim($_POST['note'] ?? '');

if (!$bookId) {
    setFlash('error', 'Please select a book.');
    header('Location: ' . BASE_URL . '/user/buy_book.php');
    exit;
}

$db = getDB();

// Verify book exists
$bookStmt = $db->prepare("SELECT id, title FROM books WHERE id = ?");
$bookStmt->execute([$bookId]);
$book = $bookStmt->fetch();

if (!$book) {
    setFlash('error', 'Book not found.');
    header('Location: ' . BASE_URL . '/user/buy_book.php');
    exit;
}

// Check for duplicate pending purchase request
$dup = $db->prepare(
    "SELECT id FROM purchase_requests WHERE book_id = ? AND requested_by = ? AND status = 'pending'"
);
$dup->execute([$bookId, $_SESSION['user_id']]);
if ($dup->fetch()) {
    setFlash('error', 'You already have a pending purchase request for "' . $book['title'] . '".');
    header('Location: ' . BASE_URL . '/user/buy_book.php?book_id=' . $bookId);
    exit;
}

// Handle payment proof / document upload
$paymentProofPath = null;
if (!empty($_FILES['payment_proof']['name'])) {
    $file    = $_FILES['payment_proof'];
    $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $maxSize = 5 * 1024 * 1024;

    if (!in_array($ext, $allowed)) {
        setFlash('error', 'Invalid file type. Allowed: PDF, Word, JPG, PNG.');
        header('Location: ' . BASE_URL . '/user/buy_book.php?book_id=' . $bookId);
        exit;
    }
    if ($file['size'] > $maxSize) {
        setFlash('error', 'File too large. Maximum 5 MB.');
        header('Location: ' . BASE_URL . '/user/buy_book.php?book_id=' . $bookId);
        exit;
    }
    if ($file['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/purchases/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $safeName    = time() . '_' . $_SESSION['user_id'] . '_purchase.' . $ext;
        $destination = $uploadDir . $safeName;
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $paymentProofPath = 'uploads/purchases/' . $safeName;
        }
    }
}

$stmt = $db->prepare(
    "INSERT INTO purchase_requests (book_id, requested_by, quantity, note, payment_proof, status)
     VALUES (?, ?, ?, ?, ?, 'pending')"
);
$stmt->execute([$bookId, $_SESSION['user_id'], $quantity, $note ?: null, $paymentProofPath]);

setFlash('success', 'Purchase request for "' . $book['title'] . '" (qty: ' . $quantity . ') submitted. Awaiting admin approval.');
header('Location: ' . BASE_URL . '/user/my_purchases.php');
exit;
