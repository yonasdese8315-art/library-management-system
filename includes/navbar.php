<?php
$user        = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
$isAdminArea = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;

// Count pending borrow requests for admin badge
$pendingRequests = 0;
if ($isAdminArea) {
    try {
        $db = getDB();
        $pendingRequests = (int)$db->query("SELECT COUNT(*) FROM borrow_requests WHERE status='pending'")->fetchColumn();
    } catch (Exception $e) { $pendingRequests = 0; }
}
?>
<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-book-half"></i></div>
        <div class="brand-text">
            <span class="brand-name">LibraryMS</span>
            <span class="brand-sub"><?= $isAdminArea ? 'Admin Panel' : 'User Portal' ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($isAdminArea): ?>
            <!-- ── ADMIN NAVIGATION ── -->
            <div class="nav-section-label">Admin Menu</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/dashboard.php">
                        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'borrow_requests.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/borrow_requests.php">
                        <i class="bi bi-inbox"></i>
                        <span>Borrow Requests</span>
                        <?php if ($pendingRequests > 0): ?>
                            <span class="badge bg-danger ms-auto"><?= $pendingRequests ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'purchase_requests.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/purchase_requests.php">
                        <i class="bi bi-cart-check"></i>
                        <span>Purchase Requests</span>
                        <?php
                        try {
                            $pendingPurchases = (int)$db->query("SELECT COUNT(*) FROM purchase_requests WHERE status='pending'")->fetchColumn();
                            if ($pendingPurchases > 0) echo '<span class="badge bg-warning text-dark ms-auto">'.$pendingPurchases.'</span>';
                        } catch (Exception $e) {}
                        ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/users.php">
                        <i class="bi bi-people-fill"></i><span>Manage Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'books.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/books.php">
                        <i class="bi bi-journals"></i><span>Manage Books</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'fines.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/fines.php">
                        <i class="bi bi-cash-coin"></i><span>Fine Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/reports.php">
                        <i class="bi bi-bar-chart-line"></i><span>Reports</span>
                    </a>
                </li>
            </ul>

        <?php else: ?>
            <!-- ── USER NAVIGATION ── -->
            <div class="nav-section-label">Library</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'books.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/user/books.php">
                        <i class="bi bi-journals"></i><span>Browse Books</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'available_books.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/user/available_books.php">
                        <i class="bi bi-book-half"></i><span>Available Books</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'borrow_request.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/user/borrow_request.php">
                        <i class="bi bi-send"></i><span>Request a Book</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'my_requests.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/user/my_requests.php">
                        <i class="bi bi-clock-history"></i><span>My Borrow Requests</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'buy_book.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/user/buy_book.php">
                        <i class="bi bi-cart"></i><span>Buy a Book</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'my_purchases.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/user/my_purchases.php">
                        <i class="bi bi-bag-check"></i><span>My Purchases</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label mt-3">Management</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'my_books.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/user/my_books.php">
                        <i class="bi bi-bookmark-check"></i><span>Issue / Return</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/user/profile.php">
                        <i class="bi bi-person-circle"></i><span>My Profile</span>
                    </a>
                </li>
            </ul>

            <?php if (isAdmin()): ?>
                <div class="nav-section-label mt-3">Admin</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">
                            <i class="bi bi-shield-check"></i><span>Admin Panel</span>
                        </a>
                    </li>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
        <div class="user-details">
            <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
            <span class="user-role badge"><?= ucfirst($user['role']) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="btn-logout" title="Logout">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</div>

<!-- Main Content Wrapper -->
<div class="main-content" id="mainContent">
    <nav class="top-navbar">
        <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
        <div class="page-title">
            <h5><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h5>
        </div>
        <div class="navbar-actions">
            <?php if ($isAdminArea && $pendingRequests > 0): ?>
                <a href="<?= BASE_URL ?>/admin/borrow_requests.php"
                   class="btn btn-sm btn-danger me-2 position-relative">
                    <i class="bi bi-inbox me-1"></i><?= $pendingRequests ?> Pending
                </a>
            <?php endif; ?>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($user['name']) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text text-muted small"><?= htmlspecialchars($user['email']) ?></span></li>
                    <li><span class="dropdown-item-text text-muted small">Role: <?= ucfirst($user['role']) ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/user/profile.php">
                        <i class="bi bi-person me-2"></i>Profile
                    </a></li>
                    <?php if (isAdmin()): ?>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/dashboard.php">
                        <i class="bi bi-shield-check me-2"></i>Admin Panel
                    </a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="content-wrapper">
        <?php if ($s = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($s) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($e = getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($e) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($i = getFlash('info')): ?>
            <div class="alert alert-info alert-dismissible fade show">
                <i class="bi bi-info-circle me-2"></i><?= htmlspecialchars($i) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
