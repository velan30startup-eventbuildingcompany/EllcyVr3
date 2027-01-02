<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Recent bookings | ELLCY Admin</title>
<style>
body{margin:0;background:#f8f5fc;color:#201331;font:16px system-ui}
header{background:#691b99;color:white;display:flex;align-items:center;justify-content:space-between;padding:16px 5%}
button{border:none;border-radius:8px;padding:10px 16px;color:#691b99;background:white;cursor:pointer;font-weight:700}
main{width:90%;max-width:1180px;margin:48px auto}
section{overflow:auto;background:white;border-radius:16px;padding:12px}
table{width:100%;text-align:left;border-collapse:collapse}
td,th{padding:16px;border-bottom:1px solid #eee;white-space:nowrap}
th{color:#691b99}
</style></head><body>
<header><strong>ELLCY / Admin</strong>
<form method="post" action="<?= Security::e(Router::url('admin/sign-out')) ?>">
<?= Security::csrfField() ?><button>Sign out</button></form></header>
<main><h1>Recent bookings</h1>
<p>Signed in as <?= Security::e(getenv('ELLCY_PANEL_USER')) ?> · Latest 50 bookings</p>
<section>
<?php if ($rows === null): ?>
<p>Bookings are temporarily unavailable. Please refresh to retry.</p>
<?php elseif (!$rows): ?>
<p>No bookings yet.</p>
<?php else: ?>
<table><thead><tr><th>Reference</th><th>Event</th><th>Event date</th><th>Total (₹)</th><th>Status</th></tr></thead>
<tbody><?php foreach ($rows as $row): ?><tr>
<?php foreach (['order_ref','event_type','event_date','total','status'] as $field): ?>
<td><?= Security::e($row[$field] ?? '—') ?></td>
<?php endforeach; ?></tr><?php endforeach; ?></tbody></table>
<?php endif; ?>
</section></main></body></html>
