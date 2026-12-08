<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Transaction.php';

$pageTitle   = 'Dashboard';
$bookModel   = new Book();
$memberModel = new Member();
$txModel     = new Transaction();

$txModel->updateOverdueStatus();

$totalBooks     = $bookModel->getTotalCount();
$availableBooks = $bookModel->getAvailableCount();
$totalMembers   = $memberModel->getTotalCount();
$activeMembers  = $memberModel->getActiveCount();
$issuedBooks    = $txModel->getIssuedCount();
$overdueBooks   = $txModel->getOverdueCount();
$totalFines     = $txModel->getTotalFines();
$recentTx       = $txModel->getRecentTransactions(8);

$monthlyStats  = $txModel->getMonthlyStats();
$chartLabels   = $chartIssued = $chartReturned = [];
foreach ($monthlyStats as $row) {
    $chartLabels[]   = date('M Y', strtotime($row['month'] . '-01'));
    $chartIssued[]   = (int)$row['issued'];
    $chartReturned[] = (int)$row['returned'];
}

$db = getDB();
$catRows   = $db->query("SELECT category, COUNT(*) as cnt FROM books GROUP BY category ORDER BY cnt DESC LIMIT 8")->fetchAll();
$catLabels = array_column($catRows, 'category');
$catCounts = array_column($catRows, 'cnt');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-journals"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($totalBooks) ?></div>
                <div class="stat-label">Total Books</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-book"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($availableBooks) ?></div>
                <div class="stat-label">Available Books</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-arrow-left-right"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($issuedBooks) ?></div>
                <div class="stat-label">Books Issued</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($overdueBooks) ?></div>
                <div class="stat-label">Overdue Books</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-people"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($activeMembers) ?></div>
                <div class="stat-label">Active Members</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-info-soft"><i class="bi bi-person-x"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($totalMembers - $activeMembers) ?></div>
                <div class="stat-label">Inactive Members</div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-people-fill"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($totalMembers) ?></div>
                <div class="stat-label">Total Members</div>
            </div>
        </div>
    </div>
</div>


<!-- Quick Actions -->
 <header>
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-lightning me-2 text-primary"></i>Quick Actions</div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/user/books.php" class="btn btn-outline-primary">
                    <i class="bi bi-journals me-1"></i>Browse Books
                </a>
                <a href="<?= BASE_URL ?>/user/my_books.php" class="btn btn-outline-success">
                    <i class="bi bi-bookmark-check me-1"></i>My Borrowed Books
                </a>
                <a href="<?= BASE_URL ?>/user/profile.php" class="btn btn-outline-secondary">
                    <i class="bi bi-person me-1"></i>My Profile
                </a>
            </div>
        </div>
    </div>
</div>
</header>
<script>
const chartData    = { labels: <?= json_encode($chartLabels) ?>, issued: <?= json_encode($chartIssued) ?>, returned: <?= json_encode($chartReturned) ?> };
const categoryData = { labels: <?= json_encode($catLabels) ?>, counts: <?= json_encode($catCounts) ?> };
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
