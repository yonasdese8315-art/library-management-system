<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin(); // Only admins can add books
require_once __DIR__ . '/../models/Book.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$title         = trim($_POST['title'] ?? '');
$author        = trim($_POST['author'] ?? '');
$isbn          = trim($_POST['isbn'] ?? '');
$category      = trim($_POST['category'] ?? '');
$publisher     = trim($_POST['publisher'] ?? '');
$publishedYear = (int)($_POST['published_year'] ?? 0);
$totalCopies   = (int)($_POST['total_copies'] ?? 1);
$description   = trim($_POST['description'] ?? '');

$errors = [];
if (empty($title))    $errors[] = 'Book title is required.';
if (empty($author))   $errors[] = 'Author name is required.';
if (empty($category)) $errors[] = 'Category is required.';
if ($totalCopies < 1) $errors[] = 'Total copies must be at least 1.';
if ($publishedYear && ($publishedYear < 1000 || $publishedYear > (int)date('Y'))) {
    $errors[] = 'Please enter a valid published year.';
}

if (!empty($errors)) {
    setFlash('error', implode(' ', $errors));
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$bookModel = new Book();

if (!empty($isbn) && $bookModel->findByIsbn($isbn)) {
    setFlash('error', 'A book with this ISBN already exists.');
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$bookId = $bookModel->create([
    'isbn'           => $isbn ?: null,
    'title'          => $title,
    'author'         => $author,
    'category'       => $category,
    'publisher'      => $publisher ?: null,
    'published_year' => $publishedYear ?: null,
    'total_copies'   => $totalCopies,
    'description'    => $description ?: null,
]);

if ($bookId) {
    setFlash('success', "Book \"$title\" added successfully.");
} else {
    setFlash('error', 'Failed to add book. Please try again.');
}

header('Location: ' . BASE_URL . '/admin/books.php');
exit;
