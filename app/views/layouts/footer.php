<footer class="site-footer" role="contentinfo">
  <div class="footer-inner">
    <div class="footer-brand">
      <div class="footer-logo">ELLCY</div>
      <p class="footer-text">Creating unforgettable moments — weddings, birthdays, college events and temple celebrations across Chennai.</p>
    </div>
    <div class="footer-col">
      <h4>Quick Links</h4>
      <ul>
        <li><a href="<?= APP_URL ?>/">Home</a></li>
        <li><a href="<?= APP_URL ?>/services">Event Services</a></li>
        <li><a href="<?= APP_URL ?>/blog">Wedding Planning Blog</a></li>
        <li><a href="<?= APP_URL ?>/booking">Book Now</a></li>
        <li><a href="<?= APP_URL ?>/cart">My Cart</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Contact</h4>
      <p class="footer-contact-item"><?= Security::e($settings['contact_phone'] ?? '+91 123-456-789') ?></p>
      <p class="footer-contact-item"><?= Security::e($settings['contact_email'] ?? 'info@ellcy.in') ?></p>
      <p class="footer-contact-item"><?= Security::e($settings['contact_address'] ?? 'Chennai, Tamil Nadu') ?></p>
    </div>
    <div class="footer-col">
      <h4>Book Your Event</h4>
      <p class="footer-quote-text">Add services to cart and confirm your booking in minutes.</p>
      <a class="footer-enquiry-btn" href="<?= APP_URL ?>/booking">
        <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Book Now
      </a>
    </div>
  </div>
  <section class="ellcy-vendor-cta" aria-label="Sell services on ELLCY">
    <div><span class="ellcy-vendor-kicker">ELLCY for vendors</span><h3>Grow your event business with ELLCY</h3><p>Reach customers, manage enquiries and build a trusted service profile.</p></div>
    <a href="<?= APP_URL ?>/vendor-signup"><i class="fa-solid fa-store" aria-hidden="true"></i> Vendor Sign Up</a>
  </section>
  <div class="footer-divider"></div>
  <div class="footer-bottom">
    <p><span id="year"></span> &copy; ELLCY &mdash; All Rights Reserved.</p>
    <div class="footer-social">
      <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
      <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
      <a href="#" aria-label="Twitter/X"><i class="fab fa-x-twitter"></i></a>
    </div>
  </div>
</footer>

<script>document.getElementById('year').textContent = new Date().getFullYear();</script>
<?php if (empty($skip_data_js)): ?><script src="<?= PUBLIC_URL ?>/js/data.js?v=20261015.3" defer></script><?php endif; ?>
<?php if (empty($minimal_home_scripts)): ?>
<script src="<?= PUBLIC_URL ?>/js/auth.js?v=20261118.1" defer></script>
<script src="<?= PUBLIC_URL ?>/js/cart.js" defer></script>
<script src="<?= PUBLIC_URL ?>/js/booking-date-policy.js?v=20260924.1" defer></script>
<?php else: ?>
<script>
try{var c=JSON.parse(localStorage.getItem('ellcy_cart')||'[]');var n=Array.isArray(c)?c.reduce(function(t,i){return t+Math.max(1,Number(i.quantity)||1)},0):0;document.querySelectorAll('.cart-badge').forEach(function(b){b.textContent=String(n);b.style.display=n?'inline-flex':'none'})}catch(e){}
</script>
<?php endif; ?>
<script src="<?= PUBLIC_URL ?>/js/cart-share.js?v=20261204.1" data-cart-url="<?= Security::e(APP_URL . '/cart') ?>" defer></script>
<?php if (!empty($extra_js)): ?>
  <?php foreach ((array)$extra_js as $js): ?>
  <script src="<?= PUBLIC_URL ?>/js/<?= Security::e($js) ?>?v=20261015.3" defer></script>
  <?php endforeach; ?>
<?php endif; ?>
<?php if (!empty($inline_js)): ?>
<script><?= $inline_js ?></script>
<?php endif; ?>
</body>
</html>
