<?php
/**
 * DreamSheets - About Us (PHP)
 */

$pageTitle = "About Us";
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem; max-width: 960px;">
  <div style="text-align: center; max-width: 720px; margin: 0 auto 3rem auto;">
    <p class="section-subtitle">OUR HERITAGE &amp; VALUES</p>
    <h1 style="font-family: var(--font-serif); font-size: 2.75rem; font-weight: 600; color: var(--text-dark); margin-top: 0.35rem;">
      Crafted for Restful Nights
    </h1>
    <p style="font-size: 1rem; color: #4E544E; margin-top: 1rem; line-height: 1.7;">
      At DreamSheets, we believe that a peaceful home begins with extraordinary sleep. We combine thoughtfully selected natural fibres, timeless tailoring and everyday luxury to transform bedroom comfort across India.
    </p>
  </div>

  <div style="aspect-ratio: 16/9; border-radius: 1.75rem; overflow: hidden; margin-bottom: 3.5rem; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
    <img src="/public/images/hero-bedroom.jpg" alt="DreamSheets luxury bedroom" style="width: 100%; height: 100%; object-fit: cover;">
  </div>

  <div style="display: grid; grid-template-columns: 1fr; gap: 2rem;">
    <style>
      @media (min-width: 768px) {
        .about-pillars { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; }
      }
    </style>
    <div class="about-pillars">
      <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.75rem;">
        <h3 style="font-family: var(--font-serif); font-size: 1.25rem; color: var(--forest-green); margin-bottom: 0.5rem;">Pure Cotton &amp; Comfort Craft</h3>
        <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.6;">Combed 100% cotton, glaze cotton, and plush microfibre blends engineered specifically for year-round breathability.</p>
      </div>

      <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.75rem;">
        <h3 style="font-family: var(--font-serif); font-size: 1.25rem; color: var(--forest-green); margin-bottom: 0.5rem;">Refined Tailoring</h3>
        <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.6;">Generous mattress pockets, reinforced border piping, and matching pillowcases for an effortless bedroom drape.</p>
      </div>

      <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.75rem;">
        <h3 style="font-family: var(--font-serif); font-size: 1.25rem; color: var(--forest-green); margin-bottom: 0.5rem;">Direct &amp; Honest</h3>
        <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.6;">Partnering directly with master handloom weavers in Jaipur and Coimbatore to bring boutique luxury directly to your doorstep.</p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
