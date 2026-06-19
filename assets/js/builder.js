/**
 * AccessForm — Drag-and-Drop Survey Builder
 * Handles: question CRUD, drag-and-drop reorder, settings panel, AJAX save.
 */

/* ── State ───────────────────────────────────────────────── */
let questions   = [];   // { id, type, label, options, required, alt_text, video_url, placeholder }
let selectedId  = null;
let surveyId    = document.getElementById('survey-id')?.value || null;
let saveTimeout = null;
let isDirty     = false;

const csrfToken = () => document.getElementById('csrf-token')?.value || '';

/* ── Question ID generator ───────────────────────────────── */
let _qid = 1000;
const newId = () => 'q' + (++_qid);

/* ── DOM references ──────────────────────────────────────── */
const canvas       = document.getElementById('canvas');
const canvasEmpty  = document.getElementById('canvas-empty');
const settingsBox  = document.getElementById('settings-content');
const saveStatus   = document.getElementById('save-status');
const saveBtn      = document.getElementById('save-btn');

/* ── Load existing questions (edit mode) ─────────────────── */
(function loadExisting() {
  const raw = document.getElementById('existing-questions');
  if (!raw) return;
  const data = JSON.parse(raw.textContent || '[]');
  data.forEach(q => {
    const opts = q.options ? JSON.parse(q.options) : [];
    questions.push({ id: newId(), dbId: q.id, type: q.type, label: q.label,
      options: opts, required: !!q.required, alt_text: q.alt_text || '',
      video_url: q.video_url || '', placeholder: q.placeholder || '' });
  });
  renderAll();
})();

/* ── Render All ──────────────────────────────────────────── */
function renderAll() {
  canvas.querySelectorAll('.question-card').forEach(el => el.remove());
  canvasEmpty.style.display = questions.length ? 'none' : 'flex';
  questions.forEach((q, i) => canvas.appendChild(buildCard(q, i)));
}

/* ── Build Question Card DOM ─────────────────────────────── */
function buildCard(q, idx) {
  const typeLabels = { multiple_choice: 'Multiple Choice', text: 'Text Input', rating: 'Rating', file_upload: 'File Upload' };

  const card = document.createElement('div');
  card.className    = 'question-card';
  card.id           = 'card-' + q.id;
  card.setAttribute('role', 'listitem');
  card.setAttribute('aria-label', `Question ${idx + 1}: ${q.label || 'Untitled'}`);
  card.setAttribute('draggable', 'true');
  card.setAttribute('tabindex', '0');
  card.setAttribute('data-qid', q.id);
  if (selectedId === q.id) card.classList.add('selected');

  card.innerHTML = `
    <div class="q-card-header">
      <button class="q-card-drag" aria-label="Drag to reorder question ${idx+1}" title="Drag to reorder">
        <i class="fa-solid fa-grip-vertical" aria-hidden="true"></i>
      </button>
      <span class="q-card-num" aria-hidden="true">Q${idx+1}</span>
      <span class="q-card-type-badge">${typeLabels[q.type] || q.type}</span>
      <div class="q-card-actions">
        <button class="q-card-action-btn" data-action="duplicate" aria-label="Duplicate question ${idx+1}" title="Duplicate">
          <i class="fa-solid fa-copy" aria-hidden="true"></i>
        </button>
        <button class="q-card-action-btn delete" data-action="delete" aria-label="Delete question ${idx+1}" title="Delete">
          <i class="fa-solid fa-trash" aria-hidden="true"></i>
        </button>
      </div>
    </div>
    <input class="q-label-input" type="text" value="${escHtml(q.label)}"
           placeholder="Type your question here…"
           aria-label="Question ${idx+1} text"
           data-qid="${q.id}" data-field="label">
    <div class="q-preview" aria-hidden="true">${buildPreview(q)}</div>`;

  // Click → select
  card.addEventListener('click', e => {
    if (e.target.closest('[data-action]')) return;
    selectQuestion(q.id);
  });
  card.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectQuestion(q.id); }
  });

  // Action buttons
  card.querySelector('[data-action="delete"]').addEventListener('click', e => {
    e.stopPropagation(); deleteQuestion(q.id);
  });
  card.querySelector('[data-action="duplicate"]').addEventListener('click', e => {
    e.stopPropagation(); duplicateQuestion(q.id);
  });

  // Label live edit
  card.querySelector('.q-label-input').addEventListener('input', e => {
    updateQuestion(q.id, { label: e.target.value });
    card.querySelector('.q-preview').innerHTML = buildPreview(getQ(q.id));
    markDirty();
  });

  // Drag-and-drop
  setupDrag(card, q.id);

  return card;
}

