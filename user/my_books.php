<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/Member.php';

$pageTitle = 'My Books';
$txModel   = new Transaction();
$txModel->updateOverdueStatus();

// Get current user's member record (matched by session user_id via issued_by)
$db = getDB();
$user = currentUser();

// All transactions issued by this user (librarian view) or all if admin
$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;
$status  = trim($_GET['status'] ?? '');

$transactions = $txModel->getAll($status, $perPage, $offset);
$totalTx      = $txModel->countAll($status);
$totalPages   = (int)ceil($totalTx / $perPage);

// Members for issue modal
$memberModel  = new Member();
$activeMembers = $memberModel->getActiveMembers();

require_once __DIR__ . '/../models/Book.php';
$bookModel     = new Book();
$availableBooks = array_filter($bookModel->getAll('', '', 0, 0), fn($b) => $b['available_copies'] > 0);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Toolbar -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2">
        <select name="status" class="form-select" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Transactions</option>
            <option value="issued"   <?= $status === 'issued'   ? 'selected' : '' ?>>Issued</option>
            <option value="returned" <?= $status === 'returned' ? 'selected' : '' ?>>Returned</option>
            <option value="overdue"  <?= $status === 'overdue'  ? 'selected' : '' ?>>Overdue</option>
        </select>
        <?php if ($status): ?>
            <a href="<?= BASE_URL ?>/user/my_books.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle me-1"></i>Clear
            </a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#issueBookModal">
        <i class="bi bi-arrow-up-circle me-1"></i>Issue Book
    </button>
</div>

<p class="text-muted small mb-3">
    Showing <?= min($offset+1, max($totalTx,1)) ?>–<?= min($offset+$perPage, $totalTx) ?> of <?= $totalTx ?> transactions
</p>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th><th>Book</th><th>Member</th><th>Issued By</th>
                        <th>Issue Date</th><th>Due Date</th><th>Return Date</th>
                        <th>Fine</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr><td colspan="10" class="text-center text-muted py-5">
                            <i class="bi bi-bookmark-check fs-2 d-block mb-2"></i>No transactions found.
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td class="text-muted">#<?= $tx['id'] ?></td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($tx['book_title']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($tx['isbn'] ?? '') ?></div>
                                </td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($tx['member_name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($tx['member_code']) ?></div>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($tx['issued_by_name']) ?></td>
                                <td class="small"><?= date('M d, Y', strtotime($tx['issue_date'])) ?></td>
                                <td class="small <?= (!$tx['return_date'] && $tx['due_date'] < date('Y-m-d')) ? 'text-danger fw-600' : '' ?>">
                                    <?= date('M d, Y', strtotime($tx['due_date'])) ?>
                                </td>
                                <td class="small text-muted">
                                    <?= $tx['return_date'] ? date('M d, Y', strtotime($tx['return_date'])) : '—' ?>
                                </td>
                                <td>
                                    <?php if ($tx['fine_amount'] > 0): ?>
                                        <span class="text-danger fw-600">ETB <?= number_format($tx['fine_amount'], 2) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge-status badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span></td>
                                <td>
                                    <?php if ($tx['status'] !== 'returned'): ?>
                                        <button class="btn btn-sm btn-outline-success"
                                                data-bs-toggle="modal" data-bs-target="#returnBookModal"
                                                data-tx-id="<?= $tx['id'] ?>"
                                                data-book="<?= htmlspecialchars($tx['book_title']) ?>"
                                                data-member="<?= htmlspecialchars($tx['member_name']) ?>">
                                            <i class="bi bi-arrow-return-left me-1"></i>Return
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">Done</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-transparent d-flex justify-content-center py-3">
            <nav><ul class="pagination mb-0">
                <li class="page-item <?= $page<=1?'disabled':'' ?>">
                    <a class="page-link" href="?page=<?= $page-1 ?>&status=<?= urlencode($status) ?>"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php for ($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
                    <li class="page-item <?= $i===$page?'active':'' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&status=<?= urlencode($status) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
                    <a class="page-link" href="?page=<?= $page+1 ?>&status=<?= urlencode($status) ?>"><i class="bi bi-chevron-right"></i></a>
                </li>
            </ul></nav>
        </div>
    <?php endif; ?>
</div>

<!-- Issue Book Modal -->
<div class="modal fade" id="issueBookModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/actions/issue_book.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-arrow-up-circle me-2 text-primary"></i>Issue Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Book <span class="text-danger">*</span></label>
                        <select name="book_id" class="form-select" required>
                            <option value="">— Select a book —</option>
                            <?php foreach ($availableBooks as $book): ?>
                                <option value="<?= $book['id'] ?>">
                                    <?= htmlspecialchars($book['title']) ?> (<?= $book['available_copies'] ?> available)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Member <span class="text-danger">*</span></label>
                        <select name="member_id" class="form-select" required>
                            <option value="">— Select a member —</option>
                            <?php foreach ($activeMembers as $m): ?>
                                <option value="<?= $m['id'] ?>">
                                    <?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['member_id']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Issue Date <span class="text-danger">*</span></label>
                            <input type="date" name="issue_date" id="issue_date" class="form-control"
                                   value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Due Date <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" id="due_date" class="form-control"
                                   value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes…"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Issue Book</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Return Book Modal -->
<div class="modal fade" id="returnBookModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/actions/return_book.php" method="POST">
                <input type="hidden" name="transaction_id" id="returnTxId">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-arrow-return-left me-2 text-success"></i>Return Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong>Book:</strong> <span id="returnBookTitle"></span><br>
                        <strong>Member:</strong> <span id="returnMemberName"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Return Date <span class="text-danger">*</span></label>
                        <input type="date" name="return_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <p class="text-muted small"><i class="bi bi-info-circle me-1"></i>ETB 10.00/day fine for overdue returns.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Confirm Return</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('returnBookModal')?.addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    document.getElementById('returnTxId').value            = btn.dataset.txId;
    document.getElementById('returnBookTitle').textContent  = btn.dataset.book;
    document.getElementById('returnMemberName').textContent = btn.dataset.member;
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
