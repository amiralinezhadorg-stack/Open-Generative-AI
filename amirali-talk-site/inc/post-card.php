<?php /** @var array $p @var int $i */ $href = url('post.php?slug=' . rawurlencode($p['slug'])); ?>
<article class="post-card">
  <a class="post-cover" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <?= $p['cover'] ? '<img src="' . e(media($p['cover'])) . '" alt="" loading="lazy">' : cover_placeholder($p['title'], (int)$i) ?>
  </a>
  <div class="post-body">
    <p class="post-meta">
      <?php if ($p['category']): ?><span class="chip"><?= e($p['category']) ?></span><?php endif; ?>
      <time datetime="<?= e(substr($p['created_at'], 0, 10)) ?>"><?= jdate_str($p['created_at']) ?></time>
      <?php if ((int)$p['reading_time'] > 0): ?><span><?= fa((int)$p['reading_time']) ?> دقیقه مطالعه</span><?php endif; ?>
    </p>
    <h3><a href="<?= e($href) ?>"><?= e($p['title']) ?></a></h3>
    <p><?= e($p['excerpt']) ?></p>
  </div>
</article>
