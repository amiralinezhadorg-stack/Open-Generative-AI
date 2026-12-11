<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$slug = (string)($_GET['slug'] ?? '');
$p = row('SELECT * FROM posts WHERE slug = ? AND (published = 1 OR ? = 1)', [$slug, is_admin() ? 1 : 0]);
if (!$p) {
    http_response_code(404);
    page_header(['title' => 'مقاله پیدا نشد', 'noindex' => true]);
    echo '<section class="page-hero"><div class="wrap"><h1>این مقاله پیدا نشد</h1><p>ممکن است آدرس اشتباه باشد یا مقاله حذف شده باشد.</p></div></section><div class="page-body"><div class="wrap"><a class="btn btn-yellow" href="' . e(url('blog.php')) . '">رفتن به وبلاگ</a></div></div>';
    page_footer();
    exit;
}

$viewKey = 'viewed_' . $p['id'];
if (empty($_SESSION[$viewKey])) {
    q('UPDATE posts SET views = views + 1 WHERE id = ?', [(int)$p['id']]);
    $_SESSION[$viewKey] = 1;
}

$related = rows('SELECT id, title, slug, excerpt, cover, category, reading_time, created_at FROM posts WHERE published = 1 AND id <> ? ORDER BY (category = ?) DESC, created_at DESC LIMIT 3', [(int)$p['id'], (string)$p['category']]);
$canonical = base_url() . '/post.php?slug=' . rawurlencode($p['slug']);
$shareText = rawurlencode($p['title'] . ' ' . $canonical);

page_header([
    'title' => $p['title'],
    'description' => $p['excerpt'],
    'canonical' => $canonical,
    'og_type' => 'article',
    'image' => $p['cover'] ? base_url() . '/' . $p['cover'] : null,
    'jsonld' => [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $p['title'],
        'description' => $p['excerpt'],
        'datePublished' => date('c', strtotime($p['created_at'])),
        'dateModified' => date('c', strtotime($p['updated_at'] ?: $p['created_at'])),
        'author' => ['@type' => 'Person', 'name' => s('site_name'), 'url' => base_url() . '/'],
        'image' => $p['cover'] ? base_url() . '/' . $p['cover'] : null,
        'mainEntityOfPage' => $canonical,
    ],
]);
?>
<section class="page-hero">
  <div class="narrow">
    <nav class="crumbs" aria-label="مسیر"><a href="<?= e(url('')) ?>">خانه</a><span>/</span><a href="<?= e(url('blog.php')) ?>"><?= e(s('blog_title')) ?></a></nav>
    <h1><?= e($p['title']) ?></h1>
    <div class="post-head-meta">
      <?php if ($p['category']): ?><a class="chip" href="<?= e(url('blog.php?cat=' . rawurlencode($p['category']))) ?>"><?= e($p['category']) ?></a><?php endif; ?>
      <time datetime="<?= e(substr($p['created_at'], 0, 10)) ?>"><?= jdate_str($p['created_at']) ?></time>
      <?php if ((int)$p['reading_time'] > 0): ?><span><?= fa((int)$p['reading_time']) ?> دقیقه مطالعه</span><?php endif; ?>
    </div>
  </div>
</section>

<div class="page-body">
  <article class="narrow">
    <?php if ($p['cover']): ?><div class="post-cover-lg"><img src="<?= e(media($p['cover'])) ?>" alt="<?= e($p['title']) ?>"></div><?php endif; ?>
    <div class="prose"><?= $p['body'] /* sanitized on save */ ?></div>
    <div class="share">
      <span class="hint" style="margin-inline-end:6px">اشتراک‌گذاری:</span>
      <a href="https://t.me/share/url?url=<?= rawurlencode($canonical) ?>&text=<?= rawurlencode($p['title']) ?>" target="_blank" rel="noopener" aria-label="اشتراک در تلگرام"><?= icon('telegram', 20) ?></a>
      <a href="https://wa.me/?text=<?= $shareText ?>" target="_blank" rel="noopener" aria-label="اشتراک در واتساپ"><?= icon('whatsapp', 20) ?></a>
      <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= rawurlencode($canonical) ?>" target="_blank" rel="noopener" aria-label="اشتراک در لینکدین"><?= icon('linkedin', 20) ?></a>
      <button type="button" data-copy="<?= e($canonical) ?>" aria-label="کپی لینک مقاله"><?= icon('link', 20) ?></button>
    </div>
  </article>

  <?php if ($related): ?>
  <section class="wrap" style="margin-top:80px" aria-labelledby="rel-title">
    <?= section_head('مقاله‌های مرتبط', '', 'rel-title') ?>
    <div class="post-grid" style="margin-top:32px">
      <?php foreach ($related as $i => $p) include __DIR__ . '/inc/post-card.php'; ?>
    </div>
  </section>
  <?php endif; ?>
</div>
<?php page_footer();
