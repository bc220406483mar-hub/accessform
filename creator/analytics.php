<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role('creator');

$db  = getDB();
$uid = current_user()['id'];
$sid = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM surveys WHERE id=? AND creator_id=?');
$stmt->execute([$sid, $uid]);
$survey = $stmt->fetch();
if (!$survey) { header('Location: /accessform/creator/dashboard.php'); exit; }

$questions = $db->prepare('SELECT * FROM questions WHERE survey_id=? ORDER BY order_index')->fetchAll() ?: [];
$q_stmt = $db->prepare('SELECT * FROM questions WHERE survey_id=? ORDER BY order_index');
$q_stmt->execute([$sid]);
$questions = $q_stmt->fetchAll();

$totalResponses = $db->prepare('SELECT COUNT(*) FROM responses WHERE survey_id=?');
$totalResponses->execute([$sid]);
$totalResponses = (int)$totalResponses->fetchColumn();

$byMethod = $db->prepare("SELECT response_method, COUNT(*) AS cnt FROM responses WHERE survey_id=? GROUP BY response_method");
$byMethod->execute([$sid]);
$byMethod = $byMethod->fetchAll();

// Per-question answer stats
$qStats = [];
foreach ($questions as $q) {
    $aStmt = $db->prepare('SELECT a.answer_text FROM answers a JOIN responses r ON a.response_id=r.id WHERE a.question_id=? AND r.survey_id=?');
    $aStmt->execute([$q['id'], $sid]);
    $answers = $aStmt->fetchAll(PDO::FETCH_COLUMN);
    $qStats[$q['id']] = $answers;
}

