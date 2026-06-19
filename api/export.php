<?php
/**
 * AccessForm — Export API
 * GET /api/export.php?id=SURVEY_ID&format=csv|print
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role('creator');

$db  = getDB();
$uid = current_user()['id'];
$sid = (int)($_GET['id']     ?? 0);
$fmt = trim($_GET['format']  ?? 'csv');

// Verify ownership
$survey = $db->prepare('SELECT * FROM surveys WHERE id=? AND creator_id=?');
$survey->execute([$sid, $uid]);
$survey = $survey->fetch();
if (!$survey) { http_response_code(403); die('Forbidden'); }

$questions = $db->prepare('SELECT * FROM questions WHERE survey_id=? ORDER BY order_index');
$questions->execute([$sid]);
$questions = $questions->fetchAll();

$responses = $db->prepare(
    'SELECT r.id, r.response_method, r.submitted_at FROM responses r WHERE r.survey_id=? ORDER BY r.submitted_at DESC'
);
$responses->execute([$sid]);
$responses = $responses->fetchAll();

// Build answer map: [response_id][question_id] => answer_text
$answerMap = [];
if (!empty($responses)) {
    $rids  = array_column($responses, 'id');
    $ph    = implode(',', array_fill(0, count($rids), '?'));
    $aRows = $db->prepare("SELECT response_id, question_id, answer_text FROM answers WHERE response_id IN ($ph)");
    $aRows->execute($rids);
    foreach ($aRows->fetchAll() as $a) {
        $answerMap[$a['response_id']][$a['question_id']] = $a['answer_text'];
    }
}

/* ── CSV Export ─────────────────────────────────────── */
if ($fmt === 'csv') {
    $filename = 'accessform_' . preg_replace('/[^a-z0-9]+/i', '_', $survey['title']) . '_' . date('Ymd') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    // BOM for Excel UTF-8
    fputs($out, "\xEF\xBB\xBF");

    // Header row
    $header = ['Response ID', 'Method', 'Submitted At'];
    foreach ($questions as $q) $header[] = $q['label'];
    fputcsv($out, $header);

    // Data rows
    foreach ($responses as $r) {
        $row = [$r['id'], ucfirst($r['response_method']), $r['submitted_at']];
        foreach ($questions as $q) {
            $row[] = $answerMap[$r['id']][$q['id']] ?? '';
        }
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

/* ── Print / PDF ─────────────────────────────────────── */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Export — <?= htmlspecialchars($survey['title']) ?></title>
  <style>
    body { font-family: Arial, sans-serif; font-size: 13px; color: #111; padding: 2rem; }
    h1   { font-size: 1.4rem; margin-bottom: .25rem; }
    p    { color: #555; margin-bottom: 1.5rem; }
    table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
    th   { background: #f0f0f0; padding: .5rem .75rem; text-align: left; font-size: .8rem; text-transform: uppercase; border: 1px solid #ccc; }
    td   { padding: .5rem .75rem; border: 1px solid #ddd; font-size: .85rem; }
    tr:nth-child(even) { background: #fafafa; }
    @media print { body { padding: 0; } }
  </style>
</head>
<body onload="window.print()">
  <h1><?= htmlspecialchars($survey['title']) ?> — Responses</h1>
  <p>Exported on <?= date('d M Y, H:i') ?> · <?= count($responses) ?> response(s)</p>
  <table aria-label="Survey responses export">
    <thead>
      <tr>
        <th scope="col">#</th>
        <th scope="col">Method</th>
        <th scope="col">Date</th>
        <?php foreach ($questions as $q): ?>
        <th scope="col"><?= htmlspecialchars($q['label']) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($responses as $i => $r): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= ucfirst($r['response_method']) ?></td>
        <td><?= date('d M Y', strtotime($r['submitted_at'])) ?></td>
        <?php foreach ($questions as $q): ?>
        <td><?= htmlspecialchars($answerMap[$r['id']][$q['id']] ?? '—') ?></td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($responses)): ?>
      <tr><td colspan="<?= 3+count($questions) ?>" style="text-align:center;color:#888;padding:1.5rem">No responses yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>
