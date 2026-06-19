<?php
/**
 * AccessForm — Shared HTML Head + Skip Navigation
 * @param string $title   Page-specific title
 * @param array  $extra   Extra CSS files to include
 */
if (!isset($pageTitle)) $pageTitle = 'AccessForm';
if (!isset($extraCSS))  $extraCSS  = [];
if (session_status() === PHP_SESSION_NONE) session_start();

$base = '/accessform';
$root = rtrim($base, '/');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-hc="false" data-dyslexia="false" data-large-text="false" data-reduced-motion="false">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= htmlspecialchars($pageDesc ?? 'AccessForm — WCAG 2.1 compliant accessible survey builder for everyone.') ?>">
  <meta name="theme-color" content="#6366f1">

  <title><?= htmlspecialchars($pageTitle) ?> — AccessForm</title>

  <!-- Preconnect for fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Core CSS -->
  <link rel="stylesheet" href="<?= $root ?>/assets/css/main.css">
  <link rel="stylesheet" href="<?= $root ?>/assets/css/themes.css">

  <!-- Extra CSS (page-specific) -->
  <?php foreach ($extraCSS as $css): ?>
    <link rel="stylesheet" href="<?= $root ?>/assets/css/<?= htmlspecialchars($css) ?>">
  <?php endforeach; ?>

  <!-- Font Awesome icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
        crossorigin="anonymous" referrerpolicy="no-referrer">

  <!-- Favicon -->
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%236366f1'/><text y='24' x='4' font-size='22' font-family='Arial' fill='white' font-weight='900'>A</text></svg>">
</head>
<body>

<!-- Skip Navigation (WCAG 2.4.1) -->
<a class="skip-link" href="#main-content">Skip to main content</a>

<!-- ARIA Live Region for announcements (WCAG 4.1.3) -->
<div id="aria-live" aria-live="polite" aria-atomic="true" class="sr-only" role="status"></div>

<!-- Toast container -->
<div id="toast-container" aria-live="assertive" aria-relevant="additions" role="status"></div>
