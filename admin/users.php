<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

$db = getDB();
$message = '';

// Toggle active status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $uid = (int)$_POST['user_id'];
        if ($uid !== (int)current_user()['id']) {
            $stmt = $db->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?');
            $stmt->execute([$uid]);
            $message = 'User status updated.';
        }
    }
}

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $uid = (int)$_POST['user_id'];
        if ($uid !== (int)current_user()['id']) {
            $db->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
            $message = 'User deleted successfully.';
        }
    }
}

// Role filter
$roleFilter = $_GET['role'] ?? '';
$searchQ    = trim($_GET['q'] ?? '');
$where = 'WHERE 1=1';
$params = [];
if ($roleFilter) { $where .= ' AND role = ?'; $params[] = $roleFilter; }
if ($searchQ)    { $where .= ' AND (name LIKE ? OR email LIKE ?)'; $params[] = "%$searchQ%"; $params[] = "%$searchQ%"; }

$users = $db->prepare("SELECT * FROM users $where ORDER BY created_at DESC");
$users->execute($params);
$users = $users->fetchAll();

$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-layout">
  <nav class="sidebar" aria-label="Admin navigation">
    <p class="sidebar-section">Admin Panel</p>
    <a href="/accessform/admin/dashboard.php" class="sidebar-link"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-gauge"></i></span><span>Dashboard</span></a>
    <a href="/accessform/admin/users.php"     class="sidebar-link active"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-users"></i></span><span>Users</span></a>
    <a href="/accessform/admin/surveys.php"   class="sidebar-link"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-file-lines"></i></span><span>All Surveys</span></a>
    <hr class="divider">
    <a href="/accessform/auth/logout.php" class="sidebar-link" style="color:var(--clr-error)"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-right-from-bracket"></i></span><span>Sign Out</span></a>
  </nav>

  <main id="main-content" class="main-content">
    <div class="page-header">
      <h1>Manage Users</h1>
      <p>View, search, and manage all AccessForm user accounts.</p>
    </div>

    <?php if ($message): ?>
    <div role="status" aria-live="polite"
         style="background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.3);border-radius:var(--radius-sm);padding:.75rem 1rem;margin-bottom:1.5rem;color:#86efac;display:flex;gap:.5rem;align-items:center;">
      <i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <form method="GET" class="flex gap" style="margin-bottom:1.5rem;flex-wrap:wrap;" role="search" aria-label="Filter users">
      <div style="flex:1;min-width:200px;">
        <label class="sr-only" for="q">Search users</label>
        <input class="form-control" type="search" id="q" name="q"
               placeholder="Search name or email…" value="<?= htmlspecialchars($searchQ) ?>"
               aria-label="Search users by name or email">
      </div>
      <div>
        <label class="sr-only" for="role-filter">Filter by role</label>
        <select class="form-control" id="role-filter" name="role" aria-label="Filter by role" style="width:auto">
          <option value="">All Roles</option>
          <option value="admin"      <?= $roleFilter==='admin'?'selected':'' ?>>Admin</option>
          <option value="creator"    <?= $roleFilter==='creator'?'selected':'' ?>>Creator</option>
          <option value="respondent" <?= $roleFilter==='respondent'?'selected':'' ?>>Respondent</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search
      </button>
      <?php if ($roleFilter || $searchQ): ?>
      <a href="/accessform/admin/users.php" class="btn btn-secondary btn-sm">Clear</a>
      <?php endif; ?>
    </form>

    <div class="table-wrap">
      <table aria-label="Users list" aria-rowcount="<?= count($users) ?>">
        <thead>
          <tr>
            <th scope="col">Name</th>
            <th scope="col">Email</th>
            <th scope="col">Role</th>
            <th scope="col">Status</th>
            <th scope="col">Joined</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
            <td>
              <?php if ($u['is_active']): ?>
                <span class="badge badge-active">Active</span>
              <?php else: ?>
                <span class="badge badge-closed">Suspended</span>
              <?php endif; ?>
            </td>
            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['id'] !== (int)current_user()['id']): ?>
              <form method="POST" style="display:inline" aria-label="Toggle user <?= htmlspecialchars($u['name']) ?>">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" name="toggle_user" class="btn btn-secondary btn-sm"
                        aria-label="<?= $u['is_active']?'Suspend':'Activate' ?> <?= htmlspecialchars($u['name']) ?>">
                  <?= $u['is_active'] ? '<i class="fa-solid fa-ban" aria-hidden="true"></i> Suspend' : '<i class="fa-solid fa-circle-play" aria-hidden="true"></i> Activate' ?>
                </button>
              </form>
              <form method="POST" style="display:inline" aria-label="Delete user <?= htmlspecialchars($u['name']) ?>"
                    onsubmit="return confirm('Delete <?= htmlspecialchars($u['name']) ?>? This cannot be undone.')">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" name="delete_user" class="btn btn-danger btn-sm"
                        aria-label="Delete <?= htmlspecialchars($u['name']) ?>">
                  <i class="fa-solid fa-trash" aria-hidden="true"></i>
                </button>
              </form>
              <?php else: ?>
              <span class="text-muted text-sm">You</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($users)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--txt-muted);padding:2rem">No users found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
