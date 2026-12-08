<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
require_once __DIR__ . '/../models/Book.php';

$pageTitle = 'Request a Book';
$bookModel = new Book();

// Pre-select book if passed via URL
$preselectedBookId = (int)($_GET['book_id'] ?? 0);
$preselectedBook   = $preselectedBookId ? $bookModel->findById($preselectedBookId) : null;

// Category filter for book dropdown
$filterCat  = trim($_GET['cat'] ?? '');
$categories = $bookModel->getCategories();

// Load books — filtered by category if selected
$allBooks = $bookModel->getAll('', $filterCat, 0, 0);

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

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <?php if ($preselectedBook): ?>
            <!-- Selected book preview -->
            <div class="card mb-4 border-primary">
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
                        <?php if ($preselectedBook['available_copies'] > 0): ?>
                            <span class="avail-badge available">
                                <i class="bi bi-check-circle-fill"></i>
                                <?= $preselectedBook['available_copies'] ?> / <?= $preselectedBook['total_copies'] ?> available
                            </span>
                        <?php else: ?>
                            <span class="avail-badge unavailable">
                                <i class="bi bi-x-circle-fill"></i>Currently unavailable
                            </span>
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
                <i class="bi bi-send me-2 text-primary"></i>Submit Borrow Request
            </div>
            <div class="card-body">
                <form action="<?= BASE_URL ?>/actions/submit_borrow_request.php"
                      method="POST"
                      enctype="multipart/form-data">

                    <!-- ── STEP 1: Category Filter ── -->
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

                    <!-- ── STEP 2: Book Selection ── -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Select Book <span class="text-danger">*</span>
                            <?php if ($filterCat): ?>
                                <span class="badge bg-primary-soft text-primary ms-1"><?= htmlspecialchars($filterCat) ?></span>
                            <?php endif; ?>
                        </label>
                        <select name="book_id" class="form-select" required>
                            <option value="">— Choose a book —</option>
                            <?php foreach ($allBooks as $book): ?>
                                <option value="<?= $book['id'] ?>"
                                    <?= $book['id'] == $preselectedBookId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($book['title']) ?>
                                    — <?= htmlspecialchars($book['author']) ?>
                                    <?php if (!$filterCat): ?>
                                        (<?= htmlspecialchars($book['category']) ?>)
                                    <?php endif; ?>
                                    — <?= $book['available_copies'] > 0
                                            ? '✓ '.$book['available_copies'].' available'
                                            : '✗ Unavailable' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">
                            <i class="bi bi-info-circle me-1"></i>
                            You can request unavailable books — admin will notify you when ready.
                        </div>
                    </div>

                    <!-- ── STEP 3: Note to Admin ── -->
                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Note to Admin
                            <span class="text-muted fw-400">(optional)</span>
                        </label>
                        <textarea name="note" class="form-control" rows="3"
                                  placeholder="e.g. Needed for research project, preferred pickup date, urgency…"></textarea>
                    </div>

                    <!-- ── STEP 4: Supporting Document ── -->
                    <div class="mb-4">
                        <label class="form-label fw-600">
                            Supporting Document
                            <span class="text-muted fw-400">(optional)</span>
                        </label>
                        <div class="upload-area" id="uploadArea">
                            <input type="file"
                                   name="document"
                                   id="documentInput"
                                   class="upload-input"
                                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <div class="upload-placeholder" id="uploadPlaceholder">
                                <i class="bi bi-cloud-upload fs-2 text-muted d-block mb-2"></i>
                                <p class="text-muted small mb-1">
                                    <strong>Click to upload</strong> or drag and drop
                                </p>
                                <p class="text-muted small mb-0">
                                    PDF, Word, JPG, PNG — max 5 MB
                                </p>
                            </div>
                            <div class="upload-preview d-none" id="uploadPreview">
                                <i class="bi bi-file-earmark-check fs-2 text-success d-block mb-1"></i>
                                <p class="fw-600 mb-0" id="uploadFileName"></p>
                                <p class="text-muted small mb-0" id="uploadFileSize"></p>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2" id="removeFile">
                                    <i class="bi bi-x me-1"></i>Remove
                                </button>
                            </div>
                        </div>
                        <div class="form-text">
                            <i class="bi bi-shield-check me-1 text-success"></i>
                            Attach a student ID, letter of recommendation, or any relevant document.
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send me-1"></i>Submit Request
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
                <h6 class="fw-600 mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>How it works</h6>
                <div class="row g-3">
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">1</div>
                        <p class="small text-muted mt-2 mb-0">Select a book & submit request</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">2</div>
                        <p class="small text-muted mt-2 mb-0">Admin reviews your request</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">3</div>
                        <p class="small text-muted mt-2 mb-0">You receive approval or rejection</p>
                    </div>
                    <div class="col-sm-3 text-center">
                        <div class="step-circle">4</div>
                        <p class="small text-muted mt-2 mb-0">Collect book from library</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// File upload preview
const input       = document.getElementById('documentInput');
const placeholder = document.getElementById('uploadPlaceholder');
const preview     = document.getElementById('uploadPreview');
const fileName    = document.getElementById('uploadFileName');
const fileSize    = document.getElementById('uploadFileSize');
const removeBtn   = document.getElementById('removeFile');
const uploadArea  = document.getElementById('uploadArea');

uploadArea.addEventListener('click', () => input.click());

input.addEventListener('change', function () {
    if (this.files && this.files[0]) {
        const f = this.files[0];
        if (f.size > 5 * 1024 * 1024) {
            alert('File is too large. Maximum size is 5 MB.');
            this.value = '';
            return;
        }
        fileName.textContent = f.name;
        fileSize.textContent = (f.size / 1024).toFixed(1) + ' KB';
        placeholder.classList.add('d-none');
        preview.classList.remove('d-none');
    }
});

removeBtn.addEventListener('click', function (e) {
    e.stopPropagation();
    input.value = '';
    placeholder.classList.remove('d-none');
    preview.classList.add('d-none');
});

// Drag & drop
uploadArea.addEventListener('dragover',  e => { e.preventDefault(); uploadArea.classList.add('drag-over'); });
uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('drag-over'));
uploadArea.addEventListener('drop', function (e) {
    e.preventDefault();
    uploadArea.classList.remove('drag-over');
    if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
