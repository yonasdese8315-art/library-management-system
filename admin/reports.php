<?php
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Transaction.php';

$pageTitle   = 'Reports';
$bookModel   = new Book();
$memberModel = new Member();
$txModel     = new Transaction();
$db          = getDB();

// ── CSV Export ────────────────────────────────────────────
if (isset($_GET['export'])) {
    $type = $_GET['export'];
    header('Content-Type: text/csv');
    $out = fopen('php://output', 'w');

    if ($type === 'transactions') {
        header('Content-Disposition: attachment; filename="transactions_' . date('Y-m-d') . '.csv"');
        fputcsv($out, ['#','Book Title','ISBN','Member','Member ID','Issue Date','Due Date','Return Date','Status','Fine (ETB)','Fine Paid']);
        $rows = $txModel->getAll();
        foreach ($rows as $r) {
            fputcsv($out, [$r['id'], $r['book_title'], $r['isbn'], $r['member_name'], $r['member_code'],
                $r['issue_date'], $r['due_date'], $r['return_date'] ?? '', ucfirst($r['status']),
                number_format($r['fine_amount'],2), $r['fine_paid'] ? 'Yes' : 'No']);
        }
    } elseif ($type === 'overdue') {
        header('Content-Disposition: attachment; filename="overdue_' . date('Y-m-d') . '.csv"');
        fputcsv($out, ['#','Book Title','Member','Member ID','Due Date','Days Overdue','Est. Fine (ETB)']);
        $rows = $txModel->getOverdueTransactions();
        foreach ($rows as $r) {
            $days = (int)(new DateTime($r['due_date']))->diff(new DateTime())->days;
            fputcsv($out, [$r['id'], $r['book_title'], $r['member_name'], $r['member_code'],
                $r['due_date'], $days, number_format($days * 10.00, 2)]);
        }
    } elseif ($type === 'fines') {
        header('Content-Disposition: attachment; filename="fines_' . date('Y-m-d') . '.csv"');
        fputcsv($out, ['#','Book Title','Member','Member ID','Return Date','Fine (ETB)','Paid']);
        $rows = $db->query("SELECT t.id, b.title as book_title, m.name as member_name, m.member_id as member_code,
                t.return_date, t.fine_amount, t.fine_paid
                FROM transactions t JOIN books b ON t.book_id=b.id JOIN members m ON t.member_id=m.id
                WHERE t.fine_amount > 0 ORDER BY t.fine_paid ASC, t.fine_amount DESC")->fetchAll();
        foreach ($rows as $r) {
            fputcsv($out, [$r['id'], $r['book_title'], $r['member_name'], $r['member_code'],
                $r['return_date'] ?? '', number_format($r['fine_amount'],2), $r['fine_paid'] ? 'Yes' : 'No']);
        }
    }

    fclose($out);
    exit;
}

$totalBooks     = $bookModel->getTotalCount();
$availableBooks = $bookModel->getAvailableCount();
$totalMembers   = $memberModel->getTotalCount();
$activeMembers  = $memberModel->getActiveCount();
$issuedBooks    = $txModel->getIssuedCount();
$overdueBooks   = $txModel->getOverdueCount();
$totalFines     = $txModel->getTotalFines();
$totalTx        = $txModel->countAll();

$topBooks = $db->query(
    "SELECT b.title, b.author, COUNT(t.id) as borrow_count
     FROM transactions t JOIN books b ON t.book_id = b.id
     GROUP BY b.id ORDER BY borrow_count DESC LIMIT 10"
)->fetchAll();

$topMembers = $db->query(
    "SELECT m.name, m.member_id, COUNT(t.id) as borrow_count
     FROM transactions t JOIN members m ON t.member_id = m.id
     GROUP BY m.id ORDER BY borrow_count DESC LIMIT 10"
)->fetchAll();

$overdueList = $txModel->getOverdueTransactions();

$monthlyStats  = $txModel->getMonthlyStats();
$chartLabels   = $chartIssued = $chartReturned = [];
foreach ($monthlyStats as $row) {
    $chartLabels[]   = date('M Y', strtotime($row['month'] . '-01'));
    $chartIssued[]   = (int)$row['issued'];
    $chartReturned[] = (int)$row['returned'];
}

$catRows   = $db->query("SELECT category, COUNT(*) as cnt FROM books GROUP BY category ORDER BY cnt DESC")->fetchAll();
$catLabels = array_column($catRows, 'category');
$catCounts = array_column($catRows, 'cnt');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-journals"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($totalBooks) ?></div><div class="stat-label">Total Books</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-people"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($totalMembers) ?></div><div class="stat-label">Total Members</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-arrow-left-right"></i></div>
            <div class="stat-info"><div class="stat-value"><?= number_format($totalTx) ?></div><div class="stat-label">Total Transactions</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-cash-coin"></i></div>
            <div class="stat-info"><div class="stat-value">ETB <?= number_format($totalFines, 2) ?></div><div class="stat-label">Pending Fines</div></div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-bar-chart me-2 text-primary"></i>Monthly Issue & Return Trends</span>
        <div class="d-flex gap-2">
            <a href="?export=transactions" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export All CSV</a>
            <button class="btn btn-sm btn-outline-secondary btn-print"><i class="bi bi-printer me-1"></i>Print</button>
        </div>
    </div>
            <div class="card-body"><div style="height:280px;"><canvas id="transactionChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart me-2 text-primary"></i>Books by Category</div>
            <div class="card-body"><div style="height:280px;"><canvas id="categoryChart"></canvas></div></div>
        </div>
    </div>
</div>

<!-- Top Books & Members -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-trophy me-2 text-warning"></i>Most Borrowed Books</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>#</th><th>Title</th><th>Author</th><th>Borrows</th></tr></thead>
                        <tbody>
                            <?php if (empty($topBooks)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No data yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($topBooks as $i => $book): ?>
                                    <tr>
                                        <td class="text-muted"><?= $i+1 ?></td>
                                        <td class="fw-600"><?= htmlspecialchars($book['title']) ?></td>
                                        <td class="text-muted small"><?= htmlspecialchars($book['author']) ?></td>
                                        <td><span class="badge bg-primary-soft text-primary fw-600"><?= $book['borrow_count'] ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person-check me-2 text-success"></i>Most Active Members</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>#</th><th>Member</th><th>ID</th><th>Borrows</th></tr></thead>
                        <tbody>
                            <?php if (empty($topMembers)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No data yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($topMembers as $i => $m): ?>
                                    <tr>
                                        <td class="text-muted"><?= $i+1 ?></td>
                                        <td class="fw-600"><?= htmlspecialchars($m['name']) ?></td>
                                        <td class="text-muted small"><?= htmlspecialchars($m['member_id']) ?></td>
                                        <td><span class="badge bg-success-soft text-success fw-600"><?= $m['borrow_count'] ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Overdue Books -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span>
            <i class="bi bi-exclamation-triangle me-2 text-danger"></i>Overdue Books
            <?php if ($overdueBooks > 0): ?>
                <span class="badge bg-danger ms-1"><?= $overdueBooks ?></span>
            <?php endif; ?>
        </span>
        <div class="d-flex gap-2">
            <a href="?export=overdue" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
            <a href="?export=fines" class="btn btn-sm btn-outline-warning"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export Fines CSV</a>
            <button class="btn btn-sm btn-outline-secondary btn-print"><i class="bi bi-printer me-1"></i>Print</button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>#</th><th>Book</th><th>Member</th><th>Due Date</th><th>Days Overdue</th><th>Est. Fine</th></tr></thead>
                <tbody>
                    <?php if (empty($overdueList)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">
                            <i class="bi bi-check-circle text-success fs-4 d-block mb-1"></i>No overdue books!
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($overdueList as $tx): ?>
                            <?php
                            $daysOverdue = (int)(new DateTime($tx['due_date']))->diff(new DateTime())->days;
                            $estFine = $daysOverdue * 10.00; // 10 ETB per day (matches Transaction model)
                            ?>
                            <tr>
                                <td class="text-muted">#<?= $tx['id'] ?></td>
                                <td class="fw-600"><?= htmlspecialchars($tx['book_title']) ?></td>
                                <td>
                                    <div><?= htmlspecialchars($tx['member_name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($tx['member_code']) ?></div>
                                </td>
                                <td class="text-danger fw-600"><?= date('M d, Y', strtotime($tx['due_date'])) ?></td>
                                <td><span class="badge bg-danger"><?= $daysOverdue ?> days</span></td>
                                <td class="text-danger fw-600">ETB <?= number_format($estFine, 2) ?></td>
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
