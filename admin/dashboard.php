<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/User.php';

$pageTitle   = 'Admin Dashboard';
$bookModel   = new Book();
$memberModel = new Member();
$txModel     = new Transaction();
$userModel   = new User();

$txModel->updateOverdueStatus();

$totalBooks     = $bookModel->getTotalCount();
$availableBooks = $bookModel->getAvailableCount();
$totalMembers   = $memberModel->getTotalCount();
$activeMembers  = $memberModel->getActiveCount();
$issuedBooks    = $txModel->getIssuedCount();
$overdueBooks   = $txModel->getOverdueCount();
$totalFines     = $txModel->getTotalFines();
$totalUsers     = count($userModel->getAll());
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

<!-- Admin Stats -->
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
            <div class="stat-icon bg-success-soft"><i class="bi bi-people"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($totalMembers) ?></div>
                <div class="stat-label">Total Members</div>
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
            <div class="stat-icon bg-info-soft"><i class="bi bi-book"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($availableBooks) ?></div>
                <div class="stat-label">Available Books</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-person-check"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($activeMembers) ?></div>
                <div class="stat-label">Active Members</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-cash-coin"></i></div>
            <div class="stat-info">
                <div class="stat-value">ETB <?= number_format($totalFines, 2) ?></div>
                <div class="stat-label">Pending Fines</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-shield-check"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format($totalUsers) ?></div>
                <div class="stat-label">System Users</div>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-bar-chart me-2 text-primary"></i>Monthly Transactions</span>
                <span class="text-muted small">Last 6 months</span>
            </div>
            <div class="card-body"><div style="height:260px;"><canvas id="transactionChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart me-2 text-primary"></i>Books by Category</div>
            <div class="card-body"><div style="height:260px;"><canvas id="categoryChart"></canvas></div></div>
        </div>
    </div>
</div>

<!-- Admin Quick Actions -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-lightning me-2 text-primary"></i>Admin Quick Actions</div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-primary">
                    <i class="bi bi-people-fill me-1"></i>Manage Users
                </a>
                <a href="<?= BASE_URL ?>/admin/books.php" class="btn btn-outline-success">
                    <i class="bi bi-journals me-1"></i>Manage Books
                </a>
                <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-warning">
                    <i class="bi bi-bar-chart-line me-1"></i>View Reports
                </a>
                <a href="<?= BASE_URL ?>/user/my_books.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left-right me-1"></i>Transactions
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-clock-history me-2 text-primary"></i>Recent Transactions</span>
        <a href="<?= BASE_URL ?>/user/my_books.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>#</th><th>Book</th><th>Member</th><th>Issue Date</th><th>Due Date</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($recentTx)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No transactions yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentTx as $tx): ?>
                            <tr>
                                <td class="text-muted">#<?= $tx['id'] ?></td>
                                <td><div class="fw-600"><?= htmlspecialchars($tx['book_title']) ?></div></td>
                                <td><?= htmlspecialchars($tx['member_name']) ?></td>
                                <td><?= date('M d, Y', strtotime($tx['issue_date'])) ?></td>
                                <td><?= date('M d, Y', strtotime($tx['due_date'])) ?></td>
                                <td><span class="badge-status badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const chartData    = { labels: <?= json_encode($chartLabels) ?>, issued: <?= json_encode($chartIssued) ?>, returned: <?= json_encode($chartReturned) ?> };
const categoryData = { labels: <?= json_encode($catLabels) ?>, counts: <?= json_encode($catCounts) ?> };
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
