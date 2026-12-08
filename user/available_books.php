<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';

$pageTitle = 'Available Books';
$bookModel = new Book();

$search     = trim($_GET['search'] ?? '');
$category   = trim($_GET['category'] ?? '');
$categories = $bookModel->getCategories();

// Only available books
$db   = getDB();
$sql  = "SELECT * FROM books WHERE available_copies > 0";
$params = [];
if ($search) {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
}
if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
}
$sql .= " ORDER BY title ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$catIcons = [
    'Fiction'     => 'bi-book',
    'Non-Fiction' => 'bi-journal-text',
    'Science'     => 'bi-flask',
    'Technology'  => 'bi-cpu',
    'History'     => 'bi-hourglass',
    'Biography'   => 'bi-person-lines-fill',
    'Self-Help'   => 'bi-lightbulb',
    'Children'    => 'bi-stars',
    'Reference'   => 'bi-bookmark-star',
    'Arts'        => 'bi-palette',
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Summary Banner -->
<div class="alert alert-success d-flex align-items-center gap-3 mb-4">
    <i class="bi bi-check-circle-fill fs-3"></i>
    <div>
        <strong><?= count($books) ?> books</strong> are currently available to borrow.
        <span class="text-muted small ms-2">Click "Request" to submit a borrow request.</span>
    </div>
</div>

<!-- Category Tabs -->
<div class="category-tabs mb-4">
    <a href="<?= BASE_URL ?>/user/available_books.php" class="cat-tab <?= $category === '' ? 'active' : '' ?>">
        <i class="bi bi-grid-3x3-gap"></i> All
    </a>
    <?php foreach ($categories as $cat): ?>
        <a href="?category=<?= urlencode($cat) ?>" class="cat-tab <?= $category === $cat ? 'active' : '' ?>">
            <i class="<?= $catIcons[$cat] ?? 'bi-tag' ?>"></i> <?= htmlspecialchars($cat) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<form method="GET" class="d-flex gap-2 mb-4">
    <?php if ($category): ?>
        <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
    <?php endif; ?>
    <div class="search-bar flex-grow-1" style="max-width:380px;">
        <i class="bi bi-search"></i>
        <input type="text" name="search" class="form-control live-search"
               placeholder="Search available books…"
               value="<?= htmlspecialchars($search) ?>">
    </div>
    <?php if ($search || $category): ?>
        <a href="<?= BASE_URL ?>/user/available_books.php" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle me-1"></i>Clear
        </a>
    <?php endif; ?>
</form>

<!-- Books Grid -->
<div class="row g-3">
    <?php if (empty($books)): ?>
        <div class="col-12">
            <div class="card text-center py-5">
                <i class="bi bi-book fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted">No available books match your search.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($books as $book): ?>
            <div class="col-sm-6 col-md-4 col-xl-3">
                <div class="card h-100 book-card border-success-subtle">
                    <div class="book-cover">
                        <i class="<?= $catIcons[$book['category']] ?? 'bi-book' ?>"></i>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h6 class="fw-600 mb-1 text-truncate"><?= htmlspecialchars($book['title']) ?></h6>
                        <p class="text-muted small mb-1"><?= htmlspecialchars($book['author']) ?></p>
                        <span class="badge bg-light text-dark border small mb-2 w-fit">
                            <i class="<?= $catIcons[$book['category']] ?? 'bi-tag' ?> me-1"></i>
                            <?= htmlspecialchars($book['category']) ?>
                        </span>
                        <?php if ($book['description']): ?>
                            <p class="text-muted small text-truncate-2 mb-2"><?= htmlspecialchars($book['description']) ?></p>
                        <?php endif; ?>
                        <div class="mt-auto d-flex align-items-center justify-content-between">
                            <span class="avail-badge available">
                                <i class="bi bi-check-circle-fill"></i>
                                <?= $book['available_copies'] ?> / <?= $book['total_copies'] ?>
                            </span>
                            <a href="<?= BASE_URL ?>/user/borrow_request.php?book_id=<?= $book['id'] ?>"
                               class="btn btn-sm btn-primary">
                                <i class="bi bi-send me-1"></i>Request
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
