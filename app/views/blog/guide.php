<?php
$body_class = 'blog-page';
require VIEWS_PATH . '/layouts/header.php';
$blog_header_label = 'ELLCY Blog';
require __DIR__.'/header.php';
$schema = ['@context'=>'https://schema.org','@graph'=>[
    ['@type'=>'BlogPosting','headline'=>$guide['title'],'description'=>$guide['summary'],
     'mainEntityOfPage'=>$canonical_url,'inLanguage'=>'en-IN',
     'author'=>['@type'=>'Organization','name'=>'ELLCY','url'=>APP_URL]],
    ['@type'=>'BreadcrumbList','itemListElement'=>[
        ['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>APP_URL.'/'],
        ['@type'=>'ListItem','position'=>2,'name'=>'Blog','item'=>APP_URL.'/blog'],
        ['@type'=>'ListItem','position'=>3,'name'=>$guide['title'],'item'=>$canonical_url]
    ]]
]];
?>
<script type="application/ld+json"><?= json_encode($schema,JSON_HEX_TAG|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) ?></script>
<main>
  <div class="article-hero">
    <div class="blog-shell">
      <nav aria-label="Breadcrumb"><a href="<?= APP_URL ?>/">Home</a> / <a href="<?= APP_URL ?>/blog">Blog</a> / <?= Security::e($guide['topic']) ?></nav>
      <h1><?= Security::e($guide['title']) ?></h1>
      <p><?= Security::e($guide['summary']) ?></p>
    </div>
  </div>
  <div class="article-layout blog-shell">
    <article class="article-body">
      <p class="lead"><?= Security::e($guide['lead']) ?></p>
      <?php foreach ($guide['sections'] as $heading=>$paragraphs): ?>
        <h2><?= Security::e($heading) ?></h2>
        <?php foreach ($paragraphs as $paragraph): ?>
          <p><?= Security::e($paragraph) ?></p>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <section class="article-callout">
        <h2 style="margin-top:0">Plan with ELLCY</h2>
        <ul>
        <?php foreach ($guide['links'] as $label=>$path): ?>
          <li><a href="<?= APP_URL . Security::e($path) ?>"><?= Security::e($label) ?></a></li>
        <?php endforeach; ?>
        </ul>
      </section>
    </article>
    <aside class="article-toc">
      <h2>More wedding guides</h2>
      <?php foreach ($guides as $key=>$other): if ($key===$slug) continue; ?>
        <a href="<?= APP_URL ?>/blog/<?= Security::e($key) ?>"><?= Security::e($other['title']) ?></a>
      <?php endforeach; ?>
      <a href="<?= APP_URL ?>/blog/complete-wedding-event-planning-chennai">Complete Chennai planning guide</a>
    </aside>
  </div>
</main>
<?php require VIEWS_PATH . '/layouts/footer.php'; ?>
