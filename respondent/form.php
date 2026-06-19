<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

$db = getDB();

// Resolve survey by ID or token
$sid   = (int)($_GET['id'] ?? 0);
$token = trim($_GET['token'] ?? '');

if ($token) {
    $stmt = $db->prepare("SELECT * FROM surveys WHERE share_token=? AND status='active'");
    $stmt->execute([$token]);
} elseif ($sid) {
    $stmt = $db->prepare("SELECT * FROM surveys WHERE id=?");
    $stmt->execute([$sid]);
} else {
    http_response_code(404); die('Survey not found.');
}
$survey = $stmt->fetch();
if (!$survey) { http_response_code(404); die('Survey not found or not active.'); }

$questions = $db->prepare('SELECT * FROM questions WHERE survey_id=? ORDER BY order_index');
$questions->execute([$survey['id']]);
$questions = $questions->fetchAll();

$acc = json_decode($survey['accessibility_settings'] ?? '{}', true) ?: [];

// Handle submission
$submitted  = false;
$formErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_survey'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $formErrors[] = 'Invalid submission. Please try again.';
    } else {
        // Validate required
        foreach ($questions as $q) {
            if ($q['required'] && empty(trim($_POST["answer_{$q['id']}"] ?? ''))) {
                $formErrors[] = "Question " . ($q['order_index']) . " is required: " . htmlspecialchars($q['label']);
            }
        }
        if (empty($formErrors)) {
            $method = $_POST['response_method'] ?? 'web';
            $respId = null;
            $ins = $db->prepare('INSERT INTO responses (survey_id, respondent_id, response_method) VALUES (?,?,?)');
            $ins->execute([$survey['id'], $_SESSION['user_id'] ?? null, $method]);
            $respId = $db->lastInsertId();

            $aIns = $db->prepare('INSERT INTO answers (response_id, question_id, answer_text) VALUES (?,?,?)');
            foreach ($questions as $q) {
                $ans = trim($_POST["answer_{$q['id']}"] ?? '');
                $aIns->execute([$respId, $q['id'], $ans]);
            }
            $submitted = true;
        }
    }
}

$pageTitle = htmlspecialchars($survey['title']);
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<link rel="stylesheet" href="/accessform/assets/css/builder.css">
<main id="main-content" style="padding:2rem 1rem;">
<div class="container--sm">

<?php if ($submitted): ?>
  <!-- Success State -->
  <div class="card text-center animate-fadeup" style="padding:3rem;" role="main">
    <div style="font-size:3.5rem;margin-bottom:1rem;" aria-hidden="true">✅</div>
    <h1 style="font-size:1.5rem;margin-bottom:.5rem">Thank you!</h1>
    <p>Your response has been recorded successfully.</p>
    <a href="/accessform/" class="btn btn-primary mt" style="margin-top:1.5rem">Return Home</a>
  </div>

