<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

if (is_logged_in()) {
    $role = current_user()['role'];
    header('Location: /accessform/' . ($role === 'admin' ? 'admin' : ($role === 'creator' ? 'creator' : '')) . '/dashboard.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email    = trim($_POST['email']    ?? '');
        $password =      $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            try {
                $db   = getDB();
                $stmt = $db->prepare('SELECT id, name, role, password FROM users WHERE email = ?');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                // Check is_active only if column exists (graceful fallback)
                $isActive = isset($user['is_active']) ? (bool)$user['is_active'] : true;

                if ($user && $isActive && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];

                    if ($user['role'] === 'admin')   { header('Location: /accessform/admin/dashboard.php');   exit; }
                    if ($user['role'] === 'creator') { header('Location: /accessform/creator/dashboard.php'); exit; }
                    header('Location: /accessform/');
                    exit;
                } else {
                    $error = 'Incorrect email or password. Please try again.';
                }
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage() . '. Please re-import schema.sql.';
            }
        }
    }
}

$pageTitle = 'Sign In';
require_once __DIR__ . '/../includes/header.php';
?>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
<div id="aria-live" aria-live="polite" class="sr-only" role="status"></div>
<div id="toast-container"></div>

<main id="main-content" class="auth-page">
  <div class="auth-card animate-fadeup" role="main">
    <!-- Logo -->
    <div style="text-align:center;margin-bottom:1.5rem;">
      <a href="/accessform/" aria-label="AccessForm Home">
        <div style="width:56px;height:56px;border-radius:var(--radius);
                    background:linear-gradient(135deg,var(--clr-primary),var(--clr-secondary));
                    display:flex;align-items:center;justify-content:center;
                    color:#fff;font-size:1.6rem;font-weight:900;margin:0 auto .75rem;"
             aria-hidden="true">A</div>
      </a>
    </div>
    <h1>Welcome Back</h1>
    <p class="subtitle">Sign in to your AccessForm account</p>

    <!-- Error Alert (WCAG 3.3.1) -->
    <?php if ($error): ?>
    <div role="alert" aria-live="assertive"
         style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);
                border-radius:var(--radius-sm);padding:.75rem 1rem;margin-bottom:1rem;
                display:flex;align-items:center;gap:.5rem;font-size:.9rem;color:#fca5a5;">
      <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="" novalidate id="login-form"
          aria-label="Sign in form">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

      <!-- Email -->
      <div class="form-group">
        <label class="form-label" for="email">
          Email Address <span class="required-star" aria-label="required">*</span>
        </label>
        <input class="form-control" type="email" id="email" name="email"
               required autocomplete="email" inputmode="email"
               aria-required="true" aria-describedby="email-hint"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               placeholder="you@example.com">
        <p class="form-hint" id="email-hint">Enter the email you registered with.</p>
      </div>

      <!-- Password -->
      <div class="form-group">
        <label class="form-label" for="password">
          Password <span class="required-star" aria-label="required">*</span>
        </label>
        <div style="position:relative;">
          <input class="form-control" type="password" id="password" name="password"
                 required autocomplete="current-password"
                 aria-required="true" style="padding-right:3rem;">
          <button type="button" id="toggle-pwd" aria-label="Show password"
                  style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);
                         background:none;border:none;cursor:pointer;color:var(--txt-muted);font-size:.95rem;">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:.5rem"
              id="login-btn">
        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
        Sign In
      </button>
    </form>

    <hr class="divider">
    <p style="text-align:center;font-size:.875rem;">
      Don't have an account?
      <a href="/accessform/auth/register.php" style="color:var(--clr-primary-lt)">Create one free</a>
    </p>

    <!-- Demo Credentials hint -->
    <div style="margin-top:1rem;background:rgba(99,102,241,.08);border:1px solid rgba(99,102,241,.2);
                border-radius:var(--radius-sm);padding:.75rem 1rem;font-size:.8rem;color:var(--txt-secondary);">
      <strong style="color:var(--txt-primary);">Demo accounts</strong> (password: <code>password</code>)<br>
      Admin: <code>admin@accessform.com</code><br>
      Creator: <code>creator@accessform.com</code><br>
      Respondent: <code>respondent@accessform.com</code>
    </div>
  </div>
</main>

<link rel="stylesheet" href="/accessform/assets/css/main.css">
<link rel="stylesheet" href="/accessform/assets/css/themes.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="/accessform/assets/js/main.js"></script>
<script>
  // Password toggle
  document.getElementById('toggle-pwd').addEventListener('click', function() {
    const pwd = document.getElementById('password');
    const icon = this.querySelector('i');
    if (pwd.type === 'password') {
      pwd.type = 'text';
      icon.className = 'fa-solid fa-eye-slash';
      this.setAttribute('aria-label', 'Hide password');
    } else {
      pwd.type = 'password';
      icon.className = 'fa-solid fa-eye';
      this.setAttribute('aria-label', 'Show password');
    }
  });
</script>
</body></html>
