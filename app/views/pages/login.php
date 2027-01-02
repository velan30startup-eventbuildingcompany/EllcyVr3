<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <meta name="robots" content="noindex, nofollow"/>
  <title>ELLCY | Login</title>
  <script>
    const fragment = new URLSearchParams(location.hash.slice(1));
    if (fragment.get('type') === 'recovery' && fragment.has('access_token') && !location.search.includes('reset=1')) {
      location.replace(<?= json_encode(APP_BASE . '/login?reset=1') ?> + location.hash);
    } else if (fragment.has('access_token')) {
      history.replaceState(null, '', location.pathname + location.search);
    }
  </script>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars(PUBLIC_URL) ?>/uploads/branding/favicon.svg?v=20261016.2"/>
  <link rel="alternate icon" type="image/png" sizes="32x32" href="<?= htmlspecialchars(PUBLIC_URL) ?>/uploads/branding/favicon-32.png"/>
  <link rel="apple-touch-icon" sizes="180x180" href="<?= htmlspecialchars(PUBLIC_URL) ?>/uploads/branding/apple-touch-icon.png"/>
  <style>
    *{box-sizing:border-box}
    body{margin:0;min-height:100vh;min-height:100svh;display:grid;place-items:center;padding:20px 16px;background:radial-gradient(ellipse at top right,#842ab3,#531379 56%,#210e37);font:16px/1.5 "Segoe UI",system-ui,sans-serif;color:#1b102c}
    .auth-card{width:min(100%,552px);min-width:0;padding:clamp(22px,6vw,48px);background:white;border-radius:28px;box-shadow:0 20px 55px #0003}
    h1{font-size:clamp(25px,5vw,30px);line-height:1.2;letter-spacing:-.045em;margin:0}
    .auth-sub{margin:6px 0 28px;color:#596779;font-size:17px}
    a,h1 span{color:#6a1b9a;text-decoration:none}
    a:hover{text-decoration:underline}
    .auth-label{display:block;font-weight:500;margin-bottom:7px}
    .auth-input,.auth-btn,.google-login{width:100%;min-height:56px;border:1px solid #b9b9b9;border-radius:12px;font:inherit;padding:12px}
    .auth-input{margin-bottom:18px}
    .auth-btn,.google-login{display:flex;align-items:center;justify-content:center;gap:12px;font-weight:600;font-size:clamp(16px,3vw,18px);box-shadow:0 1px 3px #0001;cursor:pointer}
    .auth-btn{background:linear-gradient(#7923a9,#60158e);border-color:#60158e;color:white}
    .auth-btn:hover{background:#54117e}
    .divider{display:flex;align-items:center;gap:16px;color:#626779;margin:20px 0}
    .divider::before,.divider::after{content:"";height:1px;background:#e2dce8;flex:1}
    .password{position:relative}
    .password input{padding-right:52px}
    .password button{position:absolute;right:4px;top:4px;width:48px;height:48px;display:grid;place-items:center;color:#604e6a;background:none;border:none;cursor:pointer}
    .password button[aria-pressed="true"]{color:#6a1b9a;background:#f3e8fc;border-radius:9px}
    .alternate{width:100%;font-size:16px;margin:0 0 4px}
    .google-login{background:white;color:#151b26;border-color:#d7d7d7}
    .google-login:hover{background:#f6f8fa;text-decoration:none}
    :focus-visible{outline:3px solid #7623ab;outline-offset:3px}
    .auth-error{color:#9d2020}
    footer{margin-top:28px;border-top:1px solid #ddd;padding-top:24px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:14px;font-size:15px}
  </style>
</head>
<body>
<main class="auth-card">
  <?php $signup = $signup ?? false; $recovering = !empty($forgot) || !empty($reset); ?>
  <?php if ($recovering): ?>
  <h1>Reset your password</h1>
  <p class="auth-sub" role="status"><?= Security::e($notice ?? ($reset ? 'Choose a new password of at least 8 characters.' : 'Enter your ELLCY account email to receive a reset link.')) ?></p>
  <?php if ($error): ?><p class="auth-error" role="alert"><?= Security::e($error) ?></p><?php endif; ?>
  <form method="post">
    <?= Security::csrfField() ?>
    <?php if ($reset): ?>
      <input type="hidden" name="recovery" id="recovery">
      <label for="new-password">New password</label>
      <input class="auth-input" id="new-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
      <button class="auth-btn" type="submit">Save password</button>
      <script>
        if (fragment.get('type')==='recovery' && fragment.has('access_token')) {
          document.getElementById('recovery').value=fragment.get('access_token');
        } else {
          document.getElementById('recovery').form.hidden=true;
          document.querySelector('.auth-sub').innerHTML='<a href="?forgot=1">Request a fresh reset link</a>';
        }
      </script>
    <?php else: ?>
      <label for="email">Email address</label>
      <input class="auth-input" type="email" id="email" name="email" autocomplete="email" maxlength="150" required>
      <button class="auth-btn" type="submit">Send reset link</button>
    <?php endif; ?>
  </form>
  <footer><a href="<?= Security::e(APP_BASE) ?>/login">Back to login</a></footer>
  <?php else: ?>
  <h1><?= $profile ? 'Your details' : ($signup ? 'Join <span>ELLCY</span>' : 'Log in to <span>ELLCY</span>') ?></h1>
  <?php if ($error): ?><p class="auth-error" role="alert"><?= Security::e($error) ?></p><?php endif; ?>
  <?php if ($profile): ?>
    <p class="auth-sub">We’ll use these details to contact you about your bookings.</p>
    <form method="post" action="<?= Security::e(APP_BASE) ?>/login/profile">
      <input type="hidden" name="csrf" value="<?= Security::e($profile['csrf']) ?>">
      <label class="auth-label" for="name">Full name</label>
      <input class="auth-input auth-field" id="name" name="name" autocomplete="name" maxlength="100" required value="<?= Security::e($profile['name']) ?>">
      <label class="auth-label" for="phone">Mobile number (+91)</label>
      <input class="auth-input auth-field" id="phone" name="phone" type="tel" autocomplete="tel-national" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" placeholder="10-digit mobile number" required value="<?= Security::e(substr($profile['phone'] ?? '',-10)) ?>">
      <button class="auth-btn" type="submit">Save and continue &nbsp; →</button>
    </form>
  <?php elseif (GoogleLogin::enabled()): ?>
    <p class="auth-sub">Manage your event bookings and view your orders.</p>
    <?php require __DIR__ . '/google-login.php'; ?>
    <?php if (SupabaseStore::emailEnabled()): ?>
      <div class="divider">or use email</div>
      <?php if (isset($_GET['verify'])): ?><p role="status">Check your inbox to confirm your email, then log in here.</p><?php endif; ?>
      <form method="post" action="<?= Security::e(APP_BASE) ?>/login<?= $signup ? '?create=1' : '' ?>">
        <?= Security::csrfField() ?>
        <input type="hidden" name="return_to" value="<?= Security::e($return_to) ?>">
        <label class="auth-label" for="email">Email address</label>
        <input class="auth-input" type="email" id="email" name="email" required maxlength="150" autocomplete="username" value="<?= Security::e($email) ?>">
        <label class="auth-label" for="password">Password<?= $signup ? ' (at least 8 characters)' : '' ?></label>
        <div class="password">
          <input class="auth-input" type="password" id="password" name="password" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>" <?= $signup ? 'minlength="8"' : '' ?> maxlength="72" required>
          <button type="button" id="reveal" aria-label="Show password" aria-pressed="false" aria-controls="password">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <button class="auth-btn" type="submit"><?= $signup ? 'Create account' : 'Log in' ?> <span aria-hidden="true">→</span></button>
      </form>
      <script>
        document.getElementById('reveal').addEventListener('click',function(){
          const field=document.getElementById('password');
          const show=field.type==='password';
          field.type=show?'text':'password';
          this.setAttribute('aria-pressed',String(show));
        });
      </script>
      <?php if (!$signup): ?><p><a href="<?= Security::e(APP_BASE) ?>/login?forgot=1">Forgot password?</a></p><?php endif; ?>
      <?php if (isset($_GET['changed'])): ?><p role="status">Password updated. Log in with your new password.</p><?php endif; ?>
    <?php endif; ?>
  <?php else: ?>
    <p class="auth-sub">Sign-in is temporarily unavailable. Please try again later.</p>
  <?php endif; ?>
  <footer>
    <?php if (!$profile && SupabaseStore::emailEnabled()): ?>
      <p class="alternate"><?= $signup ? 'Already registered?' : 'New to ELLCY?' ?>
        <a href="<?= Security::e(APP_BASE) ?>/login?<?= $signup ? '' : 'create=1&amp;' ?>return_to=<?= rawurlencode($return_to) ?>"><strong><?= $signup ? 'Log in' : 'Create account' ?></strong></a>
      </p>
    <?php endif; ?>
    <a href="<?= Security::e(APP_BASE) ?>/">Back to ELLCY</a>
    <?php if ($profile): ?><a href="<?= Security::e(APP_BASE) ?>/logout">Sign out</a><?php endif; ?>
    <a href="<?= Security::e(APP_BASE) ?>/privacy">Privacy policy</a>
  </footer>
  <?php endif; ?>
</main>
</body>
</html>
