<?php
/**
 * DreamSheets - Bedding Journal & Blogs (PHP)
 */

$pageTitle = "Bedding Journal & Guides";
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/header.php';

$articles = [
    [
        'title' => 'Cotton vs. Glaze Cotton vs. Woolen: Which Bedsheet Suits Your Season?',
        'category' => 'Fabric Guide',
        'image' => '/public/images/cat-bedsheet-sets.jpg',
        'excerpt' => 'Learn how weave structure impacts breathability, smoothness, and warmth so you can pick the ideal Flat or Fitted bedsheet for Indian weather.'
    ],
    [
        'title' => 'How to Care for Pure Cotton Bedsheets, Dohars & Razais for Years of Softness',
        'category' => 'Care & Washing',
        'image' => '/public/images/cat-dohar.jpg',
        'excerpt' => 'Simple cold-wash habits, mild liquid detergents, and shade-drying routines that keep cotton supple and colours richly vibrant.'
    ],
    [
        'title' => '5 Effortless Ways to Coordinate Dewan Sets, Cushion Covers & Curtains',
        'category' => 'Styling',
        'image' => '/public/images/cat-dewan-set.jpg',
        'excerpt' => 'Pair pastel cotton bedsheets, festive cushion covers, and breezy cotton curtains to craft a harmonious home sanctuary.'
    ]
];
?>

<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem;">
  <p class="section-subtitle" style="text-align: left;">DREAMSHEETS JOURNAL</p>
  <h1 style="font-family: var(--font-serif); font-size: 2.25rem; font-weight: 600; color: var(--text-dark); margin-top: 0.25rem;">
    Bedding Inspiration &amp; Care Guides
  </h1>

  <div style="display: grid; grid-template-columns: 1fr; gap: 2rem; margin-top: 2.5rem;">
    <style>
      @media (min-width: 768px) {
        .blog-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; }
      }
    </style>
    <div class="blog-grid">
      <?php foreach ($articles as $post): ?>
        <article style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; overflow: hidden; display: flex; flex-direction: column;">
          <div style="aspect-ratio: 4/3; overflow: hidden; background: var(--bg-warm);">
            <img src="<?php echo htmlspecialchars($post['image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
          </div>
          <div style="padding: 1.5rem; display: flex; flex-direction: column; flex: 1;">
            <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--gold-muted); letter-spacing: 0.1em;"><?php echo htmlspecialchars($post['category']); ?></span>
            <h2 style="font-family: var(--font-serif); font-size: 1.15rem; font-weight: 600; margin-top: 0.5rem; line-height: 1.35;"><?php echo htmlspecialchars($post['title']); ?></h2>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.75rem; line-height: 1.6; flex: 1;"><?php echo htmlspecialchars($post['excerpt']); ?></p>
            <a href="/collections/all" style="font-size: 0.8rem; font-weight: 600; color: var(--forest-green); margin-top: 1rem;">Shop Matching Bedding &rarr;</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