<?php else: ?>
  <!-- Form Errors -->
  <?php if (!empty($formErrors)): ?>
  <div role="alert" aria-live="assertive" id="form-errors"
       style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);
              border-radius:var(--radius);padding:1rem 1.25rem;margin-bottom:1.5rem;">
    <h2 style="font-size:1rem;margin-bottom:.5rem;color:#fca5a5">
      <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
      Please fix the following:
    </h2>
    <ul style="padding-left:1.25rem;">
      <?php foreach ($formErrors as $e): ?>
      <li style="font-size:.875rem;color:#fca5a5"><?= htmlspecialchars($e) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <!-- Survey Header -->
  <div class="survey-header" aria-labelledby="survey-title">
    <h1 id="survey-title"><?= htmlspecialchars($survey['title']) ?></h1>
    <?php if ($survey['description']): ?>
    <p style="margin-top:.5rem"><?= htmlspecialchars($survey['description']) ?></p>
    <?php endif; ?>

    <!-- Progress Bar -->
    <div style="margin-top:1.25rem;" aria-label="Form progress">
      <div style="display:flex;justify-content:space-between;font-size:.8rem;color:var(--txt-muted);margin-bottom:.35rem;">
        <span><?= count($questions) ?> question<?= count($questions)!==1?'s':'' ?></span>
        <span id="progress-text">0 / <?= count($questions) ?> answered</span>
      </div>
      <div class="progress-bar-wrap" role="progressbar" aria-valuenow="0"
           aria-valuemin="0" aria-valuemax="<?= count($questions) ?>" id="progress-bar"
           aria-label="Survey completion progress">
        <div class="progress-bar-fill" id="progress-fill" style="width:0%"></div>
      </div>
    </div>

    <!-- Accessibility badges -->
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1rem;">
      <?php if (!empty($acc['voice'])): ?>
      <span class="badge badge-active"><i class="fa-solid fa-microphone" aria-hidden="true"></i> Voice Input</span>
      <?php endif; ?>
      <?php if (!empty($acc['captions'])): ?>
      <span class="badge badge-active"><i class="fa-solid fa-closed-captioning" aria-hidden="true"></i> Captions</span>
      <?php endif; ?>
      <span class="badge" style="background:rgba(99,102,241,.15);color:#818cf8">
        <i class="fa-solid fa-keyboard" aria-hidden="true"></i> Keyboard Accessible
      </span>
    </div>
  </div>

  <!-- The Form -->
  <form method="POST" id="survey-form" novalidate aria-label="<?= htmlspecialchars($survey['title']) ?> survey form">
    <input type="hidden" name="csrf_token"       value="<?= csrf_token() ?>">
    <input type="hidden" name="submit_survey"     value="1">
    <input type="hidden" name="response_method"  value="web" id="response-method-input">

    <fieldset style="border:none;padding:0;margin:0">
      <legend class="sr-only">Survey Questions</legend>

      <?php foreach ($questions as $idx => $q): ?>
      <div class="question-block" id="qblock-<?= $q['id'] ?>"
           role="group" aria-labelledby="qlabel-<?= $q['id'] ?>">

        <!-- Question Label -->
        <label class="question-label" id="qlabel-<?= $q['id'] ?>" for="answer-<?= $q['id'] ?>">
          <span class="q-num" aria-hidden="true">Q<?= $idx+1 ?>.</span>
          <?= htmlspecialchars($q['label']) ?>
          <?php if ($q['required']): ?>
          <span style="color:var(--clr-error);margin-left:.2rem" aria-label="required">*</span>
          <?php endif; ?>
        </label>

        <!-- Optional sign-language / caption video -->
        <?php if (!empty($acc['captions']) && !empty($q['video_url'])): ?>
        <div class="video-container" style="margin-bottom:1rem" aria-label="Sign language or captioned video for this question">
          <iframe src="<?= htmlspecialchars($q['video_url']) ?>"
                  title="Sign language video for: <?= htmlspecialchars($q['label']) ?>"
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope;"
                  allowfullscreen></iframe>
        </div>
        <?php endif; ?>

        <!-- Alt text for image-based questions -->
        <?php if (!empty($q['alt_text'])): ?>
        <p style="font-size:.85rem;font-style:italic;color:var(--txt-muted);margin-bottom:.6rem">
          <i class="fa-solid fa-image" aria-hidden="true"></i> <?= htmlspecialchars($q['alt_text']) ?>
        </p>
        <?php endif; ?>

        <!-- INPUT TYPE: Multiple Choice -->
        <?php if ($q['type'] === 'multiple_choice'): ?>
          <?php $opts = json_decode($q['options'], true) ?? []; ?>
          <div class="choice-group" role="radiogroup" aria-labelledby="qlabel-<?= $q['id'] ?>"
               aria-required="<?= $q['required'] ? 'true' : 'false' ?>">
            <?php foreach ($opts as $oi => $opt): ?>
            <label class="choice-item">
              <input type="radio"
                     id="answer-<?= $q['id'] ?>-<?= $oi ?>"
                     name="answer_<?= $q['id'] ?>"
                     value="<?= htmlspecialchars($opt) ?>"
                     <?= $q['required'] ? 'required' : '' ?>
                     aria-required="<?= $q['required'] ? 'true' : 'false' ?>"
                     data-qid="<?= $q['id'] ?>"
                     onchange="updateProgress()">
              <span><?= htmlspecialchars($opt) ?></span>
            </label>
            <?php endforeach; ?>
          </div>

        <!-- INPUT TYPE: Text -->
        <?php elseif ($q['type'] === 'text'): ?>
          <textarea class="form-control"
                    id="answer-<?= $q['id'] ?>"
                    name="answer_<?= $q['id'] ?>"
                    rows="4"
                    placeholder="<?= htmlspecialchars($q['placeholder'] ?? 'Type your answer here…') ?>"
                    <?= $q['required'] ? 'required' : '' ?>
                    aria-required="<?= $q['required'] ? 'true' : 'false' ?>"
                    aria-describedby="voice-hint-<?= $q['id'] ?>"
                    data-qid="<?= $q['id'] ?>"
                    oninput="updateProgress()"></textarea>

          <?php if (!empty($acc['voice'])): ?>
          <!-- Voice Input Button (WCAG 2.5.1) -->
          <button type="button"
                  class="voice-btn"
                  id="voice-btn-<?= $q['id'] ?>"
                  data-target="answer-<?= $q['id'] ?>"
                  aria-label="Start voice input for this question"
                  aria-pressed="false">
            <i class="fa-solid fa-microphone" aria-hidden="true"></i>
            <span class="voice-btn-label">Speak Answer</span>
          </button>
          <p class="form-hint" id="voice-hint-<?= $q['id'] ?>">
            Click the microphone button to answer by voice (Chrome recommended).
          </p>
          <?php endif; ?>

        <!-- INPUT TYPE: Rating -->
        <?php elseif ($q['type'] === 'rating'): ?>
          <div class="rating-group" role="radiogroup"
               aria-labelledby="qlabel-<?= $q['id'] ?>"
               aria-required="<?= $q['required'] ? 'true' : 'false' ?>">
            <?php for ($r = 1; $r <= 5; $r++): ?>
            <label style="display:flex;flex-direction:column;align-items:center;gap:.2rem;cursor:pointer;">
              <input type="radio"
                     class="sr-only"
                     name="answer_<?= $q['id'] ?>"
                     value="<?= $r ?>"
                     id="rating-<?= $q['id'] ?>-<?= $r ?>"
                     aria-label="<?= $r ?> out of 5"
                     data-qid="<?= $q['id'] ?>"
                     onchange="updateProgress();document.querySelectorAll('.rating-visual-<?=$q['id']?>').forEach((b,i)=>b.classList.toggle('selected',i<<?=$r?>))">
              <span class="rating-btn rating-visual-<?= $q['id'] ?>" aria-hidden="true"><?= $r ?></span>
            </label>
            <?php endfor; ?>
          </div>

        <!-- INPUT TYPE: File Upload -->
        <?php elseif ($q['type'] === 'file_upload'): ?>
          <div class="file-upload-zone" id="drop-<?= $q['id'] ?>"
               role="button" tabindex="0"
               aria-label="File upload area. Click or press Enter to select a file."
               onkeydown="if(event.key==='Enter')document.getElementById('file-<?=$q['id']?>').click()">
            <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"
               style="font-size:2rem;color:var(--txt-muted);display:block;margin-bottom:.5rem"></i>
            <p style="font-size:.9rem">Drag a file here or <strong>click to browse</strong></p>
            <p class="text-sm text-muted" id="file-name-<?= $q['id'] ?>">No file selected</p>
            <input type="file" id="file-<?= $q['id'] ?>"
                   name="answer_<?= $q['id'] ?>"
                   aria-label="Upload file for: <?= htmlspecialchars($q['label']) ?>"
                   onchange="document.getElementById('file-name-<?=$q['id']?>').textContent=this.files[0]?.name||'No file selected';updateProgress()">
          </div>
        <?php endif; ?>

        <!-- Required error anchor -->
        <div id="error-<?= $q['id'] ?>" role="alert" class="form-error" aria-live="polite" hidden>
          <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
          This field is required.
        </div>
      </div>
      <?php endforeach; ?>
    </fieldset>

    <!-- SMS note -->
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);
                padding:1rem;margin-bottom:1.5rem;font-size:.875rem">
      <p style="color:var(--txt-secondary)">
        <i class="fa-solid fa-mobile-screen-button" aria-hidden="true" style="color:var(--clr-primary-lt)"></i>
        <strong>No internet?</strong> Text your answers to <strong>+92321822385</strong> with the survey code
        <strong><?= htmlspecialchars($survey['share_token'] ?? "AF-{$survey['id']}") ?></strong>.
      </p>
    </div>

    <!-- Submit -->
    <div style="display:flex;gap:1rem;justify-content:flex-end;padding-bottom:3rem">
      <button type="submit" class="btn btn-primary btn-lg" id="submit-btn"
              aria-label="Submit your survey responses">
        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Submit Responses
      </button>
    </div>
  </form>
