<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';

$pageTitle = 'Browse Books';
$bookModel = new Book();

$search   = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');  // '' = all categories

$categories = $bookModel->getCategories();

// Category icons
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

// Category accent colours
$catColors = [
    'Fiction'     => '#4f46e5',
    'Non-Fiction' => '#0891b2',
    'Science'     => '#059669',
    'Technology'  => '#7c3aed',
    'History'     => '#b45309',
    'Biography'   => '#db2777',
    'Self-Help'   => '#d97706',
    'Children'    => '#16a34a',
    'Reference'   => '#475569',
    'Arts'        => '#e11d48',
];

// If a specific category is selected, load only that one
// Otherwise load all books grouped by category
if ($category !== '') {
    $groupedBooks = [
        $category => $bookModel->getAll($search, $category, 0, 0)
    ];
} else {
    $groupedBooks = [];
    foreach ($categories as $cat) {
        $books = $bookModel->getAll($search, $cat, 0, 0);
        if (!empty($books)) {
            $groupedBooks[$cat] = $books;
        }
    }
    // If search returned nothing in any category, show empty state
}

$totalBooks = $bookModel->countAll($search, $category);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Category Filter Tabs -->
<div class="category-tabs mb-4">
    <a href="<?= BASE_URL ?>/user/books.php<?= $search ? '?search='.urlencode($search) : '' ?>"
       class="cat-tab <?= $category === '' ? 'active' : '' ?>">
        <i class="bi bi-grid-3x3-gap"></i> All
    </a>
    <?php foreach ($categories as $cat): ?>
        <a href="?category=<?= urlencode($cat) ?><?= $search ? '&search='.urlencode($search) : '' ?>"
           class="cat-tab <?= $category === $cat ? 'active' : '' ?>"
           style="<?= $category === $cat ? '--cat-color:'.($catColors[$cat] ?? '#4f46e5') : '' ?>">
            <i class="<?= $catIcons[$cat] ?? 'bi-tag' ?>"></i>
            <?= htmlspecialchars($cat) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<form method="GET" class="d-flex gap-2 mb-4">
    <?php if ($category): ?>
        <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
    <?php endif; ?>
    <div class="search-bar flex-grow-1" style="max-width:420px;">
        <i class="bi bi-search"></i>
        <input type="text" name="search" class="form-control live-search"
               placeholder="Search title, author or ISBN…"
               value="<?= htmlspecialchars($search) ?>">
    </div>
    <?php if ($search || $category): ?>
        <a href="<?= BASE_URL ?>/user/books.php" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle me-1"></i>Clear
        </a>
    <?php endif; ?>
    <span class="text-muted small align-self-center ms-2">
        <?= number_format($totalBooks) ?> book<?= $totalBooks !== 1 ? 's' : '' ?>
        <?= $category ? ' in <strong>'.htmlspecialchars($category).'</strong>' : '' ?>
    </span>
</form>

<?php if (empty($groupedBooks)): ?>
    <!-- No results -->
    <div class="card text-center py-5">
        <i class="bi bi-journals fs-1 text-muted d-block mb-2"></i>
        <p class="text-muted mb-3">No books found<?= $search ? " for \"".htmlspecialchars($search)."\"" : '' ?>.</p>
        <a href="<?= BASE_URL ?>/user/books.php" class="btn btn-outline-primary btn-sm">Clear filters</a>
    </div>

<?php else: ?>
    <!-- Books grouped by category -->
    <?php foreach ($groupedBooks as $catName => $books): ?>
        <?php
        $color = $catColors[$catName] ?? '#4f46e5';
        $icon  = $catIcons[$catName]  ?? 'bi-tag';
        ?>

        <!-- Category Section Header -->
        <div class="cat-section-header mb-3" style="--cat-color: <?= $color ?>">
            <div class="cat-section-icon">
                <i class="<?= $icon ?>"></i>
            </div>
            <div>
                <h5 class="cat-section-title"><?= htmlspecialchars($catName) ?></h5>
                <span class="cat-section-count"><?= count($books) ?> book<?= count($books) !== 1 ? 's' : '' ?></span>
            </div>
            <?php if ($category === ''): ?>
                <a href="?category=<?= urlencode($catName) ?>" class="btn btn-sm btn-outline-secondary ms-auto">
                    View all <i class="bi bi-arrow-right ms-1"></i>
                </a>
            <?php endif; ?>
        </div>

        <!-- Books Grid for this category -->
        <div class="row g-3 mb-5">
            <?php foreach ($books as $book): ?>
                <div class="col-sm-6 col-md-4 col-xl-3">
                    <div class="card h-100 book-card" style="--cat-color: <?= $color ?>">
                        <!-- Coloured cover -->
                        <div class="book-cover" style="background: linear-gradient(135deg, <?= $color ?>22, <?= $color ?>44);">
                            <i class="<?= $icon ?>" style="color: <?= $color ?>"></i>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h6 class="fw-600 mb-1 text-truncate" title="<?= htmlspecialchars($book['title']) ?>">
                                <?= htmlspecialchars($book['title']) ?>
                            </h6>
                            <p class="text-muted small mb-2"><?= htmlspecialchars($book['author']) ?></p>

                            <?php if ($book['published_year']): ?>
                                <span class="text-muted small mb-2">
                                    <i class="bi bi-calendar3 me-1"></i><?= $book['published_year'] ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($book['description']): ?>
                                <p class="text-muted small text-truncate-2 mb-2">
                                    <?= htmlspecialchars($book['description']) ?>
                                </p>
                            <?php endif; ?>

                            <!-- Availability + Action -->
                            <div class="mt-auto pt-2 border-top">
                                <?php if ($book['available_copies'] > 0): ?>
                                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                        <span class="avail-badge available">
                                            <i class="bi bi-check-circle-fill"></i>
                                            <?= $book['available_copies'] ?>/<?= $book['total_copies'] ?> available
                                        </span>
                                        <div class="d-flex gap-1">
                                            <a href="<?= BASE_URL ?>/user/borrow_request.php?book_id=<?= $book['id'] ?>"
                                               class="btn btn-sm btn-primary" title="Borrow this book">
                                                <i class="bi bi-send me-1"></i>Borrow
                                            </a>
                                            
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                        <span class="avail-badge unavailable">
                                            <i class="bi bi-x-circle-fill"></i>Unavailable
                                        </span>
                                        <div class="d-flex gap-1">
                                            <a href="<?= BASE_URL ?>/user/borrow_request.php?book_id=<?= $book['id'] ?>"
                                               class="btn btn-sm btn-outline-secondary" title="Notify when available">
                                                <i class="bi bi-bell me-1"></i>Notify
                                            </a>
                                           
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
