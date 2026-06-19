<?php
$pageTitle = 'Accessible Survey Builder';
$pageDesc  = 'AccessForm — A WCAG 2.1 compliant survey builder. Inclusive for all users including those with visual, motor, hearing, or cognitive impairments.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main id="main-content">

  <!-- ── Hero ─────────────────────────────────────────────── -->
  <section class="hero" aria-labelledby="hero-heading">
    <div class="container">
      <div class="hero-badge" role="note">
        <i class="fa-solid fa-universal-access" aria-hidden="true"></i>
        WCAG 2.1 AA Certified
      </div>
      <h1 id="hero-heading" class="animate-fadeup">
        Build Surveys That<br>
        <span class="gradient-text">Everyone Can Use</span>
      </h1>
      <p class="animate-fadeup" style="animation-delay:.1s">
        AccessForm is an accessibility-first survey builder ensuring equal participation
        for users with visual, hearing, motor, or cognitive impairments.
      </p>
      <div class="hero-actions animate-fadeup" style="animation-delay:.2s">
        <a href="/accessform/auth/register.php" class="btn btn-primary btn-lg">
          <i class="fa-solid fa-rocket" aria-hidden="true"></i> Get Started Free
        </a>
        <a href="#features" class="btn btn-secondary btn-lg">
          <i class="fa-solid fa-play" aria-hidden="true"></i> See Features
        </a>
      </div>

      <!-- Stats Row -->
      <div style="display:flex;justify-content:center;gap:3rem;margin-top:3.5rem;flex-wrap:wrap;"
           role="list" aria-label="Key statistics">
        <?php $stats = [['♿','WCAG 2.1 AA','Compliant'],['🎤','Voice','Input Support'],['🌐','Browser','Compatible'],['📊','Accessible','Analytics']]; ?>
        <?php foreach ($stats as $s): ?>
        <div style="text-align:center;" role="listitem">
          <div style="font-size:1.75rem;margin-bottom:.25rem;" aria-hidden="true"><?= $s[0] ?></div>
          <div style="font-size:1rem;font-weight:700;color:var(--txt-primary)"><?= $s[1] ?></div>
          <div style="font-size:.8rem;color:var(--txt-muted)"><?= $s[2] ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ── Features ──────────────────────────────────────────── -->
  <section id="features" aria-labelledby="features-heading" style="padding:5rem 0;">
    <div class="container">
      <div class="text-center mb-lg">
        <h2 id="features-heading">Accessibility at Every Layer</h2>
        <p style="max-width:520px;margin:0 auto;">Every feature is designed and tested against WCAG 2.1 standards.</p>
      </div>
      <div class="grid-3" style="margin-top:2.5rem;">
        <?php
        $features = [
          ['fa-keyboard','rgba(99,102,241,.15)','#818cf8','Keyboard Navigation','Full keyboard-only access with visible focus indicators on every interactive element (WCAG 2.1.1, 2.4.7).'],
          ['fa-ear-listen','rgba(139,92,246,.15)','#a78bfa','Screen Reader Support','ARIA labels, roles, and live regions ensure compatibility with NVDA, JAWS, and VoiceOver (WCAG 4.1.2).'],
          ['fa-circle-half-stroke','rgba(6,182,212,.15)','#67e8f9','High Contrast Themes','7:1 contrast ratio mode plus dyslexia-friendly and large-text modes (WCAG 1.4.3, 1.4.8).'],
          ['fa-microphone','rgba(34,197,94,.15)','#86efac','Voice Input','Web Speech API integration lets respondents answer by speaking instead of typing (WCAG 2.5.1).'],
          ['fa-video','rgba(245,158,11,.15)','#fcd34d','Captions & Sign Language','Embed captioned or sign-language videos per question for hearing-impaired users (WCAG 1.2.2).'],
          ['fa-chart-bar','rgba(239,68,68,.15)','#fca5a5','Accessible Analytics','Charts include text summaries and data-table alternatives for screen readers (WCAG 1.1.1).'],
        ];
        foreach ($features as $f): ?>
        <article class="card card--glow animate-fadeup">
          <div class="feature-icon" style="background:<?=$f[1]?>;color:<?=$f[2]?>" aria-hidden="true">
            <i class="fa-solid <?=$f[0]?>"></i>
          </div>
          <h3><?=$f[3]?></h3>
          <p style="margin-top:.4rem;font-size:.9rem;"><?=$f[4]?></p>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ── How It Works ───────────────────────────────────────── -->
  <section id="how-it-works" aria-labelledby="how-heading"
           style="padding:5rem 0;background:var(--bg-surface);">
    <div class="container">
      <div class="text-center mb-lg">
        <h2 id="how-heading">How It Works</h2>
        <p>Create and share accessible surveys in three steps.</p>
      </div>
      <div class="grid-3" style="margin-top:2rem;text-align:center;">
        <?php $steps = [['1','fa-pen-to-square','Build','Use the drag-and-drop builder to create surveys with any question type. Configure accessibility settings per form.'],['2','fa-share-nodes','Share','Distribute via link, QR code, or SMS. Respondents can answer on web, mobile, or by voice.'],['3','fa-chart-pie','Analyse','View accessible reports with charts, data tables, and export options (CSV, Excel, PDF).']]; ?>
        <?php foreach ($steps as $step): ?>
        <div class="card" style="text-align:center;">
          <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--clr-primary),var(--clr-secondary));
                      display:flex;align-items:center;justify-content:center;
                      color:#fff;font-size:1.3rem;margin:0 auto .75rem;" aria-hidden="true">
            <?= $step[0] ?>
          </div>
          <div style="font-size:1.5rem;margin-bottom:.5rem;" aria-hidden="true">
            <i class="fa-solid <?= $step[1] ?>" style="color:var(--clr-primary-lt)"></i>
          </div>
          <h3><?= $step[2] ?></h3>
          <p style="margin-top:.4rem;font-size:.9rem;"><?= $step[3] ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ── WCAG Compliance Banner ──────────────────────────────── -->
  <section aria-label="WCAG compliance details" style="padding:4rem 0;">
    <div class="container">
      <div class="card" style="background:linear-gradient(135deg,rgba(99,102,241,.12),rgba(139,92,246,.08));
                                border-color:rgba(99,102,241,.3);text-align:center;padding:2.5rem;">
        <h2 style="margin-bottom:.75rem;">Built to WCAG 2.1 Level AA</h2>
        <p style="max-width:560px;margin:0 auto 1.5rem;">Every component is tested against recognised accessibility guidelines. Use our built-in accessibility toolbar to switch themes instantly.</p>
        <div style="display:flex;justify-content:center;gap:1rem;flex-wrap:wrap;">
          <a href="/accessform/auth/register.php" class="btn btn-primary">Start Building</a>
          <a href="https://www.w3.org/WAI/WCAG21/quickref/" target="_blank" rel="noopener"
             class="btn btn-secondary">Read WCAG Guide</a>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
