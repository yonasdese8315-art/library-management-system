<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin(); // Only admins can edit books
require_once __DIR__ . '/../models/Book.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$id            = (int)($_POST['id'] ?? 0);
$title         = trim($_POST['title'] ?? '');
$author        = trim($_POST['author'] ?? '');
$isbn          = trim($_POST['isbn'] ?? '');
$category      = trim($_POST['category'] ?? '');
$publisher     = trim($_POST['publisher'] ?? '');
$publishedYear = (int)($_POST['published_year'] ?? 0);
$totalCopies   = (int)($_POST['total_copies'] ?? 1);
$description   = trim($_POST['description'] ?? '');

if (!$id) {
    setFlash('error', 'Invalid book ID.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$errors = [];
if (empty($title))    $errors[] = 'Book title is required.';
if (empty($author))   $errors[] = 'Author name is required.';
if (empty($category)) $errors[] = 'Category is required.';
if ($totalCopies < 1) $errors[] = 'Total copies must be at least 1.';

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$bookModel = new Book();

if (!empty($isbn) && $bookModel->findByIsbn($isbn, $id)) {
    setFlash('error', 'Another book with this ISBN already exists.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$updated = $bookModel->update($id, [
    'isbn'           => $isbn ?: null,
    'title'          => $title,
    'author'         => $author,
    'category'       => $category,
    'publisher'      => $publisher ?: null,
    'published_year' => $publishedYear ?: null,
    'total_copies'   => $totalCopies,
    'description'    => $description ?: null,
]);

if ($updated) {
    setFlash('success', "Book \"$title\" updated successfully.");
} else {
    setFlash('error', 'Failed to update book. Please try again.');
}

header('Location: ' . BASE_URL . '/admin/books.php');
exit;
