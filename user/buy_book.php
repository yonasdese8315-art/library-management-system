<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';

$pageTitle = 'Buy a Book';
$bookModel = new Book();

$preselectedBookId = (int)($_GET['book_id'] ?? 0);
$preselectedBook   = $preselectedBookId ? $bookModel->findById($preselectedBookId) : null;

$filterCat  = trim($_GET['cat'] ?? '');
$categories = $bookModel->getCategories();
$allBooks   = $bookModel->getAll('', $filterCat, 0, 0);

$catIcons = [
    'Fiction'     => 'bi-book',       'Non-Fiction' => 'bi-journal-text',
    'Science'     => 'bi-flask',      'Technology'  => 'bi-cpu',
    'History'     => 'bi-hourglass',  'Biography'   => 'bi-person-lines-fill',
    'Self-Help'   => 'bi-lightbulb',  'Children'    => 'bi-stars',
    'Reference'   => 'bi-bookmark-star', 'Arts'     => 'bi-palette',
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <?php if ($preselectedBook): ?>
            <!-- Selected book preview -->
            <div class="card mb-4 border-success">
                <div class="card-body d-flex gap-3 align-items-center">
                    <div class="book-cover" style="width:64px;height:64px;border-radius:10px;font-size:1.6rem;flex-shrink:0;">
                        <i class="<?= $catIcons[$preselectedBook['category']] ?? 'bi-book' ?>"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="fw-700 mb-0"><?= htmlspecialchars($preselectedBook['title']) ?></h6>
                        <p class="text-muted small mb-1">
                            <?= htmlspecialchars($preselectedBook['author']) ?> &nbsp;·&nbsp;
                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($preselectedBook['category']) ?></span>
                        </p>
                        <?php if ($preselectedBook['isbn']): ?>
                            <p class="text-muted small mb-0">ISBN: <?= htmlspecialchars($preselectedBook['isbn']) ?></p>
                        <?php endif; ?>
                    </div>
                    <a href="<?= BASE_URL ?>/user/books.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Change
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <i class="bi bi-cart me-2 text-success"></i>Purchase Request
            </div>
            <div class="card-body">
                <form action="<?= BASE_URL ?>/actions/submit_purchase_request.php"
                      method="POST"
                      enctype="multipart/form-data">

                    <!-- Category filter -->
                    <div class="mb-3">
                        <label class="form-label fw-600">Filter by Category</label>
                        <div class="category-tabs">
                            <a href="?<?= $preselectedBookId ? 'book_id='.$preselectedBookId.'&' : '' ?>cat="
                               class="cat-tab <?= $filterCat === '' ? 'active' : '' ?>">
                                <i class="bi bi-grid-3x3-gap"></i> All
                            </a>
                            <?php foreach ($categories as $cat): ?>
                                <a href="?<?= $preselectedBookId ? 'book_id='.$preselectedBookId.'&' : '' ?>cat=<?= urlencode($cat) ?>"
                                   class="cat-tab <?= $filterCat === $cat ? 'active' : '' ?>">
                                    <i class="<?= $catIcons[$cat] ?? 'bi-tag' ?>"></i>
                                    <?= htmlspecialchars($cat) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Book selection -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Select Book <span class="text-danger">*</span>
                            <?php if ($filterCat): ?>
                                <span class="badge bg-success-soft text-success ms-1"><?= htmlspecialchars($filterCat) ?></span>
                            <?php endif; ?>
                        </label>
                        <select name="book_id" class="form-select" required>
                            <option value="">— Choose a book to purchase —</option>
                            <?php foreach ($allBooks as $book): ?>
                                <option value="<?= $book['id'] ?>"
                                    <?= $book['id'] == $preselectedBookId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($book['title']) ?>
                                    — <?= htmlspecialchars($book['author']) ?>
                                    <?php if (!$filterCat): ?>(<?= htmlspecialchars($book['category']) ?>)<?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Quantity -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Quantity <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="quantity" class="form-control"
                               min="1" max="50" value="1" required style="max-width:140px;">
                        <div class="form-text">Number of copies you wish to purchase.</div>
                    </div>

                    <!-- Note -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Note to Admin
                            <span class="text-muted fw-400">(optional)</span>
                        </label>
                        <textarea name="note" class="form-control" rows="3"
                                  placeholder="e.g. Needed for classroom use, bulk order for department…"></textarea>
                    </div>

                    <!-- Payment proof upload -->
                    <div class="mb-4">
                        <label class="form-label fw-600">
                            Payment Proof / Supporting Document
                            <span class="text-muted fw-400">(optional)</span>
                        </label>
                        <div class="upload-area" id="purchaseUploadArea">
                            <input type="file"
                                   name="payment_proof"
                                   id="purchaseFileInput"
                                   class="upload-input"
                                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <div id="purchasePlaceholder">
                                <i class="bi bi-cloud-upload fs-2 text-muted d-block mb-2"></i>
                                <p class="text-muted small mb-1">
                                    <strong>Click to upload</strong> or drag &amp; drop
                                </p>
                                <p class="text-muted small mb-0">PDF · Word · JPG · PNG — max 5 MB</p>
                            </div>
                            <div class="d-none" id="purchasePreview">
                                <i class="bi bi-file-earmark-check fs-2 text-success d-block mb-1"></i>
                                <p class="fw-600 small mb-0" id="purchaseFileName"></p>
                                <p class="text-muted small mb-2" id="purchaseFileSize"></p>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="purchaseRemoveFile">
                                    <i class="bi bi-x me-1"></i>Remove
                                </button>
                            </div>
                        </div>
                        <div class="form-text">
                            <i class="bi bi-info-circle me-1"></i>
                            Attach a purchase order, payment receipt, or authorization letter.
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success px-4">
                            <i class="bi bi-cart-check me-1"></i>Submit Purchase Request
                        </button>
                        <a href="<?= BASE_URL ?>/user/books.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Back to Books
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- How it works -->
        <div class="card mt-3 border-0" style="background:#f8fafc;">
            <div class="card-body">
                <h6 class="fw-600 mb-3"><i class="bi bi-info-circle me-2 text-success"></i>How Purchase Requests Work</h6>
                <div class="row g-3 text-center">
                    <div class="col-sm-3">
                        <div class="step-circle" style="background:#10b981;">1</div>
                        <p class="small text-muted mt-2 mb-0">Select book & quantity</p>
                    </div>
                    <div class="col-sm-3">
                        <div class="step-circle" style="background:#10b981;">2</div>
                        <p class="small text-muted mt-2 mb-0">Admin reviews your request</p>
                    </div>
                    <div class="col-sm-3">
                        <div class="step-circle" style="background:#10b981;">3</div>
                        <p class="small text-muted mt-2 mb-0">You receive approval & payment details</p>
                    </div>
                    <div class="col-sm-3">
                        <div class="step-circle" style="background:#10b981;">4</div>
                        <p class="small text-muted mt-2 mb-0">Complete payment & collect book</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
(function () {
    const area      = document.getElementById('purchaseUploadArea');
    const input     = document.getElementById('purchaseFileInput');
    const ph        = document.getElementById('purchasePlaceholder');
    const prev      = document.getElementById('purchasePreview');
    const nameEl    = document.getElementById('purchaseFileName');
    const sizeEl    = document.getElementById('purchaseFileSize');
    const removeBtn = document.getElementById('purchaseRemoveFile');

    area?.addEventListener('click', e => {
        if (!removeBtn?.contains(e.target)) input.click();
    });

    input?.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const f = this.files[0];
            if (f.size > 5 * 1024 * 1024) { alert('Max 5 MB.'); this.value = ''; return; }
            nameEl.textContent = f.name;
            sizeEl.textContent = (f.size / 1024).toFixed(1) + ' KB';
            ph.classList.add('d-none');
            prev.classList.remove('d-none');
        }
    });

    removeBtn?.addEventListener('click', e => {
        e.stopPropagation();
        input.value = '';
        ph.classList.remove('d-none');
        prev.classList.add('d-none');
    });

    area?.addEventListener('dragover',  e => { e.preventDefault(); area.classList.add('drag-over'); });
    area?.addEventListener('dragleave', () => area.classList.remove('drag-over'));
    area?.addEventListener('drop', function (e) {
        e.preventDefault(); area.classList.remove('drag-over');
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            input.dispatchEvent(new Event('change'));
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
