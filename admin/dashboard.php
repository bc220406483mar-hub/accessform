<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

$db = getDB();
$totalUsers    = $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalSurveys  = $db->query('SELECT COUNT(*) FROM surveys')->fetchColumn();
$activeSurveys = $db->query("SELECT COUNT(*) FROM surveys WHERE status='active'")->fetchColumn();
$totalResponses= $db->query('SELECT COUNT(*) FROM responses')->fetchColumn();

$recentSurveys = $db->query(
    'SELECT s.id, s.title, s.status, s.created_at, u.name AS creator
     FROM surveys s JOIN users u ON s.creator_id=u.id
     ORDER BY s.created_at DESC LIMIT 6'
)->fetchAll();

$recentUsers = $db->query(
    'SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
  <!-- Sidebar -->
  <nav class="sidebar" aria-label="Admin navigation">
    <p class="sidebar-section">Admin Panel</p>
    <a href="/accessform/admin/dashboard.php" class="sidebar-link active">
      <span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-gauge"></i></span>
      <span class="sidebar-label">Dashboard</span>
    </a>
    <a href="/accessform/admin/users.php" class="sidebar-link">
      <span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
      <span class="sidebar-label">Users</span>
    </a>
    <a href="/accessform/admin/surveys.php" class="sidebar-link">
      <span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-file-lines"></i></span>
      <span class="sidebar-label">All Surveys</span>
    </a>
    <hr class="divider">
    <a href="/accessform/auth/logout.php" class="sidebar-link" style="color:var(--clr-error)">
      <span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-right-from-bracket"></i></span>
      <span class="sidebar-label">Sign Out</span>
    </a>
  </nav>

  <!-- Main -->
  <main id="main-content" class="main-content">
    <div class="page-header">
      <h1>Admin Dashboard</h1>
      <p>Welcome back, <?= htmlspecialchars(current_user()['name']) ?>. Here's your platform overview.</p>
    </div>

    <!-- Stats -->
    <div class="grid-4" role="list" aria-label="Platform statistics">
      <?php
      $stats = [
        ['fa-users','rgba(99,102,241,.15)','#818cf8',$totalUsers,'Total Users'],
        ['fa-file-lines','rgba(139,92,246,.15)','#a78bfa',$totalSurveys,'Total Surveys'],
        ['fa-circle-play','rgba(34,197,94,.15)','#86efac',$activeSurveys,'Active Surveys'],
        ['fa-inbox','rgba(6,182,212,.15)','#67e8f9',$totalResponses,'Responses'],
      ];
      foreach ($stats as $s): ?>
      <div class="stat-card" role="listitem">
        <div class="stat-card__icon" style="background:<?=$s[1]?>;color:<?=$s[2]?>" aria-hidden="true">
          <i class="fa-solid <?=$s[0]?>"></i>
        </div>
        <div>
          <div class="stat-card__value"><?= number_format($s[3]) ?></div>
          <div class="stat-card__label"><?= $s[4] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Recent Surveys -->
    <section aria-labelledby="recent-surveys-h" class="mt-xl">
      <div class="flex-between mb">
        <h2 id="recent-surveys-h" style="font-size:1.2rem">Recent Surveys</h2>
        <a href="/accessform/admin/surveys.php" class="btn btn-secondary btn-sm">View All</a>
      </div>
      <div class="table-wrap">
        <table aria-label="Recent surveys">
          <thead>
            <tr>
              <th scope="col">Title</th>
              <th scope="col">Creator</th>
              <th scope="col">Status</th>
              <th scope="col">Created</th>
              <th scope="col">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentSurveys as $sv): ?>
            <tr>
              <td><?= htmlspecialchars($sv['title']) ?></td>
              <td><?= htmlspecialchars($sv['creator']) ?></td>
              <td><span class="badge badge-<?= $sv['status'] ?>"><?= ucfirst($sv['status']) ?></span></td>
              <td><?= date('d M Y', strtotime($sv['created_at'])) ?></td>
              <td>
                <a href="/accessform/respondent/form.php?token=<?= $sv['id'] ?>"
                   class="btn btn-secondary btn-sm" aria-label="View survey <?= htmlspecialchars($sv['title']) ?>">
                  <i class="fa-solid fa-eye" aria-hidden="true"></i> View
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recentSurveys)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--txt-muted);padding:2rem">No surveys yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Recent Users -->
    <section aria-labelledby="recent-users-h" class="mt-xl">
      <div class="flex-between mb">
        <h2 id="recent-users-h" style="font-size:1.2rem">Recent Users</h2>
        <a href="/accessform/admin/users.php" class="btn btn-secondary btn-sm">Manage Users</a>
      </div>
      <div class="table-wrap">
        <table aria-label="Recent users">
          <thead>
            <tr>
              <th scope="col">Name</th>
              <th scope="col">Email</th>
              <th scope="col">Role</th>
              <th scope="col">Joined</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentUsers as $u): ?>
            <tr>
              <td><?= htmlspecialchars($u['name']) ?></td>
              <td><?= htmlspecialchars($u['email']) ?></td>
              <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
              <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
