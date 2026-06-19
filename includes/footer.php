<?php $root = '/accessform'; ?>
<!-- Accessibility Toolbar (Fixed bottom-left) -->
<div class="a11y-toolbar" role="complementary" aria-label="Accessibility options">
  <button class="a11y-toolbar__toggle" id="a11y-toggle"
          aria-expanded="false" aria-controls="a11y-panel"
          title="Accessibility Options"
          aria-label="Open accessibility options">
    <i class="fa-solid fa-universal-access" aria-hidden="true"></i>
  </button>
  <div class="a11y-toolbar__panel" id="a11y-panel" hidden role="region" aria-label="Accessibility settings">
    <p class="a11y-toolbar__title">Accessibility</p>

    <div class="a11y-option">
      <span class="a11y-option__label" id="lbl-hc">High Contrast</span>
      <label class="toggle-switch" aria-labelledby="lbl-hc">
        <input type="checkbox" id="toggle-hc" aria-describedby="lbl-hc">
        <span class="toggle-slider"></span>
      </label>
    </div>

    <div class="a11y-option">
      <span class="a11y-option__label" id="lbl-dyslexia">Dyslexia Font</span>
      <label class="toggle-switch" aria-labelledby="lbl-dyslexia">
        <input type="checkbox" id="toggle-dyslexia">
        <span class="toggle-slider"></span>
      </label>
    </div>

    <div class="a11y-option">
      <span class="a11y-option__label" id="lbl-large">Large Text</span>
      <label class="toggle-switch" aria-labelledby="lbl-large">
        <input type="checkbox" id="toggle-large-text">
        <span class="toggle-slider"></span>
      </label>
    </div>

    <div class="a11y-option">
      <span class="a11y-option__label" id="lbl-motion">Reduce Motion</span>
      <label class="toggle-switch" aria-labelledby="lbl-motion">
        <input type="checkbox" id="toggle-motion">
        <span class="toggle-slider"></span>
      </label>
    </div>

  </div>
</div>

<!-- Footer -->
<footer style="background:var(--bg-surface);border-top:1px solid var(--border);
               padding:2.5rem 0;margin-top:auto;" role="contentinfo">
  <div class="container">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:2rem;margin-bottom:2rem;">
      <div>
        <div class="navbar__logo" style="margin-bottom:.75rem;display:flex;align-items:center;gap:.5rem;text-decoration:none;">
          <span class="navbar__logo-icon" aria-hidden="true">A</span>
          <span style="font-weight:800;font-size:1.1rem;color:var(--txt-primary)">AccessForm</span>
        </div>
        <p style="font-size:.85rem;max-width:220px;">An accessible survey builder built to WCAG 2.1 standards.</p>
      </div>
      <div>
        <h3 style="font-size:.8rem;text-transform:uppercase;letter-spacing:.07em;color:var(--txt-muted);margin-bottom:.75rem;">Product</h3>
        <ul style="list-style:none;display:flex;flex-direction:column;gap:.5rem;">
          <li><a href="<?=$root?>/#features"    style="font-size:.875rem;color:var(--txt-secondary);text-decoration:none;" onmouseover="this.style.color='var(--clr-primary-lt)'" onmouseout="this.style.color='var(--txt-secondary)'">Features</a></li>
          <li><a href="<?=$root?>/auth/register.php" style="font-size:.875rem;color:var(--txt-secondary);text-decoration:none;" onmouseover="this.style.color='var(--clr-primary-lt)'" onmouseout="this.style.color='var(--txt-secondary)'">Sign Up Free</a></li>
        </ul>
      </div>
      <div>
        <h3 style="font-size:.8rem;text-transform:uppercase;letter-spacing:.07em;color:var(--txt-muted);margin-bottom:.75rem;">Accessibility</h3>
        <ul style="list-style:none;display:flex;flex-direction:column;gap:.5rem;">
          <li><a href="https://www.w3.org/WAI/WCAG21/quickref/" target="_blank" rel="noopener" style="font-size:.875rem;color:var(--txt-secondary);text-decoration:none;" onmouseover="this.style.color='var(--clr-primary-lt)'" onmouseout="this.style.color='var(--txt-secondary)'">WCAG 2.1 Guide <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:.7rem" aria-hidden="true"></i></a></li>
          <li><a href="https://www.w3.org/WAI/ARIA/apg/" target="_blank" rel="noopener" style="font-size:.875rem;color:var(--txt-secondary);text-decoration:none;" onmouseover="this.style.color='var(--clr-primary-lt)'" onmouseout="this.style.color='var(--txt-secondary)'">ARIA Patterns <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:.7rem" aria-hidden="true"></i></a></li>
        </ul>
      </div>
    </div>
    <hr class="divider">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
      <p style="font-size:.8rem;">© <?= date('Y') ?> AccessForm. Built with accessibility-first design.</p>
      <p style="font-size:.8rem;display:flex;align-items:center;gap:.4rem;">
        <i class="fa-solid fa-universal-access" aria-hidden="true" style="color:var(--clr-primary)"></i>
        WCAG 2.1 AA Compliant
      </p>
    </div>
  </div>
</footer>

<!-- Core JS -->
<script src="<?=$root?>/assets/js/main.js"></script>
</body>
</html>
