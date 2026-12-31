<?php if (!defined('DOCKET')) { exit; } ?>
    </div></main>
  </div>
</div>
<div class="toast-container" id="toastContainer" aria-live="polite"></div>
<div class="gmodal-overlay" id="confirmModal" role="dialog" aria-modal="true">
  <div class="gmodal-box">
    <h3 class="cm-title">Are you sure?</h3>
    <p class="cm-body" style="color:var(--ink-soft);font-size:14px;"></p>
    <div class="gmodal-actions">
      <button class="btn btn-ghost cm-cancel" type="button">Cancel</button>
      <button class="btn btn-primary cm-ok" type="button">Confirm</button>
    </div>
  </div>
</div>
<div class="gmodal-overlay" id="formModal" role="dialog" aria-modal="true"><div class="gmodal-box wide" id="formModalBox"></div></div>
<script>window.DOCKET = <?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php foreach ($scripts ?? ['core.js', 'views-jobs.js', 'views-work.js', 'views-people.js', 'views-phase2.js', 'polish.js'] as $s): ?><script src="<?= e(url('assets/js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
