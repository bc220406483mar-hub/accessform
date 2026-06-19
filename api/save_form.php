<?php
/**
 * AccessForm — Save Form API
 * POST /api/save_form.php
 * Saves or updates survey title, description, questions, and accessibility settings.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_role('creator');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['error' => 'Method not allowed']); exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) { http_response_code(400); echo json_encode(['error' => 'Invalid JSON']); exit; }

if (!verify_csrf($body['csrf_token'] ?? '')) {
    http_response_code(403); echo json_encode(['error' => 'CSRF validation failed']); exit;
}

$db  = getDB();
$uid = current_user()['id'];

$title       = trim($body['title']       ?? 'Untitled Survey');
$description = trim($body['description'] ?? '');
$questions   = $body['questions']        ?? [];
$accSettings = $body['accessibility']    ?? [];
$surveyId    = (int)($body['survey_id']  ?? 0);

if (empty($title)) $title = 'Untitled Survey';

// Sanitise accessibility settings
$acc = [
    'high_contrast'  => (bool)($accSettings['high_contrast']  ?? false),
    'dyslexia_font'  => (bool)($accSettings['dyslexia_font']  ?? false),
    'captions'       => (bool)($accSettings['captions']       ?? false),
    'voice'          => (bool)($accSettings['voice']          ?? false),
];

try {
    if ($surveyId) {
        // Verify ownership
        $chk = $db->prepare('SELECT id FROM surveys WHERE id=? AND creator_id=?');
        $chk->execute([$surveyId, $uid]);
        if (!$chk->fetch()) {
            http_response_code(403); echo json_encode(['error' => 'Forbidden']); exit;
        }
        // Update survey
        $db->prepare('UPDATE surveys SET title=?, description=?, accessibility_settings=?, updated_at=NOW() WHERE id=?')
           ->execute([$title, $description, json_encode($acc), $surveyId]);
    } else {
        // Create new survey with share token
        $token = bin2hex(random_bytes(16));
        $db->prepare('INSERT INTO surveys (creator_id, title, description, accessibility_settings, share_token) VALUES (?,?,?,?,?)')
           ->execute([$uid, $title, $description, json_encode($acc), $token]);
        $surveyId = (int)$db->lastInsertId();
    }

    // Sync questions — delete old, insert fresh (preserves order)
    $db->prepare('DELETE FROM questions WHERE survey_id=?')->execute([$surveyId]);

    $qInsert = $db->prepare(
        'INSERT INTO questions (survey_id, type, label, options, required, alt_text, video_url, placeholder, order_index)
         VALUES (?,?,?,?,?,?,?,?,?)'
    );

    foreach ($questions as $i => $q) {
        $type        = in_array($q['type'], ['multiple_choice','text','rating','file_upload']) ? $q['type'] : 'text';
        $label       = trim($q['label'] ?? 'Untitled Question');
        $options     = !empty($q['options']) ? json_encode(array_values($q['options'])) : null;
        $required    = (int)!empty($q['required']);
        $altText     = trim($q['alt_text']    ?? '');
        $videoUrl    = trim($q['video_url']   ?? '');
        $placeholder = trim($q['placeholder'] ?? '');
        $qInsert->execute([$surveyId, $type, $label, $options, $required, $altText, $videoUrl, $placeholder, $i + 1]);
    }

    echo json_encode(['success' => true, 'survey_id' => $surveyId]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error. Please try again.']);
}
