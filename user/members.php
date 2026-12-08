<?php
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../models/Member.php';

$pageTitle   = 'Members';
$memberModel = new Member();

$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;
$search  = trim($_GET['search'] ?? '');
$status  = trim($_GET['status'] ?? '');

$members      = $memberModel->getAll($search, $status, $perPage, $offset);
$totalMembers = $memberModel->countAll($search, $status);
$totalPages   = (int)ceil($totalMembers / $perPage);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Toolbar -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
        <div class="search-bar flex-grow-1" style="max-width:320px;">
            <i class="bi bi-search"></i>
            <input type="text" name="search" class="form-control live-search"
                   placeholder="Search name, email, member ID…"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="status" class="form-select" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="active"    <?= $status === 'active'    ? 'selected' : '' ?>>Active</option>
            <option value="inactive"  <?= $status === 'inactive'  ? 'selected' : '' ?>>Inactive</option>
            <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
        </select>
        <?php if ($search || $status): ?>
            <a href="<?= BASE_URL ?>/user/members.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle me-1"></i>Clear
            </a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMemberModal">
        <i class="bi bi-person-plus me-1"></i>Add Member
    </button>
</div>

<p class="text-muted small mb-3">
    Showing <?= min($offset + 1, max($totalMembers, 1)) ?>–<?= min($offset + $perPage, $totalMembers) ?>
    of <?= $totalMembers ?> members
</p>

<!-- Members Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Member ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>Membership End</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($members)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>
                                No members found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-light text-dark border fw-600">
                                        <?= htmlspecialchars($member['member_id']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="user-avatar" style="width:32px;height:32px;font-size:.75rem;flex-shrink:0;">
                                            <?= strtoupper(substr($member['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="fw-600"><?= htmlspecialchars($member['name']) ?></div>
                                            <div class="text-muted small"><?= ucfirst($member['gender'] ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($member['email'] ?? '—') ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($member['phone'] ?? '—') ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border text-capitalize">
                                        <?= htmlspecialchars($member['membership_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php $isExpired = $member['membership_end'] < date('Y-m-d'); ?>
                                    <span class="<?= $isExpired ? 'text-danger fw-600' : 'text-muted' ?> small">
                                        <?= date('M d, Y', strtotime($member['membership_end'])) ?>
                                        <?= $isExpired ? ' <span class="badge bg-danger ms-1">Expired</span>' : '' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-status badge-<?= $member['status'] ?>">
                                        <?= ucfirst($member['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-icon btn-outline-primary btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#editMemberModal"
                                                data-bs-member='<?= htmlspecialchars(json_encode($member), ENT_QUOTES) ?>'
                                                title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <?php if (isAdmin()): ?>
                                            <a href="<?= BASE_URL ?>/actions/delete_member.php?id=<?= $member['id'] ?>"
                                               class="btn btn-icon btn-outline-danger btn-sm"
                                               data-confirm="Delete member &quot;<?= htmlspecialchars($member['name']) ?>&quot;? This cannot be undone."
                                               title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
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
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul></nav>
        </div>
    <?php endif; ?>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/actions/add_member.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus me-2 text-primary"></i>Register New Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="Full name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="email@example.com">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" placeholder="Phone number">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Select</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Full address"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Membership Type</label>
                            <select name="membership_type" class="form-select">
                                <option value="student">Student</option>
                                <option value="faculty">Faculty</option>
                                <option value="public">Public</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" name="membership_start" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="date" name="membership_end" class="form-control" required value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-person-check me-1"></i>Register Member
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Member Modal -->
<div class="modal fade" id="editMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/actions/edit_member.php" method="POST">
                <input type="hidden" name="id" id="editMemberId">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2 text-primary"></i>Edit Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editMemberName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="editMemberEmail" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" id="editMemberPhone" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gender</label>
                            <select name="gender" id="editMemberGender" class="form-select">
                                <option value="">Select</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" id="editMemberDob" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" id="editMemberAddress" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Membership Type</label>
                            <select name="membership_type" id="editMemberType" class="form-select">
                                <option value="student">Student</option>
                                <option value="faculty">Faculty</option>
                                <option value="public">Public</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" name="membership_start" id="editMemberStart" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="date" name="membership_end" id="editMemberEnd" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" id="editMemberStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('editMemberModal')?.addEventListener('show.bs.modal', function (e) {
    const m = JSON.parse(e.relatedTarget.dataset.bsMember);
    document.getElementById('editMemberId').value      = m.id;
    document.getElementById('editMemberName').value    = m.name;
    document.getElementById('editMemberEmail').value   = m.email   || '';
    document.getElementById('editMemberPhone').value   = m.phone   || '';
    document.getElementById('editMemberGender').value  = m.gender  || '';
    document.getElementById('editMemberDob').value     = m.date_of_birth || '';
    document.getElementById('editMemberAddress').value = m.address || '';
    document.getElementById('editMemberType').value    = m.membership_type;
    document.getElementById('editMemberStart').value   = m.membership_start;
    document.getElementById('editMemberEnd').value     = m.membership_end;
    document.getElementById('editMemberStatus').value  = m.status;
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
