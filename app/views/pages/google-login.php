<?php if (GoogleLogin::enabled()): ?>
  <a href="<?= Security::e(APP_BASE) ?>/login/google?return_to=<?= rawurlencode($return_to) ?>"
     class="google-login">
    <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">
      <path fill="#4285f4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.76h3.57c2.09-1.92 3.27-4.75 3.27-8.09Z"/>
      <path fill="#34a853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.76c-.98.66-2.23 1.05-3.71 1.05-2.86 0-5.29-1.93-6.16-4.53H2.15v2.84A11 11 0 0 0 12 23Z"/>
      <path fill="#fbbc05" d="M5.84 14.1a6.61 6.61 0 0 1 0-4.2V7.06H2.15a11 11 0 0 0 0 9.88Z"/>
      <path fill="#ea4335" d="M12 5.37c1.62 0 3.07.56 4.21 1.65l3.15-3.15A10.55 10.55 0 0 0 12 1a11 11 0 0 0-9.85 6.06L5.84 9.9C6.71 7.3 9.14 5.37 12 5.37Z"/>
    </svg>
    Continue with Google
  </a>
<?php endif; ?>
