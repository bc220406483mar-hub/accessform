<?php
/**
 * AccessForm — Shared Accessible Navbar
 */
if (session_status() === PHP_SESSION_NONE) session_start();
$user = isset($_SESSION['user_id']) ? [
    'name' => $_SESSION['user_name'] ?? 'User',
    'role' => $_SESSION['user_role'] ?? 'respondent',
] : null;
$root = '/accessform';
$currentPath = $_SERVER['REQUEST_URI'];
function navActive(string $path): string {
    global $currentPath;
    return str_contains($currentPath, $path) ? 'active' : '';
}
?>
<header>
<nav class="navbar" role="navigation" aria-label="Main navigation">
  <div class="container navbar__inner">

    <!-- Logo -->
    <a href="<?= $root ?>/" class="navbar__logo" aria-label="AccessForm Home">
      <span class="navbar__logo-icon" aria-hidden="true">A</span>
      <span class="navbar__logo-text">Access<span>Form</span></span>
    </a>

    <!-- Desktop Nav -->
    <ul class="navbar__nav" role="list" id="main-nav">
      <?php if ($user): ?>
        <?php if ($user['role'] === 'admin'): ?>
          <li role="listitem"><a href="<?=$root?>/admin/dashboard.php" class="<?=navActive('/admin/')?>" >Dashboard</a></li>
          <li role="listitem"><a href="<?=$root?>/admin/users.php"     class="<?=navActive('/users')?>">Users</a></li>
          <li role="listitem"><a href="<?=$root?>/admin/surveys.php"   class="<?=navActive('/surveys')?>">Surveys</a></li>
        <?php elseif ($user['role'] === 'creator'): ?>
          <li role="listitem"><a href="<?=$root?>/creator/dashboard.php" class="<?=navActive('/creator/')?>">My Surveys</a></li>
          <li role="listitem"><a href="<?=$root?>/creator/builder.php"   class="<?=navActive('/builder')?>">New Survey</a></li>
        <?php else: ?>
          <li role="listitem"><a href="<?=$root?>/" class="<?=navActive('/index')?>">Home</a></li>
        <?php endif; ?>
      <?php else: ?>
        <li role="listitem"><a href="<?=$root?>/#features">Features</a></li>
        <li role="listitem"><a href="<?=$root?>/#how-it-works">How it works</a></li>
      <?php endif; ?>
    </ul>

    <!-- Actions -->
    <div class="navbar__actions">
      <!-- Theme Toggle -->
      <button id="theme-toggle" class="btn btn-secondary btn-icon"
              aria-label="Toggle light/dark mode" title="Toggle theme">
        <i class="fa-solid fa-moon" aria-hidden="true" id="theme-icon"></i>
      </button>

      <?php if ($user): ?>
        <!-- User menu -->
        <div style="position:relative;">
          <button id="user-menu-btn" class="btn btn-secondary btn-sm"
                  aria-haspopup="true" aria-expanded="false" aria-controls="user-menu">
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <?= htmlspecialchars($user['name']) ?>
            <i class="fa-solid fa-chevron-down" aria-hidden="true" style="font-size:.7rem"></i>
          </button>
          <ul id="user-menu" role="menu" aria-labelledby="user-menu-btn" hidden
              style="position:absolute;right:0;top:calc(100% + .5rem);background:var(--bg-surface);
                     border:1px solid var(--border);border-radius:var(--radius);min-width:160px;
                     padding:.4rem;z-index:var(--z-dropdown);box-shadow:var(--shadow);">
            <li role="none">
              <span style="display:block;padding:.4rem .75rem;font-size:.75rem;color:var(--txt-muted)">
                Signed in as <strong><?= htmlspecialchars($user['role']) ?></strong>
              </span>
            </li>
            <li role="none" style="border-top:1px solid var(--border);margin:.2rem 0"></li>
            <li role="none">
              <a href="<?=$root?>/auth/logout.php" role="menuitem"
                 style="display:flex;align-items:center;gap:.5rem;padding:.5rem .75rem;
                        text-decoration:none;color:var(--txt-primary);border-radius:var(--radius-sm);
                        font-size:.875rem;transition:all .2s;"
                 onmouseover="this.style.background='var(--bg-card)'"
                 onmouseout="this.style.background=''">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Sign Out
              </a>
            </li>
          </ul>
        </div>
      <?php else: ?>
        <a href="<?=$root?>/auth/login.php"    class="btn btn-secondary btn-sm">Sign In</a>
        <a href="<?=$root?>/auth/register.php" class="btn btn-primary   btn-sm">Get Started</a>
      <?php endif; ?>

      <!-- Hamburger (mobile) -->
      <button class="hamburger" aria-label="Open menu" aria-expanded="false"
              aria-controls="main-nav" id="hamburger" style="margin-left:.25rem">
        <span aria-hidden="true"></span>
        <span aria-hidden="true"></span>
        <span aria-hidden="true"></span>
      </button>
    </div>

  </div>
</nav>
</header>