/* ── Preview HTML ────────────────────────────────────────── */
function buildPreview(q) {
  if (q.type === 'multiple_choice') {
    const opts = q.options.slice(0, 3);
    return opts.map(o => `<div class="q-preview-option"><span></span>${escHtml(o)}</div>`).join('') +
           (q.options.length > 3 ? `<div class="q-preview-option" style="color:var(--txt-muted)">+ ${q.options.length-3} more…</div>` : '');
  }
  if (q.type === 'text')        return `<div style="background:var(--bg-root);border:1px solid var(--border);border-radius:4px;padding:.3rem .6rem;font-size:.8rem;color:var(--txt-muted)">${q.placeholder || 'Text answer…'}</div>`;
  if (q.type === 'rating')      return `<div class="q-preview-rating">${[1,2,3,4,5].map(n=>`<span>${n}</span>`).join('')}</div>`;
  if (q.type === 'file_upload') return `<div style="font-size:.8rem;color:var(--txt-muted)"><i class="fa-solid fa-upload"></i> File upload area</div>`;
  return '';
}

/* ── Settings Panel ──────────────────────────────────────── */
function selectQuestion(qid) {
  selectedId = qid;
  document.querySelectorAll('.question-card').forEach(c => c.classList.toggle('selected', c.dataset.qid === qid));
  renderSettings(getQ(qid));
}

function renderSettings(q) {
  if (!q) { settingsBox.innerHTML = '<div class="settings-placeholder">Select a question to edit its settings.</div>'; return; }

  let optionsHTML = '';
  if (q.type === 'multiple_choice') {
    optionsHTML = `
      <div class="settings-section">
        <p class="settings-section-title">Options</p>
        <div id="options-list">
          ${q.options.map((o,i) => optionRow(o, i, q.id)).join('')}
        </div>
        <button type="button" class="btn btn-secondary btn-sm mt-sm"
                id="add-option-btn" aria-label="Add new option">
          <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Option
        </button>
      </div>`;
  }

  settingsBox.innerHTML = `
    <div class="settings-section">
      <p class="settings-section-title">Question</p>
      <div class="form-group">
        <label class="form-label" for="s-required" style="font-size:.8rem">Required</label>
        <label class="toggle-switch">
          <input type="checkbox" id="s-required" ${q.required ? 'checked' : ''} aria-label="Mark question as required">
          <span class="toggle-slider"></span>
        </label>
      </div>
      <div class="form-group">
        <label class="form-label" for="s-placeholder" style="font-size:.8rem">Placeholder Text</label>
        <input class="form-control" type="text" id="s-placeholder"
               value="${escHtml(q.placeholder)}" style="font-size:.8rem"
               placeholder="e.g. Type your answer…" aria-label="Placeholder text">
      </div>
    </div>
    ${optionsHTML}
    <div class="settings-section">
      <p class="settings-section-title">Accessibility</p>
      <div class="form-group">
        <label class="form-label" for="s-alt-text" style="font-size:.8rem">Alt Text (for image questions)</label>
        <textarea class="form-control" id="s-alt-text" rows="2"
                  style="font-size:.8rem" placeholder="Describe any image used…"
                  aria-label="Alternative text for images">${escHtml(q.alt_text)}</textarea>
      </div>
      <div class="form-group">
        <label class="form-label" for="s-video-url" style="font-size:.8rem">Sign-language Video URL</label>
        <input class="form-control" type="url" id="s-video-url"
               value="${escHtml(q.video_url)}" style="font-size:.8rem"
               placeholder="https://youtube.com/embed/…" aria-label="Video URL for sign-language support">
        <p class="form-hint" style="font-size:.72rem">Shown when captions are enabled.</p>
      </div>
    </div>`;

  // Wire settings events
  document.getElementById('s-required').addEventListener('change', e => { updateQuestion(q.id,{required:e.target.checked}); markDirty(); });
  document.getElementById('s-placeholder').addEventListener('input', e => { updateQuestion(q.id,{placeholder:e.target.value}); markDirty(); });
  document.getElementById('s-alt-text').addEventListener('input', e => { updateQuestion(q.id,{alt_text:e.target.value}); markDirty(); });
  document.getElementById('s-video-url').addEventListener('input', e => { updateQuestion(q.id,{video_url:e.target.value}); markDirty(); });

  if (q.type === 'multiple_choice') {
    bindOptionEvents(q.id);
    document.getElementById('add-option-btn').addEventListener('click', () => {
      updateQuestion(q.id, { options: [...getQ(q.id).options, ''] });
      renderSettings(getQ(q.id)); bindOptionEvents(q.id); markDirty();
    });
  }
}

