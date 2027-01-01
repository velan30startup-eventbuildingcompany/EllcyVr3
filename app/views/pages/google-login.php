<?php if (GoogleLogin::available()): ?>
  <a href="<?= Security::e(APP_BASE) ?>/login/google?return_to=<?= rawurlencode($return_to) ?>"
     style="display:block;text-align:center;padding:12px;margin-bottom:20px;border:1px solid #747775;border-radius:24px;background:white;color:#1f1f1f;text-decoration:none;font-weight:600">
    Continue with Google
  </a>
<?php endif; ?>