$pageTitle = 'Analytics — ' . $survey['title'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
  <nav class="sidebar" aria-label="Creator navigation">
    <p class="sidebar-section">Creator Panel</p>
    <a href="/accessform/creator/dashboard.php" class="sidebar-link"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-house"></i></span><span>My Surveys</span></a>
    <a href="/accessform/creator/builder.php"   class="sidebar-link"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-plus"></i></span><span>New Survey</span></a>
    <hr class="divider">
    <a href="/accessform/auth/logout.php" class="sidebar-link" style="color:var(--clr-error)"><span class="sidebar-icon" aria-hidden="true"><i class="fa-solid fa-right-from-bracket"></i></span><span>Sign Out</span></a>
  </nav>

  <main id="main-content" class="main-content">
    <div class="page-header flex-between" style="flex-wrap:wrap;gap:1rem;">
      <div>
        <h1><?= htmlspecialchars($survey['title']) ?></h1>
        <p>Analytics &amp; Response Data</p>
      </div>
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        <a href="/accessform/api/export.php?id=<?=$sid?>&format=csv"   class="btn btn-secondary btn-sm"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> CSV</a>
        <a href="/accessform/api/export.php?id=<?=$sid?>&format=print" class="btn btn-secondary btn-sm" onclick="window.print();return false"><i class="fa-solid fa-print" aria-hidden="true"></i> PDF</a>
        <a href="/accessform/creator/builder.php?id=<?=$sid?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit</a>
      </div>
    </div>

    <!-- Stats Row -->
    <div class="grid-4" role="list" aria-label="Survey statistics" style="margin-bottom:2rem;">
      <div class="stat-card" role="listitem">
        <div class="stat-card__icon" style="background:rgba(99,102,241,.15);color:#818cf8" aria-hidden="true"><i class="fa-solid fa-inbox"></i></div>
        <div><div class="stat-card__value"><?= $totalResponses ?></div><div class="stat-card__label">Total Responses</div></div>
      </div>
      <?php foreach ($byMethod as $m): ?>
      <div class="stat-card" role="listitem">
        <div class="stat-card__icon" style="background:rgba(34,197,94,.15);color:#86efac" aria-hidden="true">
          <i class="fa-solid <?= $m['response_method']==='voice'?'fa-microphone':($m['response_method']==='sms'?'fa-sms':'fa-globe') ?>"></i>
        </div>
        <div><div class="stat-card__value"><?= $m['cnt'] ?></div><div class="stat-card__label"><?= ucfirst($m['response_method']) ?></div></div>
      </div>
      <?php endforeach; ?>
      <div class="stat-card" role="listitem">
        <div class="stat-card__icon" style="background:rgba(245,158,11,.15);color:#fcd34d" aria-hidden="true"><i class="fa-solid fa-list-ol"></i></div>
        <div><div class="stat-card__value"><?= count($questions) ?></div><div class="stat-card__label">Questions</div></div>
      </div>
    </div>

    <!-- Per-Question Charts -->
    <?php foreach ($questions as $idx => $q): ?>
    <?php $answers = $qStats[$q['id']]; $count = count($answers); ?>
    <section class="card mt" aria-labelledby="q-analytics-<?= $q['id'] ?>">
      <h2 id="q-analytics-<?= $q['id'] ?>" style="font-size:1rem;margin-bottom:.25rem">
        Q<?= $idx+1 ?>. <?= htmlspecialchars($q['label']) ?>
      </h2>
      <p class="text-sm text-muted" style="margin-bottom:1rem"><?= $count ?> response<?= $count!==1?'s':'' ?> · <?= ucfirst(str_replace('_',' ',$q['type'])) ?></p>

      <?php if ($q['type'] === 'multiple_choice' || $q['type'] === 'rating'): ?>
        <?php
          $opts   = $q['type']==='rating' ? ['1','2','3','4','5'] : (json_decode($q['options'],true) ?? []);
          $tally  = array_count_values($answers);
        ?>
        <!-- Chart (visual) -->
        <canvas id="chart-<?= $q['id'] ?>" height="160"
                role="img"
                aria-label="Bar chart for question: <?= htmlspecialchars($q['label']) ?>. <?= $count ?> total responses."
                style="max-height:200px;margin-bottom:1rem">
        </canvas>

        <!-- Accessible data table (WCAG 1.1.1 / 1.3.1) -->
        <details style="margin-top:.5rem">
          <summary class="btn btn-secondary btn-sm" style="cursor:pointer;list-style:none;display:inline-flex;align-items:center;gap:.4rem">
            <i class="fa-solid fa-table" aria-hidden="true"></i> View as Table
          </summary>
          <div class="table-wrap" style="margin-top:.75rem">
            <table aria-label="Response data for: <?= htmlspecialchars($q['label']) ?>">
              <thead><tr><th scope="col">Option</th><th scope="col">Count</th><th scope="col">Percentage</th></tr></thead>
              <tbody>
                <?php foreach ($opts as $opt): ?>
                <tr>
                  <td><?= htmlspecialchars($opt) ?></td>
                  <td><?= $tally[$opt] ?? 0 ?></td>
                  <td><?= $count > 0 ? round((($tally[$opt] ?? 0) / $count) * 100, 1) : 0 ?>%</td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </details>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
          var ctx = document.getElementById('chart-<?= $q['id'] ?>');
          if (ctx && window.Chart) {
            new Chart(ctx, {
              type: 'bar',
              data: {
                labels: <?= json_encode($opts) ?>,
                datasets: [{
                  label: 'Responses',
                  data: <?= json_encode(array_map(fn($o) => $tally[$o] ?? 0, $opts)) ?>,
                  backgroundColor: 'rgba(99,102,241,0.6)',
                  borderColor: 'rgba(99,102,241,1)',
                  borderWidth: 1,
                  borderRadius: 6,
                }]
              },
              options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                  y: { beginAtZero: true, ticks: { stepSize: 1, color: '#94a3b8' }, grid: { color: 'rgba(255,255,255,0.06)' } },
                  x: { ticks: { color: '#94a3b8' }, grid: { display: false } }
                }
              }
            });
          }
        });
        </script>

      <?php else: ?>
        <!-- Text responses list -->
        <?php if (empty($answers)): ?>
          <p class="text-muted text-sm">No responses yet.</p>
        <?php else: ?>
          <ul style="list-style:none;display:flex;flex-direction:column;gap:.4rem" aria-label="Text responses">
            <?php foreach (array_slice($answers, 0, 10) as $ans): ?>
            <li style="background:var(--bg-root);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.5rem .75rem;font-size:.875rem">
              <?= htmlspecialchars($ans) ?>
            </li>
            <?php endforeach; ?>
            <?php if (count($answers) > 10): ?>
            <li style="color:var(--txt-muted);font-size:.8rem">… and <?= count($answers)-10 ?> more. Export CSV for full data.</li>
            <?php endif; ?>
          </ul>
        <?php endif; ?>
      <?php endif; ?>
    </section>
    <?php endforeach; ?>

    <?php if (empty($questions)): ?>
    <div class="card text-center" style="padding:2.5rem">
      <p>This survey has no questions yet. <a href="/accessform/creator/builder.php?id=<?=$sid?>">Add questions →</a></p>
    </div>
    <?php endif; ?>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