function optionRow(value, idx, qid) {
  return `<div class="option-row">
    <input type="text" value="${escHtml(value)}" placeholder="Option ${idx+1}"
           data-opt-idx="${idx}" data-qid="${qid}"
           aria-label="Option ${idx+1}" style="flex:1;padding:.4rem .7rem;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-sm);color:var(--txt-primary);font-size:.85rem;font-family:var(--font)">
    <button class="option-remove" data-opt-idx="${idx}" data-qid="${qid}"
            aria-label="Remove option ${idx+1}" title="Remove">
      <i class="fa-solid fa-xmark" aria-hidden="true"></i>
    </button>
  </div>`;
}

function bindOptionEvents(qid) {
  document.querySelectorAll(`[data-opt-idx][data-qid="${qid}"]`).forEach(el => {
    if (el.tagName === 'INPUT') {
      el.addEventListener('input', e => {
        const q = getQ(qid);
        const opts = [...q.options];
        opts[parseInt(e.target.dataset.optIdx)] = e.target.value;
        updateQuestion(qid, { options: opts });
        markDirty();
      });
    }
    if (el.tagName === 'BUTTON') {
      el.addEventListener('click', () => {
        const q = getQ(qid);
        const opts = q.options.filter((_, i) => i !== parseInt(el.dataset.optIdx));
        updateQuestion(qid, { options: opts });
        renderSettings(getQ(qid)); bindOptionEvents(qid); markDirty();
      });
    }
  });
}

/* ── Question Palette Drag (source) ──────────────────────── */
document.querySelectorAll('.q-type-item').forEach(item => {
  item.addEventListener('dragstart', e => {
    e.dataTransfer.setData('text/plain', 'new:' + item.dataset.type);
    e.dataTransfer.effectAllowed = 'copy';
  });
});

/* ── Drag-and-Drop on Canvas ─────────────────────────────── */
canvas.addEventListener('dragover', e => {
  e.preventDefault(); e.dataTransfer.dropEffect = 'copy';
  canvas.classList.add('drag-over');
});
canvas.addEventListener('dragleave', () => canvas.classList.remove('drag-over'));
canvas.addEventListener('drop', e => {
  e.preventDefault(); canvas.classList.remove('drag-over');
  const data = e.dataTransfer.getData('text/plain');
  if (data.startsWith('new:')) addQuestion(data.replace('new:', ''));
  else if (data.startsWith('move:')) handleCardDrop(data.replace('move:', ''), e);
});

function setupDrag(card, qid) {
  card.addEventListener('dragstart', e => {
    e.dataTransfer.setData('text/plain', 'move:' + qid);
    e.dataTransfer.effectAllowed = 'move';
    requestAnimationFrame(() => card.classList.add('dragging'));
  });
  card.addEventListener('dragend', () => card.classList.remove('dragging'));
  card.addEventListener('dragover', e => { e.preventDefault(); card.classList.add('drag-over-above'); });
  card.addEventListener('dragleave', () => card.classList.remove('drag-over-above'));
}

function handleCardDrop(fromId, e) {
  const target = e.target.closest('.question-card');
  document.querySelectorAll('.question-card').forEach(c => c.classList.remove('drag-over-above','drag-over-below'));
  if (!target || target.dataset.qid === fromId) return;
  const fromIdx = questions.findIndex(q => q.id === fromId);
  const toIdx   = questions.findIndex(q => q.id === target.dataset.qid);
  if (fromIdx === -1 || toIdx === -1) return;
  const [moved] = questions.splice(fromIdx, 1);
  questions.splice(toIdx, 0, moved);
  renderAll(); markDirty();
  announce(`Question moved to position ${toIdx + 1}`);
}

/* ── Add / Delete / Duplicate ────────────────────────────── */
function addQuestion(type) {
  const defaultOpts = type === 'multiple_choice' ? ['Option 1', 'Option 2', 'Option 3'] : [];
  const q = { id: newId(), type, label: '', options: defaultOpts,
               required: false, alt_text: '', video_url: '', placeholder: '' };
  questions.push(q);
  canvasEmpty.style.display = 'none';
  canvas.appendChild(buildCard(q, questions.length - 1));
  selectQuestion(q.id);
  markDirty();
  announce(`${type.replace('_',' ')} question added. Position ${questions.length}.`);
}
window.addQuestion = addQuestion;

