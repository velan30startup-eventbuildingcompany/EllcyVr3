<?php
$plannerMode=$plannerMode??false;
$e=[Security::class,'e'];
$csrf=Security::csrfField();
$tab=$tab??'bookings';
$tabs=['overview'=>'Overview','services'=>'Services','bookings'=>'Bookings','team'=>'Planners','activity'=>'Activity'];
$title=$plannerMode?'My assignments':$tabs[$tab];
$today=(new DateTime('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
$pretty=fn($slug)=>ucwords(str_replace(['?type=','/','-','.html'],[' / ',' / ',' ',''],$slug));
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $title ?> | ELLCY</title>
<script defer src="<?= PUBLIC_URL ?>/js/operations.js?v=1"></script>
<link href="<?= PUBLIC_URL ?>/css/operations.css?v=1" rel="stylesheet"></head>
<body><header><strong>ELLCY</strong>
<nav><?php if (!$plannerMode): foreach($tabs as $key=>$label): ?>
<a class="<?= $key===$tab?'active':'' ?>" href="?tab=<?= $key ?>"><?= $label ?></a>
<?php endforeach; else: ?>Event planner<?php endif ?></nav>
<form method="post" action="<?= $e(Router::url($plannerMode?'planner':'admin/sign-out')) ?>">
<?= $csrf ?><button name="action" value="out">Sign out</button></form></header>
<main><small><?= $plannerMode?'PLANNER':'ADMIN' ?> &nbsp; / &nbsp; <?= $e($plannerMode?$login:getenv('ELLCY_PANEL_USER')) ?></small>
<h1><?= $title ?></h1>
<?php if (!$plannerMode && in_array($tab,['overview','bookings'],true)): ?>
<form method="post" action="?tab=bookings" style="margin-bottom:20px"><?= $csrf ?>
<button name="export" value="1">Export bookings · CSV</button>
<?php if ($tab==='bookings'): ?>
<button name="test_booking" value="1">Create test booking</button>
<?php endif ?></form>
<?php endif ?>
<?php if(isset($_GET['saved'])): ?><p class="success">Saved. Public page updates can take about 30 seconds.</p><?php endif ?>
<?php if($tab==='overview'):
$days=array_column($metrics,null,'day');$now=$days[$today]??[];
$rows=array_filter($rows,fn($r)=>$r['event_type']!=='TEST · Do not fulfil');
$stats=['Visitors today'=>$now['visitors']??0,'Views today'=>$now['pageviews']??0,'Active · 5 min'=>$now['online']??0,'Bookings'=>count($rows),'Unassigned'=>count(array_filter($rows,fn($r)=>!$r['planner']))]; ?>
<div class="stats"><?php foreach($stats as $k=>$n): ?><section><?= $k ?><b><?= number_format($n) ?></b></section><?php endforeach ?></div>
<section><h2>Traffic & bookings</h2><p>Last 7 days · India time · Visitors are estimated by browser, not individual people.</p>
<?php $max=max([1,...array_column($metrics,'pageviews')]);for($i=6;$i>=0;$i--):
$d=date('Y-m-d',strtotime("$today -$i days"));$v=$days[$d]??[];
$count=count(array_filter($rows,fn($r)=>(new DateTime($r['created_at']))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('Y-m-d')===$d)); ?>
<div class="day"><span><?= date('d M',strtotime($d)) ?></span><progress max="<?= $max ?>" value="<?= $v['pageviews']??0 ?>"></progress>
<span><?= $v['pageviews']??0 ?> views · <?= $v['visitors']??0 ?> visitors · <?= $count ?> bookings</span></div>
<?php endfor ?></section>
<?php endif ?>
<?php if(isset($rows)): ?>
<h2><?= $tab==='overview'?'Recent bookings':'Events' ?></h2>
<?php if(!$rows): ?><section>No bookings yet.</section><?php endif ?>
<?php foreach(array_slice($rows,0,$tab==='overview'?5:null) as $r): ?>
<section><small><?= $e($r['order_ref']) ?> · <?= $e($r['phase']) ?></small>
<h2><?= $e($r['event_type']) ?> · <?= $e($r['event_date']) ?> · ₹<?= number_format((float)$r['total']) ?></h2>
<p><?= $e($r['name']) ?> · <?= $e($r['phone']) ?> · <?= $e($r['venue']) ?></p>
<?php foreach($r['items']??[] as $item): ?><span class="tag"><?= $e($item['title']??$item['name']??'Service') ?> × <?= (int)($item['qty']??1) ?></span><?php endforeach ?>
<p>Planner: <?= $e($r['planner']??'Unassigned') ?> · <?= $e($r['planner_note']) ?></p>
<?php if($tab==='bookings'): ?><form method="post"><?= $csrf ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<?php if($plannerMode): ?><select name="phase" aria-label="Progress"><?php foreach(Operations::PHASES as $phase): ?><option <?= $phase===$r['phase']?'selected':'' ?>><?= $phase ?></option><?php endforeach ?></select>
<input name="note" placeholder="Progress note for admin" maxlength="500" value="<?= $e($r['planner_note']) ?>"><button>Update progress</button>
<?php else: ?><select name="login" required aria-label="Assign planner"><option value="">Choose planner</option>
<?php foreach($team as $p) if($p['active']): ?><option><?= $e($p['login']) ?></option><?php endif ?></select><button>Assign</button>
<?php endif ?></form><?php endif ?></section><?php endforeach ?>
<?php elseif($tab==='team'): ?>
<section><h2>Add a planner</h2><p>New bookings rotate between active planners. Share the <a href="planner">planner login</a> privately. Disabling access does not move existing assignments.</p>
<form method="post"><?= $csrf ?><input required name="login" placeholder="Planner ID" pattern="[a-zA-Z0-9_-]{3,40}" autocomplete="off">
<input required type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" placeholder="Password · 12+ characters"><button>Create planner</button></form></section>
<?php foreach($team as $p): ?><section><form method="post"><?= $csrf ?><input type="hidden" name="login" value="<?= $e($p['login']) ?>">
<strong><?= $e($p['login']) ?></strong> <?= $p['active']?'Active':'Disabled' ?><button name="active" value="<?= (int)!$p['active'] ?>"><?= $p['active']?'Disable':'Activate' ?></button></form></section><?php endforeach ?>
<?php elseif($tab==='activity'): ?>
<section><h2>Latest 200 actions</h2><?php foreach($logs as $log): ?><p><?= $e(date('d M Y H:i',strtotime($log['created_at']))) ?> · <strong><?= $e($log['actor']) ?></strong> · <?= $e($log['action']) ?></p><?php endforeach ?></section>
<?php else: ?>
<div class="workspace"><aside><input type="search" placeholder="Search <?= count($catalog) ?> services" aria-label="Search services">
<?php foreach($catalog as $k=>$c): ?><a class="<?= $slug===$k?'active':'' ?>" href="?tab=services&amp;service=<?= rawurlencode($k) ?>"><?= $e($pretty($k)) ?><?= isset($c['title'])?' · '.$e($c['title']):'' ?></a><?php endforeach ?></aside>
<section><?php if(!$slug): ?><h2>Choose a service</h2><p>Search by category, package or service name to edit pricing, overview and media.</p>
<?php else: ?><a target="_blank" rel="noopener" href="<?= $e(APP_URL.'/services/'.str_replace('?','/?',$slug).(str_contains($slug,'?')||str_ends_with($slug,'.html')?'':'/')) ?>">View public page ↗</a>
<h2><?= $e($pretty($slug)) ?></h2>
<form method="post" enctype="multipart/form-data" class="editor"><?= $csrf ?>
<input type="hidden" name="rev" value="<?= $old['revision']??0 ?>">
<h3>Prices in rupees</h3><div class="prices">
<?php foreach($entry['fields'] as $k=>$f): ?><label><?= $e($f[0]) ?>
<input name="price[<?= $e($k) ?>]" type="number" min="<?= $f[1]===0?0:1 ?>" max="100000000" <?= $k==='quote'?'':'required' ?> value="<?= $e($old['prices'][$k]??$f[1]) ?>"></label><?php endforeach ?></div>
<label>Overview · clear to use the original<textarea rows="7" name="overview" maxlength="12000" placeholder="<?= $e($entry['text']) ?>"><?= $e($old['overview']??'') ?></textarea></label>
<h3>Gallery</h3><p>Adding media replaces the default gallery. Removing an item unpublishes it without deleting the stored file.</p>
<?php foreach($old['media']??[] as $i=>$url): ?><label><input type="checkbox" name="remove[<?= $i ?>]"> Remove item <?= $i+1 ?> · <a href="<?= $e($url) ?>" target="_blank" rel="noopener">Preview ↗</a></label><?php endforeach ?>
<label>Upload photo or video · under 4 MB<input type="file" name="file" accept="image/png,image/jpeg,image/webp,video/mp4,video/webm"></label>
<label>Or add YouTube video<input type="url" name="url" placeholder="https://youtu.be/…"></label>
<label><input type="checkbox" name="hide"> Hide all gallery media</label>
<label><input type="checkbox" name="default"> Restore original gallery</label>
<button>Publish changes</button></form><?php endif ?></section></div>
<?php endif ?></main></body></html>
