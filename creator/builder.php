<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role('creator');

$db  = getDB();
$uid = current_user()['id'];

// Load existing survey for editing
$surveyId = (int)($_GET['id'] ?? 0);
$survey   = null;
$questions = [];

if ($surveyId) {
    $stmt = $db->prepare('SELECT * FROM surveys WHERE id=? AND creator_id=?');
    $stmt->execute([$surveyId, $uid]);
    $survey = $stmt->fetch();
    if ($survey) {
        $qstmt = $db->prepare('SELECT * FROM questions WHERE survey_id=? ORDER BY order_index ASC');
        $qstmt->execute([$surveyId]);
        $questions = $qstmt->fetchAll();
    }
}

$pageTitle = $survey ? 'Edit Survey' : 'New Survey';
$extraCSS  = ['builder.css'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Builder Toolbar -->
<div class="builder-toolbar" role="toolbar" aria-label="Survey builder toolbar">
  <div class="builder-toolbar-title">
    <input type="text" id="survey-title-input"
           class="form-control" style="max-width:340px;display:inline-block"
           placeholder="Survey Title…"
           value="<?= htmlspecialchars($survey['title'] ?? '') ?>"
           aria-label="Survey title" required>
  </div>
  <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
    <span id="save-status" role="status" aria-live="polite"
          style="font-size:.8rem;color:var(--txt-muted)">
      <?= $survey ? 'Saved' : 'Unsaved' ?>
    </span>
    <button id="save-btn" class="btn btn-primary btn-sm" aria-label="Save survey">
      <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save
    </button>
    <?php if ($survey && $survey['status']==='draft'): ?>
    <button id="publish-btn" class="btn btn-success btn-sm" onclick="publishSurvey()">
      <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Publish
    </button>
    <?php endif; ?>
    <a href="/accessform/creator/dashboard.php" class="btn btn-secondary btn-sm">
      <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back
    </a>
  </div>
</div>

<!-- Builder 3-Col Layout -->
<div class="builder-layout" id="builder-layout">

  <!-- Col 1: Question Palette -->
  <aside class="builder-panel" aria-label="Question types palette">
    <p class="builder-panel-title">Question Types</p>
    <p class="text-sm text-muted mb" style="font-size:.78rem">Drag onto canvas or press Enter to add</p>

    <?php
    $types = [
      ['multiple_choice','fa-list-ul','rgba(99,102,241,.15)','#818cf8','Multiple Choice'],
      ['text',           'fa-align-left','rgba(139,92,246,.15)','#a78bfa','Text Input'],
      ['rating',         'fa-star','rgba(245,158,11,.15)','#fcd34d','Rating Scale'],
      ['file_upload',    'fa-upload','rgba(34,197,94,.15)','#86efac','File Upload'],
    ];
    foreach ($types as $t): ?>
    <div class="q-type-item"
         draggable="true"
         data-type="<?= $t[0] ?>"
         tabindex="0"
         role="button"
         aria-label="Add <?= $t[4] ?> question"
         onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();addQuestion('<?= $t[0] ?>')}">
      <div class="q-type-icon" style="background:<?= $t[2] ?>;color:<?= $t[3] ?>" aria-hidden="true">
        <i class="fa-solid <?= $t[1] ?>"></i>
      </div>
      <span><?= $t[4] ?></span>
    </div>
    <?php endforeach; ?>

    <hr class="divider">
    <p class="builder-panel-title">Accessibility Settings</p>

    <div class="a11y-option" style="padding:.4rem 0;border-bottom:1px solid var(--border)">
      <label class="a11y-option__label" for="acc-hc" style="font-size:.85rem">High Contrast Preview</label>
      <label class="toggle-switch">
        <input type="checkbox" id="acc-hc"
               <?= json_decode($survey['accessibility_settings']??'{}',true)['high_contrast']??false ? 'checked' : '' ?>>
        <span class="toggle-slider"></span>
      </label>
    </div>
    <div class="a11y-option" style="padding:.4rem 0;border-bottom:1px solid var(--border)">
      <label class="a11y-option__label" for="acc-dyslexia" style="font-size:.85rem">Dyslexia Font</label>
      <label class="toggle-switch">
        <input type="checkbox" id="acc-dyslexia"
               <?= json_decode($survey['accessibility_settings']??'{}',true)['dyslexia_font']??false ? 'checked' : '' ?>>
        <span class="toggle-slider"></span>
      </label>
    </div>
    <div class="a11y-option" style="padding:.4rem 0;border-bottom:1px solid var(--border)">
      <label class="a11y-option__label" for="acc-captions" style="font-size:.85rem">Enable Captions</label>
      <label class="toggle-switch">
        <input type="checkbox" id="acc-captions"
               <?= json_decode($survey['accessibility_settings']??'{}',true)['captions']??false ? 'checked' : '' ?>>
        <span class="toggle-slider"></span>
      </label>
    </div>
    <div class="a11y-option" style="padding:.4rem 0">
      <label class="a11y-option__label" for="acc-voice" style="font-size:.85rem">Voice Input</label>
      <label class="toggle-switch">
        <input type="checkbox" id="acc-voice"
               <?= json_decode($survey['accessibility_settings']??'{}',true)['voice']??false ? 'checked' : '' ?>>
        <span class="toggle-slider"></span>
      </label>
    </div>

    <!-- Survey Description -->
    <hr class="divider">
    <div class="form-group">
      <label class="form-label" for="survey-desc" style="font-size:.8rem">Description</label>
      <textarea class="form-control" id="survey-desc" rows="3"
                placeholder="Brief survey description…"
                style="font-size:.85rem"><?= htmlspecialchars($survey['description'] ?? '') ?></textarea>
    </div>
  </aside>

  <!-- Col 2: Canvas -->
  <main id="main-content" class="builder-canvas-wrap" aria-label="Survey canvas">
    <div id="canvas" class="builder-canvas"
         role="list" aria-label="Survey questions"
         aria-dropeffect="move">
      <div class="canvas-empty" id="canvas-empty"
           style="<?= !empty($questions) ? 'display:none' : '' ?>"
           aria-live="polite">
        <div class="canvas-empty-icon" aria-hidden="true">📋</div>
        <p>Drag a question type here, or use the palette on the left.</p>
        <p class="text-sm text-muted">Keyboard users: select a type and press Enter.</p>
      </div>
    </div>
  </main>

  <!-- Col 3: Settings -->
  <aside class="builder-settings" aria-label="Question settings" aria-live="polite">
    <p class="builder-panel-title">Question Settings</p>
    <div id="settings-content">
      <div class="settings-placeholder">
        <i class="fa-solid fa-arrow-left" aria-hidden="true" style="font-size:1.5rem;opacity:.3;display:block;margin-bottom:.5rem"></i>
        Select a question to edit its settings.
      </div>
    </div>
  </aside>
</div>

<input type="hidden" id="survey-id"   value="<?= $surveyId ?: '' ?>">
<input type="hidden" id="csrf-token"  value="<?= csrf_token() ?>">

<!-- Pre-load existing questions -->
<script id="existing-questions" type="application/json">
<?= json_encode($questions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) ?>
</script>

<link rel="stylesheet" href="/accessform/assets/css/builder.css">
<script src="/accessform/assets/js/builder.js" defer></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
