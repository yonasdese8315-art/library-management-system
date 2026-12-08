<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/purchase_requests.php');
    exit;
}

$requestId = (int)($_POST['request_id'] ?? 0);
$action    = $_POST['action'] ?? '';
$adminNote = trim($_POST['admin_note'] ?? '');
$filter    = $_POST['filter'] ?? 'pending';

if (!$requestId || !in_array($action, ['approved', 'rejected'])) {
    setFlash('error', 'Invalid request.');
    header('Location: ' . BASE_URL . '/admin/purchase_requests.php?filter=' . urlencode($filter));
    exit;
}

$db   = getDB();
$stmt = $db->prepare("SELECT pr.*, b.title FROM purchase_requests pr JOIN books b ON pr.book_id = b.id WHERE pr.id = ?");
$stmt->execute([$requestId]);
$req  = $stmt->fetch();

if (!$req) {
    setFlash('error', 'Request not found.');
    header('Location: ' . BASE_URL . '/admin/purchase_requests.php?filter=' . urlencode($filter));
    exit;
}

if ($req['status'] !== 'pending') {
    setFlash('info', 'This request has already been responded to.');
    header('Location: ' . BASE_URL . '/admin/purchase_requests.php?filter=' . urlencode($filter));
    exit;
}

// Handle admin response document upload
$adminDocPath = null;
if (!empty($_FILES['admin_document']['name'])) {
    $file    = $_FILES['admin_document'];
    $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $maxSize = 5 * 1024 * 1024;

    if (!in_array($ext, $allowed)) {
        setFlash('error', 'Invalid file type. Allowed: PDF, Word, JPG, PNG.');
        header('Location: ' . BASE_URL . '/admin/purchase_requests.php?filter=' . urlencode($filter));
        exit;
    }
    if ($file['size'] > $maxSize) {
        setFlash('error', 'File too large. Maximum 5 MB.');
        header('Location: ' . BASE_URL . '/admin/purchase_requests.php?filter=' . urlencode($filter));
        exit;
    }
    if ($file['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/purchase_responses/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $safeName    = time() . '_admin_purchase_' . $requestId . '.' . $ext;
        $destination = $uploadDir . $safeName;
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $adminDocPath = 'uploads/purchase_responses/' . $safeName;
        }
    }
}

$upd = $db->prepare(
    "UPDATE purchase_requests
     SET status = ?, admin_note = ?, admin_document_path = ?, responded_at = NOW()
     WHERE id = ?"
);
$upd->execute([$action, $adminNote ?: null, $adminDocPath, $requestId]);

if ($action === 'approved') {
    setFlash('success', "Purchase request for \"{$req['title']}\" approved.");
} else {
    setFlash('info', "Purchase request for \"{$req['title']}\" rejected.");
}

header('Location: ' . BASE_URL . '/admin/purchase_requests.php?filter=' . urlencode($filter));
exit;
