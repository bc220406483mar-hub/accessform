<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role('creator');

$db  = getDB();
$uid = current_user()['id'];

// Delete survey
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_survey'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $db->prepare('DELETE FROM surveys WHERE id=? AND creator_id=?')
           ->execute([(int)$_POST['survey_id'], $uid]);
    }
}

// Toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $sid = (int)$_POST['survey_id'];
        $cur = $db->prepare('SELECT status FROM surveys WHERE id=? AND creator_id=?');
        $cur->execute([$sid, $uid]);
        $cur = $cur->fetchColumn();
        $map = ['draft'=>'active','active'=>'closed','closed'=>'draft'];
        if ($cur) $db->prepare('UPDATE surveys SET status=? WHERE id=?')->execute([$map[$cur],$sid]);
    }
}

$surveys = $db->prepare(
    'SELECT s.*, (SELECT COUNT(*) FROM responses r WHERE r.survey_id=s.id) AS resp_count
     FROM surveys s WHERE s.creator_id=? ORDER BY s.created_at DESC'
);
$surveys->execute([$uid]);
$surveys = $surveys->fetchAll();

$pageTitle = 'My Surveys';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="dashboard-layout">
  <nav class="sidebar" aria-label="Creator navigation">
    <p class="sidebar-section">Creator Panel</p>
    <a href="/accessform/creator/dashboard.php"  class="sidebar-link active"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-house"></i></span><span>My Surveys</span></a>
    <a href="/accessform/creator/builder.php"    class="sidebar-link"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-plus"></i></span><span>New Survey</span></a>
    <hr class="divider">
    <a href="/accessform/auth/logout.php" class="sidebar-link" style="color:var(--clr-error)"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-right-from-bracket"></i></span><span>Sign Out</span></a>
  </nav>

  <main id="main-content" class="main-content">
    <div class="page-header flex-between">
      <div>
        <h1>My Surveys</h1>
        <p>Manage and distribute your accessible surveys.</p>
      </div>
      <a href="/accessform/creator/builder.php" class="btn btn-primary">
        <i class="fa-solid fa-plus" aria-hidden="true"></i> New Survey
      </a>
    </div>

    <?php if (empty($surveys)): ?>
    <div class="card text-center" style="padding:3rem;">
      <div style="font-size:3rem;margin-bottom:1rem;" aria-hidden="true">📋</div>
      <h2 style="font-size:1.25rem;margin-bottom:.5rem">No surveys yet</h2>
      <p style="margin-bottom:1.5rem">Create your first accessible survey with our drag-and-drop builder.</p>
      <a href="/accessform/creator/builder.php" class="btn btn-primary">
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Build Your First Survey
      </a>
    </div>
    <?php else: ?>
    <div class="grid-2">
      <?php foreach ($surveys as $sv): ?>
      <article class="card" aria-labelledby="sv-title-<?= $sv['id'] ?>">
        <div class="flex-between mb-lg" style="align-items:flex-start">
          <div>
            <h2 id="sv-title-<?= $sv['id'] ?>" style="font-size:1.05rem;margin-bottom:.3rem">
              <?= htmlspecialchars($sv['title']) ?>
            </h2>
            <span class="badge badge-<?= $sv['status'] ?>"><?= ucfirst($sv['status']) ?></span>
          </div>
          <div style="text-align:right;font-size:.8rem;color:var(--txt-muted)">
            <?= date('d M Y', strtotime($sv['created_at'])) ?>
          </div>
        </div>

        <?php if ($sv['description']): ?>
        <p style="font-size:.875rem;margin-bottom:1rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
          <?= htmlspecialchars($sv['description']) ?>
        </p>
        <?php endif; ?>

        <div style="display:flex;gap:1.5rem;margin-bottom:1rem;font-size:.85rem;color:var(--txt-secondary)">
          <span><i class="fa-solid fa-inbox" aria-hidden="true"></i>
            <strong><?= $sv['resp_count'] ?></strong> responses
          </span>
          <?php if ($sv['share_token']): ?>
          <span><i class="fa-solid fa-link" aria-hidden="true"></i> Shareable</span>
          <?php endif; ?>
        </div>

        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
          <a href="/accessform/creator/builder.php?id=<?= $sv['id'] ?>"
             class="btn btn-secondary btn-sm"
             aria-label="Edit survey <?= htmlspecialchars($sv['title']) ?>">
            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
          </a>
          <a href="/accessform/creator/analytics.php?id=<?= $sv['id'] ?>"
             class="btn btn-secondary btn-sm"
             aria-label="Analytics for <?= htmlspecialchars($sv['title']) ?>">
            <i class="fa-solid fa-chart-bar" aria-hidden="true"></i> Analytics
          </a>
          <a href="/accessform/respondent/form.php?id=<?= $sv['id'] ?>"
             target="_blank" class="btn btn-secondary btn-sm"
             aria-label="Preview <?= htmlspecialchars($sv['title']) ?>">
            <i class="fa-solid fa-eye" aria-hidden="true"></i> Preview
          </a>

          <form method="POST" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="survey_id"  value="<?= $sv['id'] ?>">
            <button name="toggle_status" class="btn btn-secondary btn-sm"
                    aria-label="Toggle status of <?= htmlspecialchars($sv['title']) ?>">
              <i class="fa-solid fa-rotate" aria-hidden="true"></i>
              <?= $sv['status']==='draft'?'Publish':($sv['status']==='active'?'Close':'Reopen') ?>
            </button>
          </form>

          <form method="POST" style="display:inline"
                onsubmit="return confirm('Delete this survey and all responses?')">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="survey_id"  value="<?= $sv['id'] ?>">
            <button name="delete_survey" class="btn btn-danger btn-sm"
                    aria-label="Delete <?= htmlspecialchars($sv['title']) ?>">
              <i class="fa-solid fa-trash" aria-hidden="true"></i>
            </button>
          </form>
        </div>

        <?php if ($sv['share_token']): ?>
        <div style="margin-top:1rem;background:var(--bg-root);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.5rem .75rem;display:flex;gap:.5rem;align-items:center;">
          <code style="flex:1;font-size:.75rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <?php echo 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/accessform/respondent/form.php?token=' . $sv['share_token']; ?>
          </code>
          <button class="btn btn-secondary btn-sm"
                  onclick="navigator.clipboard.writeText(this.previousElementSibling.textContent.trim());showToast('Link copied!','success')"
                  aria-label="Copy survey link">
            <i class="fa-solid fa-copy" aria-hidden="true"></i>
          </button>
        </div>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
