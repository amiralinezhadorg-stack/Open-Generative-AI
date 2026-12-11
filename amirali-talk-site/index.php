<?php
if (PHP_VERSION_ID < 80000) {
    header('Content-Type: text/html; charset=utf-8');
    exit('<div dir="rtl" style="font-family:tahoma;max-width:560px;margin:60px auto;line-height:2">'
        . '<h2>نسخه‌ی PHP هاست قدیمی است</h2>'
        . '<p>نسخه‌ی فعلی: ' . PHP_VERSION . '. این سایت به PHP نسخه‌ی ۸ یا بالاتر نیاز دارد.</p>'
        . '<p>در کنترل پنل هاست، بخش <b>Select PHP Version</b> (یا «انتخاب نسخه PHP») را باز کن، نسخه‌ی ۸.۱ یا ۸.۲ را انتخاب کن و این صفحه را دوباره باز کن.</p></div>');
}
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$courses = rows('SELECT * FROM courses WHERE active = 1 ORDER BY sort, id LIMIT 2');
$types = rows('SELECT * FROM consult_types WHERE active = 1 ORDER BY sort, id');
$posts = rows('SELECT id, title, slug, excerpt, cover, category, reading_time, created_at FROM posts WHERE published = 1 ORDER BY created_at DESC LIMIT 3');
$testimonials = rows('SELECT * FROM testimonials WHERE active = 1 ORDER BY sort, id');

$stats = [];
for ($i = 1; $i <= 4; $i++) {
    if (s("stat{$i}_value") !== '') $stats[] = [s("stat{$i}_value"), s("stat{$i}_label")];
}

$sameAs = array_values(array_filter(array_map('social_url', array_keys(social_networks()))));
page_header([
    'home' => true,
    'body_class' => 'home',
    'canonical' => base_url() . '/',
    'jsonld' => [
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => s('site_name'),
        'description' => s('seo_description'),
        'url' => base_url() . '/',
        'image' => s('hero_image') ? base_url() . '/' . s('hero_image') : null,
        'sameAs' => $sameAs,
    ],
]);
?>

<section class="hero" aria-labelledby="hero-title">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1 id="hero-title" class="hero-title"><?= e(s('hero_title')) ?></h1>
      <p class="hero-text"><?= e(s('hero_text')) ?></p>
      <div class="hero-actions">
        <a class="btn btn-black" href="<?= e(url('booking.php')) ?>"><?= icon('calendar', 18) ?> <?= e(s('hero_cta_primary')) ?></a>
        <?php if (s('show_courses') === '1' && $courses): ?>
          <a class="btn btn-ghost-dark" href="#courses"><?= e(s('hero_cta_secondary')) ?></a>
        <?php endif; ?>
      </div>
      <?php $heroSoc = social_list('hero-socials', true); if ($heroSoc): ?>
        <div class="hero-follow">
          <span><?= e(s('hero_social_label')) ?></span>
          <?= $heroSoc ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="hero-visual">
      <div class="arch">
        <span class="arch-q" aria-hidden="true"></span>
        <?php if (s('hero_image')): ?>
          <img class="arch-img" src="<?= e(media(s('hero_image'))) ?>" alt="<?= e(s('site_name')) ?>" width="560" height="700" fetchpriority="high">
        <?php else: ?>
          <div class="arch-ph" aria-hidden="true"><span class="d1"></span><span class="d2"></span><span class="bar"></span></div>
        <?php endif; ?>
      </div>
      <?php if (s('hero_badge_value')): ?>
        <div class="hero-badge">
          <strong><?= e(fa(s('hero_badge_value'))) ?></strong>
          <span><?= e(s('hero_badge_label')) ?></span>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if (s('show_stats') === '1' && $stats): ?>
<section class="stats-sec" aria-label="آمار">
  <div class="wrap">
    <dl class="stats">
      <?php foreach ($stats as [$v, $l]): ?>
        <div class="stat"><dt><?= e($l) ?></dt><dd><?= e(fa($v)) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </div>
</section>
<?php endif; ?>

<?php if (s('show_about') === '1'): ?>
<section class="sec about" id="about" aria-labelledby="about-title">
  <div class="wrap about-grid">
    <div class="about-copy">
      <?= section_head(s('about_title'), '', 'about-title') ?>
      <p class="about-lead"><?= e(s('about_lead')) ?></p>
      <div class="prose-dark"><?= nl2p(s('about_text')) ?></div>
      <?php if ($pts = lines(s('about_points'))): ?>
        <ul class="ticks">
          <?php foreach ($pts as $p): ?><li><?= icon('check', 18) ?><?= e($p) ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <div class="about-media">
      <figure class="about-img a1">
        <?= s('about_image') ? '<img src="' . e(media(s('about_image'))) . '" alt="' . e(s('about_title')) . '" loading="lazy">' : cover_placeholder(s('about_title'), 0) ?>
      </figure>
      <figure class="about-img a2">
        <?= s('about_image2') ? '<img src="' . e(media(s('about_image2'))) . '" alt="" loading="lazy">' : cover_placeholder('', 1) ?>
      </figure>
      <span class="about-spark" aria-hidden="true"><?= icon('spark', 56) ?></span>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (s('show_ticker') === '1' && ($words = lines(s('ticker_words')))): ?>
<div class="ticker" aria-hidden="true">
  <div class="ticker-track">
    <?php for ($r = 0; $r < 4; $r++): foreach ($words as $w): ?>
      <span><?= e($w) ?></span><?= icon('spark', 22) ?>
    <?php endforeach; endfor; ?>
  </div>
</div>
<?php endif; ?>

