<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

if (is_logged_in()) { header('Location: /accessform/'); exit; }

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $name     = trim($_POST['name']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $role     = $_POST['role']          ?? 'respondent';
        $password = $_POST['password']      ?? '';
        $confirm  = $_POST['confirm']       ?? '';

        if (strlen($name) < 2)           $errors[] = 'Name must be at least 2 characters.';
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (strlen($password) < 8)       $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm)      $errors[] = 'Passwords do not match.';
        if (!in_array($role,['creator','respondent'])) $errors[] = 'Invalid role selected.';

        if (empty($errors)) {
            try {
                $db  = getDB();
                $chk = $db->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
                $chk->execute([$email]);
                if ((int)$chk->fetchColumn() > 0) {
                    $errors[] = 'An account with this email already exists.';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $ins  = $db->prepare('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)');
                    $ins->execute([$name, $email, $hash, $role]);
                    $success = true;
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage() . '. Please re-import schema.sql via phpMyAdmin.';
            }
        }
    }
}
$pageTitle = 'Create Account';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Account — AccessForm</title>
  <link rel="stylesheet" href="/accessform/assets/css/main.css">
  <link rel="stylesheet" href="/accessform/assets/css/themes.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
<div id="aria-live" aria-live="polite" class="sr-only" role="status"></div>
<div id="toast-container"></div>

<main id="main-content" class="auth-page" style="align-items:flex-start;padding-top:2rem;">
  <div class="auth-card animate-fadeup" style="max-width:500px;" role="main">
    <div style="text-align:center;margin-bottom:1.25rem;">
      <a href="/accessform/" aria-label="AccessForm Home">
        <div style="width:52px;height:52px;border-radius:var(--radius);background:linear-gradient(135deg,var(--clr-primary),var(--clr-secondary));display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;font-weight:900;margin:0 auto .5rem;" aria-hidden="true">A</div>
      </a>
    </div>
    <h1>Create Your Account</h1>
    <p class="subtitle">Join AccessForm and start building inclusive surveys</p>

    <?php if ($success): ?>
    <div role="alert" aria-live="assertive"
         style="background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.3);border-radius:var(--radius-sm);padding:.85rem 1rem;margin-bottom:1rem;color:#86efac;display:flex;align-items:center;gap:.5rem;">
      <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
      Account created! <a href="/accessform/auth/login.php" style="color:#86efac;font-weight:600;">Sign in now →</a>
    </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div role="alert" aria-live="assertive" aria-label="Errors found"
         style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);border-radius:var(--radius-sm);padding:.75rem 1rem;margin-bottom:1rem;">
      <ul style="list-style:none;display:flex;flex-direction:column;gap:.3rem;">
        <?php foreach ($errors as $e): ?>
        <li style="display:flex;align-items:center;gap:.4rem;font-size:.875rem;color:#fca5a5;">
          <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
          <?= htmlspecialchars($e) ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <form method="POST" novalidate aria-label="Registration form" id="reg-form">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

      <div class="form-group">
        <label class="form-label" for="name">Full Name <span class="required-star" aria-label="required">*</span></label>
        <input class="form-control" type="text" id="name" name="name"
               required autocomplete="name" aria-required="true"
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" placeholder="Jane Smith">
      </div>

      <div class="form-group">
        <label class="form-label" for="email">Email Address <span class="required-star" aria-label="required">*</span></label>
        <input class="form-control" type="email" id="email" name="email"
               required autocomplete="email" inputmode="email" aria-required="true"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="you@example.com">
      </div>

      <div class="form-group">
        <label class="form-label" for="role">I am a <span class="required-star" aria-label="required">*</span></label>
        <select class="form-control" id="role" name="role" required aria-required="true"
                aria-describedby="role-hint">
          <option value="respondent" <?= ($_POST['role']??'respondent')==='respondent'?'selected':'' ?>>Survey Respondent</option>
          <option value="creator"    <?= ($_POST['role']??'')==='creator'?'selected':'' ?>>Form Creator</option>
        </select>
        <p class="form-hint" id="role-hint">Form creators can build and share surveys.</p>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password <span class="required-star" aria-label="required">*</span></label>
        <div style="position:relative;">
          <input class="form-control" type="password" id="password" name="password"
                 required autocomplete="new-password" aria-required="true"
                 aria-describedby="pwd-hint" style="padding-right:3rem;">
          <button type="button" id="toggle-pwd" aria-label="Show password"
                  style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--txt-muted);">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
          </button>
        </div>
        <p class="form-hint" id="pwd-hint">Minimum 8 characters.</p>
      </div>

      <div class="form-group">
        <label class="form-label" for="confirm">Confirm Password <span class="required-star" aria-label="required">*</span></label>
        <input class="form-control" type="password" id="confirm" name="confirm"
               required autocomplete="new-password" aria-required="true">
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:.25rem">
        <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Create Account
      </button>
    </form>

    <hr class="divider">
    <p style="text-align:center;font-size:.875rem;">
      Already have an account? <a href="/accessform/auth/login.php" style="color:var(--clr-primary-lt)">Sign in</a>
    </p>
  </div>
</main>

<script src="/accessform/assets/js/main.js"></script>
<script>
  document.getElementById('toggle-pwd').addEventListener('click', function() {
    const pwd = document.getElementById('password');
    const icon = this.querySelector('i');
    if (pwd.type === 'password') {
      pwd.type = 'text'; icon.className = 'fa-solid fa-eye-slash';
      this.setAttribute('aria-label','Hide password');
    } else {
      pwd.type = 'password'; icon.className = 'fa-solid fa-eye';
      this.setAttribute('aria-label','Show password');
    }
  });
</script>
</body></html>