<?php endif; ?>
</div>
</main>

<script src="/accessform/assets/js/voice.js" defer></script>
<script>
// Progress tracker
function updateProgress() {
  const total    = <?= count($questions) ?>;
  const answered = document.querySelectorAll(
    '#survey-form [data-qid]:is(textarea,input[type="text"],[type="radio"]:checked,[type="file"])'
  ).length;
  const unique = new Set([...document.querySelectorAll('#survey-form [data-qid]:is(textarea,[type="radio"]:checked,[type="file"])')].map(el => el.dataset.qid)).size;
  const pct = total > 0 ? Math.round((unique / total) * 100) : 0;
  document.getElementById('progress-fill').style.width = pct + '%';
  document.getElementById('progress-text').textContent = unique + ' / ' + total + ' answered';
  document.getElementById('progress-bar').setAttribute('aria-valuenow', unique);
}

// File drop zone
document.querySelectorAll('.file-upload-zone').forEach(zone => {
  zone.addEventListener('click', () => zone.querySelector('input[type=file]').click());
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('drag-over');
    const f = e.dataTransfer.files[0];
    if (f) { zone.querySelector('input[type=file]').files = e.dataTransfer.files;
             zone.querySelector('[id^="file-name"]').textContent = f.name; updateProgress(); }
  });
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