function deleteQuestion(qid) {
  const idx = questions.findIndex(q => q.id === qid);
  if (idx === -1) return;
  questions.splice(idx, 1);
  if (selectedId === qid) { selectedId = null; renderSettings(null); }
  document.getElementById('card-' + qid)?.remove();
  renumberCards();
  canvasEmpty.style.display = questions.length ? 'none' : 'flex';
  markDirty();
  announce(`Question ${idx + 1} deleted.`);
}

function duplicateQuestion(qid) {
  const orig = getQ(qid);
  if (!orig) return;
  const dupe = { ...orig, id: newId(), label: orig.label + ' (copy)', options: [...orig.options] };
  const idx  = questions.findIndex(q => q.id === qid);
  questions.splice(idx + 1, 0, dupe);
  renderAll(); selectQuestion(dupe.id); markDirty();
  announce(`Question duplicated.`);
}

function renumberCards() {
  canvas.querySelectorAll('.question-card').forEach((card, i) => {
    const num = card.querySelector('.q-card-num');
    if (num) num.textContent = `Q${i+1}`;
    card.setAttribute('aria-label', `Question ${i+1}`);
  });
}

/* ── Question State Helpers ──────────────────────────────── */
const getQ    = id => questions.find(q => q.id === id);
const updateQuestion = (id, patch) => { const q = getQ(id); if (q) Object.assign(q, patch); };

/* ── Dirty / Auto-save ───────────────────────────────────── */
function markDirty() {
  isDirty = true;
  if (saveStatus) saveStatus.textContent = 'Unsaved changes';
  clearTimeout(saveTimeout);
  saveTimeout = setTimeout(() => saveSurvey(false), 10000); // auto-save every 10s
}

/* ── Manual Save ─────────────────────────────────────────── */
if (saveBtn) {
  saveBtn.addEventListener('click', () => saveSurvey(true));
}

async function saveSurvey(manual = false) {
  const title = document.getElementById('survey-title-input')?.value.trim() || 'Untitled Survey';
  if (saveStatus) saveStatus.textContent = 'Saving…';
  if (saveBtn)    saveBtn.disabled = true;

  const acc = {
    high_contrast: document.getElementById('acc-hc')?.checked      || false,
    dyslexia_font: document.getElementById('acc-dyslexia')?.checked || false,
    captions:      document.getElementById('acc-captions')?.checked  || false,
    voice:         document.getElementById('acc-voice')?.checked     || false,
  };

  const payload = {
    csrf_token:    csrfToken(),
    survey_id:     surveyId || '',
    title,
    description:   document.getElementById('survey-desc')?.value.trim() || '',
    accessibility: acc,
    questions: questions.map(q => ({
      type:        q.type,
      label:       q.label,
      options:     q.options,
      required:    q.required,
      alt_text:    q.alt_text,
      video_url:   q.video_url,
      placeholder: q.placeholder,
    }))
  };

  try {
    const res  = await fetch('/accessform/api/save_form.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.success) {
      surveyId = data.survey_id;
      document.getElementById('survey-id').value = surveyId;
      if (saveStatus) saveStatus.textContent = 'Saved ✓';
      isDirty = false;
      if (manual) showToast('Survey saved successfully!', 'success');
      announce('Survey saved');
    } else {
      if (saveStatus) saveStatus.textContent = 'Save failed';
      if (manual) showToast(data.error || 'Save failed. Please try again.', 'error');
    }
  } catch {
    if (saveStatus) saveStatus.textContent = 'Save failed';
    if (manual) showToast('Network error. Check your connection.', 'error');
  } finally {
    if (saveBtn) saveBtn.disabled = false;
  }
}

/* ── Publish ─────────────────────────────────────────────── */
window.publishSurvey = async function() {
  await saveSurvey(false);
  if (!surveyId) { showToast('Save the survey first.', 'error'); return; }
  try {
    const res = await fetch('/accessform/api/save_form.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: csrfToken(), survey_id: surveyId, publish: true,
        title: document.getElementById('survey-title-input')?.value || '', questions: [] })
    });
    showToast('Survey published!', 'success');
  } catch { showToast('Publish failed.', 'error'); }
};

/* ── Warn on unsaved leave ───────────────────────────────── */
window.addEventListener('beforeunload', e => {
  if (isDirty) { e.preventDefault(); e.returnValue = ''; }
});

/* ── Helpers ─────────────────────────────────────────────── */
function escHtml(str) {
  return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
