<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

$db = getDB();

// Toggle survey status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $sid = (int)$_POST['survey_id'];
        $map = ['draft'=>'active','active'=>'closed','closed'=>'draft'];
        $cur = $db->prepare('SELECT status FROM surveys WHERE id=?');
        $cur->execute([$sid]);
        $cur = $cur->fetchColumn();
        if ($cur) {
            $db->prepare('UPDATE surveys SET status=? WHERE id=?')->execute([$map[$cur], $sid]);
        }
    }
}
// Delete survey
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_survey'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $db->prepare('DELETE FROM surveys WHERE id=?')->execute([(int)$_POST['survey_id']]);
    }
}

$surveys = $db->query(
    'SELECT s.*, u.name AS creator,
     (SELECT COUNT(*) FROM responses r WHERE r.survey_id=s.id) AS resp_count
     FROM surveys s JOIN users u ON s.creator_id=u.id ORDER BY s.created_at DESC'
)->fetchAll();

$pageTitle = 'All Surveys';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-layout">
  <nav class="sidebar" aria-label="Admin navigation">
    <p class="sidebar-section">Admin Panel</p>
    <a href="/accessform/admin/dashboard.php" class="sidebar-link"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-gauge"></i></span><span>Dashboard</span></a>
    <a href="/accessform/admin/users.php"     class="sidebar-link"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-users"></i></span><span>Users</span></a>
    <a href="/accessform/admin/surveys.php"   class="sidebar-link active"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-file-lines"></i></span><span>All Surveys</span></a>
    <hr class="divider">
    <a href="/accessform/auth/logout.php" class="sidebar-link" style="color:var(--clr-error)"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-right-from-bracket"></i></span><span>Sign Out</span></a>
  </nav>

  <main id="main-content" class="main-content">
    <div class="page-header flex-between">
      <div>
        <h1>All Surveys</h1>
        <p>Monitor and manage every survey on the platform.</p>
      </div>
    </div>

    <div class="table-wrap">
      <table aria-label="All surveys">
        <thead>
          <tr>
            <th scope="col">#</th>
            <th scope="col">Title</th>
            <th scope="col">Creator</th>
            <th scope="col">Status</th>
            <th scope="col">Responses</th>
            <th scope="col">Created</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($surveys as $sv): ?>
          <tr>
            <td style="color:var(--txt-muted)"><?= $sv['id'] ?></td>
            <td><strong><?= htmlspecialchars($sv['title']) ?></strong></td>
            <td><?= htmlspecialchars($sv['creator']) ?></td>
            <td><span class="badge badge-<?= $sv['status'] ?>"><?= ucfirst($sv['status']) ?></span></td>
            <td><?= $sv['resp_count'] ?></td>
            <td><?= date('d M Y', strtotime($sv['created_at'])) ?></td>
            <td style="display:flex;gap:.4rem;flex-wrap:wrap;">
              <!-- Cycle Status -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token"  value="<?= csrf_token() ?>">
                <input type="hidden" name="survey_id"   value="<?= $sv['id'] ?>">
                <button name="toggle_status" class="btn btn-secondary btn-sm"
                        aria-label="Toggle status for <?= htmlspecialchars($sv['title']) ?>">
                  <i class="fa-solid fa-rotate" aria-hidden="true"></i> Toggle
                </button>
              </form>
              <!-- View -->
              <a href="/accessform/respondent/form.php?id=<?= $sv['id'] ?>"
                 class="btn btn-secondary btn-sm"
                 aria-label="Preview survey <?= htmlspecialchars($sv['title']) ?>">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
              </a>
              <!-- Delete -->
              <form method="POST" style="display:inline"
                    onsubmit="return confirm('Delete this survey and all its responses?')">
                <input type="hidden" name="csrf_token"  value="<?= csrf_token() ?>">
                <input type="hidden" name="survey_id"   value="<?= $sv['id'] ?>">
                <button name="delete_survey" class="btn btn-danger btn-sm"
                        aria-label="Delete survey <?= htmlspecialchars($sv['title']) ?>">
                  <i class="fa-solid fa-trash" aria-hidden="true"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($surveys)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--txt-muted);padding:2rem">No surveys yet.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
