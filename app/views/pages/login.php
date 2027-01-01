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
  <link rel="stylesheet" href="<?= htmlspecialchars(APP_BASE) ?>/css/style.css"/>
  <link rel="stylesheet" href="<?= htmlspecialchars(PUBLIC_URL) ?>/css/brand.css?v=20261016.2"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js" defer></script>
  <style>
    body{background:#f4e9ff;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;font-family:'Segoe UI',system-ui,sans-serif;margin:0}
    .auth-card{background:#fff;border-radius:20px;box-shadow:0 20px 60px rgba(106,27,154,.15);padding:44px 36px;width:100%;max-width:400px}
    .auth-logo{font-size:1.9rem;font-weight:900;color:#6a1b9a;letter-spacing:-.04em;text-align:center;margin-bottom:4px;text-decoration:none;display:block}
    .auth-sub{text-align:center;color:#888;font-size:.85rem;margin-bottom:32px}
    .auth-field{margin-bottom:16px}
    .auth-label{display:block;font-weight:700;font-size:.8rem;color:#1a1a2e;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em}
    .auth-input{width:100%;padding:12px 14px;border:1.5px solid #e0d5f0;border-radius:10px;background:#fafafa;font-size:.94rem;font-family:inherit;outline:none;transition:border-color .18s,box-shadow .18s}
    .auth-input:focus{border-color:#6a1b9a;box-shadow:0 0 0 3px rgba(106,27,154,.1);background:#fff}
    .auth-btn{width:100%;padding:13px;background:#6a1b9a;color:#fff;border:none;border-radius:10px;font-family:inherit;font-size:1rem;font-weight:800;cursor:pointer;margin-top:6px;box-shadow:0 4px 16px rgba(106,27,154,.3)}
    .auth-btn:hover{background:#5c1690}
    .auth-error{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;border-radius:8px;padding:10px 14px;font-size:.85rem;margin-bottom:18px}
    *{box-sizing:border-box}
    h1{font-size:1.45rem;text-align:center;margin:24px 0 10px}
    .auth-sub{color:#574e63;line-height:1.55;margin-bottom:22px}
    .auth-footer{display:block;text-align:center;color:#6a1b9a;margin-top:22px}
    @media(max-width:430px){.auth-card{padding:32px 20px}.auth-input{font-size:16px}}
  </style>
</head>
<body>
<main class="auth-card">
  <a class="auth-logo" href="<?= Security::e(APP_BASE) ?>/">ELLCY</a>
  <h1><?= $profile ? 'Your details' : 'Sign in to ELLCY' ?></h1>
  <?php if ($error): ?><p class="auth-error" role="alert"><?= Security::e($error) ?></p><?php endif; ?>
  <?php if ($profile): ?>
    <p class="auth-sub">We’ll use these details to contact you about your bookings.</p>
    <form method="post" action="<?= Security::e(APP_BASE) ?>/login/profile">
      <input type="hidden" name="csrf" value="<?= Security::e($profile['csrf']) ?>">
      <label class="auth-label" for="name">Full name</label>
      <input class="auth-input auth-field" id="name" name="name" autocomplete="name" maxlength="100" required value="<?= Security::e($profile['name']) ?>">
      <label class="auth-label" for="phone">Mobile number (+91)</label>
      <input class="auth-input auth-field" id="phone" name="phone" type="tel" autocomplete="tel-national" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" placeholder="10-digit mobile number" required value="<?= Security::e(substr($profile['phone'] ?? '',-10)) ?>">
      <button class="auth-btn" type="submit">Save and continue</button>
    </form>
    <a class="auth-footer" href="<?= Security::e(APP_BASE) ?>/logout">Sign out</a>
  <?php elseif (GoogleLogin::enabled()): ?>
    <p class="auth-sub">Use your Google account to manage your bookings.</p>
    <?php require __DIR__ . '/google-login.php'; ?>
  <?php else: ?>
    <p class="auth-sub">Sign-in is temporarily unavailable. Please try again later.</p>
  <?php endif; ?>
  <a class="auth-footer" href="<?= Security::e(APP_BASE) ?>/privacy">Privacy policy</a>
  <a class="auth-footer" href="<?= Security::e(APP_BASE) ?>/">Back to ELLCY</a>
</main>
</body>
</html>
