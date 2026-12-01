<?php
/**
 * Admin User Management (admin/users.php)
 *
 * Protected by requireAdmin(). Search users, filter by role,
 * change role (member/mentor/admin), activate/deactivate, or delete.
 */

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

requireAdmin();

$pdo     = get_db();
$adminId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action   = postValue('action');
    $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

    if (!$targetId) {
        setFlash('danger', 'Invalid user selected.');
        redirect('/admin/users.php');
    }

    if ($targetId === $adminId) {
        setFlash('warning', 'For safety, you cannot change your own role, deactivate, or delete your own admin account.');
        redirect('/admin/users.php');
    }

    if ($action === 'change_role') {
        $newRole = postValue('role');
        if (in_array($newRole, ['member', 'mentor', 'admin'], true)) {
            $pdo->prepare('UPDATE users SET role = :role, updated_at = CURRENT_TIMESTAMP WHERE id = :id')
                ->execute([':role' => $newRole, ':id' => $targetId]);
            logActivity($pdo, $adminId, 'admin', 'ADMIN_USER_ROLE', 'Changed user #' . $targetId . ' role to ' . $newRole);
            setFlash('success', 'User role updated to "' . $newRole . '".');
        }
    } elseif ($action === 'toggle_active') {
        $makeActive = postValue('is_active') === '1';
        $pdo->prepare('UPDATE users SET is_active = :act, updated_at = CURRENT_TIMESTAMP WHERE id = :id')
            ->execute([':act' => $makeActive ? 'true' : 'false', ':id' => $targetId]);
        logActivity($pdo, $adminId, 'admin', 'ADMIN_USER_STATUS', 'User #' . $targetId . ($makeActive ? ' activated' : ' deactivated'));
        setFlash('info', $makeActive ? 'User account activated.' : 'User account deactivated.');
    } elseif ($action === 'delete_user') {
        $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $targetId]);
        logActivity($pdo, $adminId, 'admin', 'ADMIN_USER_DELETE', 'Deleted user #' . $targetId);
        setFlash('info', 'User account permanently deleted.');
    }

    redirect('/admin/users.php');
}

$search     = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$roleFilter = isset($_GET['role']) && in_array($_GET['role'], ['all', 'member', 'mentor', 'admin'], true) ? $_GET['role'] : 'all';

$where  = ['1=1'];
$params = [];
if ($roleFilter !== 'all') {
    $where[]         = 'u.role = :role';
    $params[':role'] = $roleFilter;
}
if ($search !== '') {
    $where[]      = '(u.full_name ILIKE :q OR u.email ILIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$stmt = $pdo->prepare(
    'SELECT u.id, u.full_name, u.email, u.role, u.is_active, u.last_login, u.created_at,
            mp.experience_level, mp.profile_picture
     FROM users u
     LEFT JOIN member_profiles mp ON mp.user_id = u.id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY u.created_at DESC'
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle   = 'Manage Users – Admin';
$basePath    = '/';
$activeAdmin = 'users';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="dg-section dg-section-grey py-4">
    <div class="container">
        <div class="mb-3">
            <div class="dg-section-eyebrow mb-0">Administrative Panel</div>
            <h1 class="h3 mb-0">User Management (<?= count($users) ?>)</h1>
        </div>

        <?php require __DIR__ . '/_nav.php'; ?>
        <?= renderFlash() ?>

        <div class="dg-card p-3 mb-4">
            <form method="GET" action="/admin/users.php" class="row g-2 align-items-center">
                <div class="col-md-6">
                    <input type="search" name="q" class="form-control form-control-sm" value="<?= e($search) ?>"
                           placeholder="Search by full name or email...">
                </div>
                <div class="col-md-4">
                    <select name="role" class="form-select form-select-sm">
                        <option value="all">All Roles</option>
                        <option value="member" <?= $roleFilter === 'member' ? 'selected' : '' ?>>Members</option>
                        <option value="mentor" <?= $roleFilter === 'mentor' ? 'selected' : '' ?>>Mentors</option>
                        <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admins</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-charcoal">Filter</button>
                </div>
            </form>
        </div>

        <div class="dg-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Member</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Joined</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <?php $uid = (int) $u['id']; $isSelf = ($uid === $adminId); ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= e(avatarUrl($u['profile_picture'] ?? null)) ?>" alt="" class="dg-avatar-sm">
                                        <div>
                                            <a href="/profile.php?id=<?= $uid ?>" class="fw-semibold text-dark"><?= e($u['full_name']) ?></a>
                                            <div class="text-muted" style="font-size: 0.78rem;"><?= e($u['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($isSelf): ?>
                                        <span class="badge dg-badge-brand text-uppercase">Admin (You)</span>
                                    <?php else: ?>
                                        <form method="POST" action="/admin/users.php" class="d-inline-flex gap-1 align-items-center">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="change_role">
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <select name="role" class="form-select form-select-sm py-0" style="width: auto;">
                                                <?php foreach (['member', 'mentor', 'admin'] as $rOpt): ?>
                                                    <option value="<?= $rOpt ?>" <?= $u['role'] === $rOpt ? 'selected' : '' ?>><?= ucfirst($rOpt) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline-dark py-0 px-2">Save</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $u['is_active'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                        <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td><?= !empty($u['last_login']) ? e(formatDate($u['last_login'], 'M j, Y g:i A')) : '<span class="text-muted">Never</span>' ?></td>
                                <td><?= e(formatDate($u['created_at'])) ?></td>
                                <td class="text-end">
                                    <?php if (!$isSelf): ?>
                                        <form method="POST" action="/admin/users.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <input type="hidden" name="is_active" value="<?= $u['is_active'] ? '0' : '1' ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                                <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <form method="POST" action="/admin/users.php" class="d-inline" onsubmit="return confirm('Permanently delete this user?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
