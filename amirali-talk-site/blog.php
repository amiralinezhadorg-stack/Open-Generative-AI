<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$cat = trim((string)($_GET['cat'] ?? ''));
$qs = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 9;

$where = 'published = 1';
$params = [];
if ($cat !== '') { $where .= ' AND category = ?'; $params[] = $cat; }
if ($qs !== '') { $where .= ' AND (title LIKE ? OR excerpt LIKE ?)'; $params[] = "%$qs%"; $params[] = "%$qs%"; }

$total = (int)q("SELECT COUNT(*) FROM posts WHERE $where", $params)->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;
$posts = rows("SELECT id, title, slug, excerpt, cover, category, reading_time, created_at FROM posts WHERE $where ORDER BY created_at DESC LIMIT $per OFFSET $offset", $params);
$cats = rows("SELECT category, COUNT(*) n FROM posts WHERE published = 1 AND category IS NOT NULL AND category <> '' GROUP BY category ORDER BY n DESC");

$link = function (array $over) use ($cat, $qs) {
    $p = array_filter(array_merge(['cat' => $cat, 'q' => $qs], $over), fn($v) => $v !== '' && $v !== null && $v !== 1);
    return url('blog.php' . ($p ? '?' . http_build_query($p) : ''));
};

page_header(['title' => s('blog_title'), 'description' => s('blog_text'), 'canonical' => base_url() . '/blog.php', 'noindex' => $qs !== '']);
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="مسیر"><a href="<?= e(url('')) ?>">خانه</a><span>/</span><span><?= e(s('blog_title')) ?></span></nav>
    <h1><?= e(s('blog_title')) ?></h1>
    <p><?= e(s('blog_text')) ?></p>
  </div>
</section>

<div class="page-body">
  <div class="wrap">
    <div class="blog-tools">
      <nav class="cats" aria-label="دسته‌بندی‌ها">
        <a href="<?= e($link(['cat' => ''])) ?>" class="<?= $cat === '' ? 'on' : '' ?>">همه</a>
        <?php foreach ($cats as $c): ?>
          <a href="<?= e($link(['cat' => $c['category'], 'page' => ''])) ?>" class="<?= $cat === $c['category'] ? 'on' : '' ?>"><?= e($c['category']) ?></a>
        <?php endforeach; ?>
      </nav>
      <form class="search" role="search" method="get" action="<?= e(url('blog.php')) ?>">
        <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
        <label class="sr" for="q">جستجو در مقاله‌ها</label>
        <input id="q" name="q" value="<?= e($qs) ?>" placeholder="جستجو در مقاله‌ها">
        <button type="submit" aria-label="جستجو"><?= icon('search', 18) ?></button>
      </form>
    </div>

    <?php if ($posts): ?>
      <div class="post-grid">
        <?php foreach ($posts as $i => $p) include __DIR__ . '/inc/post-card.php'; ?>
      </div>
      <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="صفحه‌بندی">
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?><span class="on" aria-current="page"><?= fa($i) ?></span>
            <?php else: ?><a href="<?= e($link(['page' => $i])) ?>"><?= fa($i) ?></a><?php endif; ?>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="empty card">
        <p><?= $qs !== '' ? 'مقاله‌ای با این عبارت پیدا نشد. عبارت کوتاه‌تری را امتحان کن.' : 'هنوز مقاله‌ای منتشر نشده است.' ?></p>
        <?php if ($qs !== '' || $cat !== ''): ?><a class="btn btn-ghost" href="<?= e(url('blog.php')) ?>">دیدن همه‌ی مقاله‌ها</a><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php page_footer();