<?php if (s('show_courses') === '1' && $courses): ?>
<section class="sec courses" id="courses" aria-labelledby="courses-title">
  <div class="wrap">
    <?= section_head(s('courses_title'), s('courses_text'), 'courses-title') ?>
    <div class="course-grid">
      <?php foreach ($courses as $i => $c): $hasSale = $c['sale_price'] > 0 && $c['sale_price'] < $c['price']; ?>
        <article class="course">
          <a class="course-cover" href="<?= e(url('course.php?slug=' . rawurlencode($c['slug']))) ?>" tabindex="-1" aria-hidden="true">
            <?= $c['image'] ? '<img src="' . e(media($c['image'])) . '" alt="" loading="lazy">' : cover_placeholder($c['title'], $i + 1) ?>
            <?php if ($c['badge']): ?><span class="course-badge"><?= e($c['badge']) ?></span><?php endif; ?>
          </a>
          <div class="course-body">
            <h3><a href="<?= e(url('course.php?slug=' . rawurlencode($c['slug']))) ?>"><?= e($c['title']) ?></a></h3>
            <p><?= e($c['summary']) ?></p>
            <?php if ($f = lines((string)$c['features'])): ?>
              <ul class="ticks ticks-sm"><?php foreach (array_slice($f, 0, 4) as $x): ?><li><?= icon('check', 16) ?><?= e($x) ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
            <div class="course-foot">
              <div class="price">
                <?php if ($hasSale): ?><del><?= money($c['price']) ?></del><strong><?= money($c['sale_price']) ?></strong>
                <?php else: ?><strong><?= $c['price'] > 0 ? money($c['price']) : 'رایگان' ?></strong><?php endif; ?>
              </div>
              <a class="btn btn-yellow" href="<?= e(url('course.php?slug=' . rawurlencode($c['slug']))) ?>">جزئیات و خرید</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (s('show_consult') === '1' && $types): ?>
<section class="sec consult" id="consult" aria-labelledby="consult-title">
  <div class="wrap consult-panel">
    <div class="consult-copy">
      <?= section_head(s('consult_title'), s('consult_text'), 'consult-title') ?>
      <ol class="steps">
        <li><strong>زمان را انتخاب کن</strong><span>روز و ساعت خالی را از تقویم بردار و فرم را پر کن.</span></li>
        <li><strong>کارت‌به‌کارت کن</strong><span>مبلغ را واریز کن و تصویر فیش را بارگذاری کن.</span></li>
        <li><strong>لینک جلسه را بگیر</strong><span>بعد از تأیید، لینک جلسه در صفحه‌ی پیگیری فعال می‌شود.</span></li>
      </ol>
    </div>
    <div class="consult-types">
      <?php foreach ($types as $t): ?>
        <a class="ctype" href="<?= e(url('booking.php?type=' . (int)$t['id'])) ?>">
          <span class="ctype-dur"><?= icon('clock', 18) ?> <?= fa((int)$t['duration']) ?> دقیقه</span>
          <strong><?= e($t['title']) ?></strong>
          <span class="ctype-desc"><?= e($t['description']) ?></span>
          <span class="ctype-foot"><b><?= money($t['price']) ?></b><span class="ctype-go">انتخاب زمان <?= icon('arrow', 18) ?></span></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (s('show_blog') === '1' && $posts): ?>
<section class="sec blog-sec" aria-labelledby="blog-title">
  <div class="wrap">
    <div class="sec-row">
      <?= section_head(s('blog_title'), s('blog_text'), 'blog-title') ?>
      <a class="link-more" href="<?= e(url('blog.php')) ?>">همه‌ی مقاله‌ها <?= icon('arrow', 18) ?></a>
    </div>
    <div class="post-grid">
      <?php foreach ($posts as $i => $p) include __DIR__ . '/inc/post-card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (s('show_testimonials') === '1' && $testimonials): ?>
<section class="sec testi-sec" aria-labelledby="testi-title">
  <div class="wrap">
    <div class="sec-row">
      <?= section_head(s('testimonials_title'), '', 'testi-title') ?>
      <div class="slider-nav">
        <button type="button" class="round-btn" data-slide="-1" aria-label="قبلی"><?= icon('chev-r', 20) ?></button>
        <button type="button" class="round-btn" data-slide="1" aria-label="بعدی"><?= icon('chev-l', 20) ?></button>
      </div>
    </div>
    <div class="testi-track" data-slider tabindex="0" aria-label="نظرات">
      <?php foreach ($testimonials as $t): ?>
        <figure class="testi">
          <?= icon('quote', 28) ?>
          <blockquote><?= e($t['text']) ?></blockquote>
          <figcaption>
            <?php if ($t['avatar']): ?><img src="<?= e(media($t['avatar'])) ?>" alt="" width="48" height="48" loading="lazy"><?php else: ?><span class="avatar-ph"><?= e(mb_substr($t['name'], 0, 1)) ?></span><?php endif; ?>
            <span><strong><?= e($t['name']) ?></strong><small><?= e($t['role']) ?></small></span>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (s('show_cta') === '1'): ?>
<section class="sec cta-sec" aria-labelledby="cta-title">
  <div class="wrap cta">
    <div class="cta-copy">
      <h2 id="cta-title"><?= e(s('cta_title')) ?></h2>
      <p><?= e(s('cta_text')) ?></p>
      <a class="btn btn-yellow btn-lg" href="<?= e(url('booking.php')) ?>"><?= icon('calendar', 20) ?> <?= e(s('cta_button')) ?></a>
    </div>
    <?php if (s('cta_image')): ?>
      <img class="cta-img" src="<?= e(media(s('cta_image'))) ?>" alt="" loading="lazy">
    <?php else: ?>
      <div class="cta-shape" aria-hidden="true"><span></span><span></span></div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php page_footer();
