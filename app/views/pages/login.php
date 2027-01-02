<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <meta name="robots" content="noindex, nofollow"/>
  <title>ELLCY | Login</title>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars(PUBLIC_URL) ?>/uploads/branding/favicon.svg?v=20261016.2"/>
  <link rel="alternate icon" type="image/png" sizes="32x32" href="<?= htmlspecialchars(PUBLIC_URL) ?>/uploads/branding/favicon-32.png"/>
  <link rel="apple-touch-icon" sizes="180x180" href="<?= htmlspecialchars(PUBLIC_URL) ?>/uploads/branding/apple-touch-icon.png"/>
  <style>
    *{box-sizing:border-box}
    body{margin:0;min-height:100vh;min-height:100svh;display:grid;place-items:center;padding:20px 16px;background:radial-gradient(ellipse at top right,#12241f,#030807);font:16px/1.5 "Segoe UI",system-ui,sans-serif;color:#182230}
    .auth-card{width:min(100%,552px);min-width:0;padding:clamp(22px,6vw,48px);background:white;border-radius:28px;box-shadow:0 20px 55px #0003}
    h1{font-size:clamp(25px,5vw,30px);line-height:1.2;letter-spacing:-.045em;margin:0}
    .auth-sub{margin:6px 0 28px;color:#596779;font-size:17px}
    a{color:#075dc9;text-decoration:none}
    a:hover{text-decoration:underline}
    .auth-label{display:block;font-weight:500;margin-bottom:7px}
    .auth-input,.auth-btn,.google-login{width:100%;min-height:56px;border:1px solid #b9b9b9;border-radius:12px;font:inherit;padding:12px}
    .auth-input{margin-bottom:18px}
    .auth-btn,.google-login{display:flex;align-items:center;justify-content:center;gap:12px;font-weight:600;font-size:clamp(16px,3vw,18px);box-shadow:0 1px 3px #0001;cursor:pointer}
    .auth-btn{background:linear-gradient(#383838,#202020);border-color:#202020;color:white}
    .google-login{background:white;color:#151b26;border-color:#d7d7d7}
    .google-login:hover{background:#f6f8fa;text-decoration:none}
    :focus-visible{outline:3px solid #306acb;outline-offset:3px}
    .auth-error{color:#9d2020}
    footer{margin-top:28px;border-top:1px solid #ddd;padding-top:24px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:14px;font-size:15px}
  </style>
</head>
<body>
<main class="auth-card">
  <h1><?= $profile ? 'Your details' : 'Log in to ELLCY' ?></h1>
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
  <?php else: ?>
    <p class="auth-sub">Sign-in is temporarily unavailable. Please try again later.</p>
  <?php endif; ?>
  <footer>
    <a href="<?= Security::e(APP_BASE) ?>/">Back to ELLCY</a>
    <?php if ($profile): ?><a href="<?= Security::e(APP_BASE) ?>/logout">Sign out</a><?php endif; ?>
    <a href="<?= Security::e(APP_BASE) ?>/privacy">Privacy policy</a>
  </footer>
</main>
</body>
</html>
