<?php
$page_title       = 'Wedding & Event Services in Chennai | ELLCY';
$meta_description = 'Discover wedding and event services in Chennai with ELLCY. Explore DJs, Chenda Melam, brass bands, stage décor, photography, catering and more.';
$meta_title       = 'Wedding & Event Services in Chennai | ELLCY';
$preload_image    = PUBLIC_URL . '/uploads/home/service-dj.webp';
$extra_css        = ['home-intro.css?v=20261205.2'];
$minimal_home_scripts = true;
require VIEWS_PATH . '/layouts/header.php';
?>

<!-- HEADER -->
<header class="header" role="banner">
  <div class="header-left">
    <a class="logo" href="<?= APP_URL ?>/" aria-label="ELLCY Home">ELLCY</a>
  </div>
  <div class="header-center desktop-only">
    <div class="search-box" id="desktopSearchTrigger" role="button" tabindex="0"
         aria-label="Open search" aria-haspopup="dialog">
      <i class="fa fa-search" aria-hidden="true"></i>
      <span class="placeholder">Search services, prices, events…</span>
      <span class="search-hint-chips">
        <span class="chip">DJ under ₹20k</span>
        <span class="chip">Wedding stage</span>
        <span class="chip">Band Set</span>
      </span>
    </div>
  </div>
  <div class="header-right home-actions">
    <a id="homeCartBtn" href="<?= APP_URL ?>/cart" class="cart-header-btn" aria-label="View cart">
      <i class="fa-solid fa-cart-shopping"></i>
      <span class="cart-btn-label">Cart</span>
      <span class="cart-badge" style="display:none">0</span>
    </a>
    <a id="homeLogin" href="<?= APP_URL ?>/login?return_to=%2Faccount" class="home-login">
      <i class="fa-solid fa-user" aria-hidden="true"></i><span>Log in</span>
    </a>
  </div>
</header>
<script>
  window.addEventListener('pageshow', function () {
    const link = document.getElementById('homeLogin');
    fetch(<?= json_encode(APP_URL . '/api/auth/me') ?>, {credentials:'same-origin', cache:'no-store'})
      .then(response => response.json())
      .then(user => {
        link.querySelector('span').textContent = user.logged_in ? 'Account' : 'Log in';
        link.href = <?= json_encode(APP_URL) ?> + (user.logged_in ? '/account' : '/login?return_to=%2Faccount');
      })
      .catch(() => { /* The server still resolves the login link. */ });
  });
</script>

<!-- MOBILE SEARCH -->
<div class="mobile-search-below" role="search">
  <div class="search-box" id="mobileSearchTrigger" role="button" tabindex="0"
       aria-label="Open search" aria-haspopup="dialog">
    <i class="fa fa-search" aria-hidden="true"></i>
    <span class="placeholder">Search services or prices…</span>
  </div>
</div>

<main>
<!-- SMART SEARCH PANEL -->
<div class="search-panel" id="searchPanel" role="dialog" aria-modal="true" aria-label="Search" aria-hidden="true">
  <div class="search-header">
    <div class="search-input-wrap">
      <i class="fa fa-search search-icon" aria-hidden="true"></i>
      <input id="searchInput" type="text"
             placeholder="Try: DJ under 20000, Wedding stage, Chenda Melam…"
             autocomplete="off" autocorrect="off" spellcheck="false"
             aria-label="Search services"/>
      <button class="clear-search" id="clearSearch" aria-label="Clear search" hidden>
        <i class="fa fa-times"></i>
      </button>
    </div>
    <button class="close-btn" id="closeSearch" aria-label="Close search">✕</button>
  </div>
  <div class="search-suggestions" id="searchSuggestions">
    <p class="suggest-label">Popular searches</p>
    <div class="suggest-chips">
      <button class="suggest-chip" data-q="DJ under 20000">🎵 DJ under ₹20,000</button>
      <button class="suggest-chip" data-q="stage decoration">🌸 Stage Decoration</button>
      <button class="suggest-chip" data-q="photography">📷 Photography</button>
      <button class="suggest-chip" data-q="chenda melam">🥁 Chenda Melam</button>
      <button class="suggest-chip" data-q="bridal makeup">💄 Bridal Styling</button>
      <button class="suggest-chip" data-q="catering">🙏 Catering</button>
    </div>
  </div>
  <div class="search-results-wrap" id="searchResultsWrap" hidden>
    <p class="results-meta" id="resultsMeta"></p>
    <ul class="results" id="resultsList" role="listbox"></ul>
    <div class="no-results" id="noResults" hidden>
      <i class="fa fa-search-minus"></i>
      <p>No services found. Try different keywords.</p>
    </div>
  </div>
</div>

<!-- EVENT SERVICES CIRCLES -->
<section class="event-category" aria-labelledby="svc-heading">
  <h2 id="svc-heading">Our Event Services</h2>
  <div class="category-scroll" id="categoryContainer" role="list"></div>
</section>

<!-- EVENT CATEGORY TILES -->
<section class="event-services" aria-labelledby="evt-heading">
  <h2 id="evt-heading">Our Event Category</h2>
  <div class="service-grid" id="servicesContainer"></div>
</section>

<section class="ellcy-seo-hero ellcy-seo-hero--bottom" aria-labelledby="ellcy-home-title">
  <div class="ellcy-seo-hero__inner">
    <div class="ellcy-seo-visual">
      <?php if ($introVideo !== ''): ?>
        <video class="ellcy-intro-video" controls playsinline preload="none" aria-label="ELLCY introduction video">
          <source src="<?= Security::e($introVideo) ?>" type="video/mp4"/>
          Your browser does not support this video player.
        </video>
      <?php elseif ($introYouTubeId !== null): ?>
        <iframe class="ellcy-intro-video" width="640" height="360"
          src="https://www.youtube-nocookie.com/embed/<?= Security::e($introYouTubeId) ?>?playsinline=1"
          title="<?= $isSampleVideo ? 'Carefree by Kevin MacLeod — temporary music preview' : 'ELLCY introduction video' ?>"
          loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
        <div class="ellcy-intro-credit">
          <?php if ($isSampleVideo): ?>
            Temporary preview: “Carefree” by <a href="https://www.incompetech.com/music/royalty-free/index.html?isrc=USUAN1400037">Kevin MacLeod</a>
            (<a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>).
          <?php endif; ?>
          <a href="https://www.youtube.com/watch?v=<?= Security::e($introYouTubeId) ?>">Watch on YouTube</a>
        </div>
      <?php endif; ?>
    </div>
    <div class="ellcy-seo-copy">
      <p class="ellcy-seo-kicker">ELLCY — Event Services &amp; Celebration Experiences</p>
      <h1 id="ellcy-home-title">Wedding &amp; Event Services in Chennai</h1>
      <p class="ellcy-seo-tagline">Celebrate Beyond Ordinary.</p>
      <p class="ellcy-seo-lead">Discover trusted professionals and thoughtfully curated experiences for Tamil weddings, receptions and special occasions—from Chenda Melam and brass bands to décor, photography, DJ entertainment, bridal styling and catering.</p>
      <div class="ellcy-seo-actions">
        <a href="<?= APP_URL ?>/services">Explore All Services</a>
        <a class="secondary" href="<?= APP_URL ?>/request-for-call">Plan Your Celebration</a>
      </div>
    </div>
  </div>
</section>
</main>

<?php
$extra_js  = ['script.js'];
require VIEWS_PATH . '/layouts/footer.php';
?>
