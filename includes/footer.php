<!-- Footer -->
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <!-- Col 1 -->
      <div class="footer-col">
        <a href="/" class="site-logo" style="color: #FFFFFF;">
          <span class="logo-badge" style="background-color: var(--gold-accent);">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#FAF8F4" stroke-width="1.8">
              <path d="M5 13.5C5 11.5 7 10 12 10C17 10 19 11.5 19 13.5V17C19 18 18.2 18.8 17.2 18.8H6.8C5.8 18.8 5 18 5 17V13.5Z" />
              <path d="M7.5 10V7.8C7.5 6.8 8.3 6 9.3 6H14.7C15.7 6 16.5 6.8 16.5 7.8V10" />
            </svg>
          </span>
          <span class="logo-text">DreamSheets</span>
        </a>
        <p style="font-size: 0.85rem; color: #D8D3C8; margin-top: 1rem; line-height: 1.6; max-width: 320px;">
          Thoughtfully woven combed cotton bedsheets, dohars, cushions, towels, and home furnishings designed for serene comfort across Indian homes.
        </p>
      </div>

      <!-- Col 2 -->
      <div class="footer-col">
        <h4><?php echo t('footer_collections', 'Collections'); ?></h4>
        <ul class="footer-collections-grid">
          <li><a href="/collections/double-bed">Double Bed</a></li>
          <li><a href="/collections/single-bedsheet">Single Bedsheet</a></li>
          <li><a href="/collections/kids-bedsheet">Kids Bedsheet</a></li>
          <li><a href="/collections/dewan-set">Dewan Set</a></li>
          <li><a href="/collections/dohar-blanket">Dohar / Blanket</a></li>
          <li><a href="/collections/comforter">Comforter</a></li>
          <li><a href="/collections/quilts-razai">Quilts / Razai</a></li>
          <li><a href="/collections/top-sheet">Top Sheet</a></li>
          <li><a href="/collections/cushion-pillow-cover">Cushion &amp; Pillow Cover</a></li>
          <li><a href="/collections/cushion-pillow">Cushion &amp; Pillow</a></li>
          <li><a href="/collections/towels-napkins">Towels &amp; Napkins</a></li>
          <li><a href="/collections/doormats">Doormats</a></li>
          <li><a href="/collections/curtains">Curtains</a></li>
        </ul>
      </div>

      <!-- Col 3 -->
      <div class="footer-col">
        <h4><?php echo t('footer_care', 'Customer Care'); ?></h4>
        <ul>
          <li><a href="/about"><?php echo t('footer_about', 'About DreamSheets'); ?></a></li>
          <li><a href="/faq.php"><?php echo t('footer_faq', 'Frequently Asked Questions'); ?></a></li>
          <li><a href="/policy.php?type=shipping"><?php echo t('footer_shipping', 'Shipping Policy'); ?></a></li>
          <li><a href="/policy.php?type=returns"><?php echo t('footer_returns', 'Returns & Refunds'); ?></a></li>
          <li><a href="/policy.php?type=privacy"><?php echo t('footer_privacy', 'Privacy Policy'); ?></a></li>
        </ul>
      </div>

      <!-- Col 4: Contact Us -->
      <div class="footer-col">
        <h4><?php echo t('footer_contact_us', 'Contact Us'); ?></h4>
        <ul class="footer-contact-list">
          <li>
            <span class="contact-label"><?php echo t('footer_email_label', 'E-mail:'); ?></span>
            <a href="mailto:support@dreamsheets.in">support@dreamsheets.in</a>
          </li>
          <li>
            <span class="contact-label"><?php echo t('footer_call_label', 'Call Us:'); ?></span>
            <a href="tel:+919582024600">+91 9582024600</a>
          </li>
          <li>
            <span class="contact-label"><?php echo t('footer_whatsapp_label', 'WhatsApp:'); ?></span>
            <a href="https://wa.me/919582024600" target="_blank" rel="noopener">+91 9582024600</a>
          </li>
          <li>
            <span class="contact-label"><?php echo t('footer_address_label', 'Address:'); ?></span>
            <span class="contact-address">B120, Mall Rd, Greenfield Colony Block B, Sector 43, Faridabad, Haryana 121010</span>
          </li>
        </ul>
      </div>

      <!-- Col 5: Newsletter -->
      <div class="footer-col">
        <h4><?php echo t('footer_stay_inspired', 'Stay Inspired'); ?></h4>
        <p style="font-size: 0.85rem; color: #D8D3C8; margin-bottom: 0.85rem;">
          <?php echo t('footer_news_note', 'Subscribe for early access to seasonal cotton drops & bedroom styling guides.'); ?>
        </p>
        <form id="footerNewsletterForm" style="display: flex; gap: 0.5rem;" onsubmit="handleFooterNewsletter(event)">
          <input type="email" id="footerNewsletterEmail" required placeholder="<?php echo htmlspecialchars(t('news_placeholder', 'Your email address')); ?>" style="flex: 1; padding: 0.5rem 0.85rem; border-radius: 999px; border: 1px solid rgba(255,255,255,0.2); background: rgba(255,255,255,0.08); color: #fff; font-size: 0.8rem; outline: none;">
          <button type="submit" class="btn-primary" style="padding: 0.5rem 1rem; font-size: 0.75rem; background-color: var(--gold-accent); border-color: var(--gold-accent);"><?php echo t('footer_join', 'Join'); ?></button>
        </form>
      </div>
    </div>

    <div class="footer-bottom" style="justify-content: center; text-align: center;">
      <p>&copy; <?php echo date('Y'); ?> DreamSheets Home Furnishings. <?php echo t('footer_rights', 'All rights reserved.'); ?></p>
    </div>
  </div>
</footer>

<script>
async function handleFooterNewsletter(e) {
    e.preventDefault();
    const email = document.getElementById('footerNewsletterEmail').value;
    try {
        const res = await fetch('/api/newsletter.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, source: 'footer' })
        });
        const data = await res.json();
        if (window.showToast) window.showToast(data.message || 'Subscribed!');
        document.getElementById('footerNewsletterEmail').value = '';
    } catch {
        if (window.showToast) window.showToast('Unable to subscribe. Try again.');
    }
}
</script>

<script src="/public/js/app.js"></script>
<script src="/public/assets/js/locale-selector.js"></script>
</body>
</html>
