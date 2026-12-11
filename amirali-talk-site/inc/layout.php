<?php
// Shared public header/footer.

function social_list(string $class = 'socials', bool $labels = false): string
{
    $out = '';
    foreach (social_networks() as $key => [$label]) {
        $href = social_url($key);
        if ($href === '') continue;
        $out .= '<a class="soc soc-' . $key . '" href="' . e($href) . '" target="_blank" rel="noopener" aria-label="' . e($label) . '" title="' . e($label) . '">'
            . icon($key, 20) . ($labels ? '<span>' . e($label) . '</span>' : '') . '</a>';
    }
    return $out === '' ? '' : '<div class="' . $class . '">' . $out . '</div>';
}

function nav_items(): array
{
    $items = [['', 'خانه']];
    if (s('show_about') === '1') $items[] = ['#about', 'درباره من'];
    if (s('show_courses') === '1') $items[] = ['#courses', 'دوره‌ها'];
    if (s('show_blog') === '1') $items[] = ['blog.php', 'وبلاگ'];
    $items[] = ['track.php', 'پیگیری سفارش'];
    return $items;
}

function page_header(array $meta = []): void
{
    $siteName = s('site_name');
    $title = isset($meta['title']) ? $meta['title'] . ' | ' . $siteName : $siteName . ' | ' . s('site_tagline');
    $desc = $meta['description'] ?? s('seo_description');
    $image = $meta['image'] ?? (s('og_image') ? media(s('og_image')) : url('assets/img/logo-color.png'));
    if ($image && !preg_match('~^https?://~', $image)) $image = base_url() . '/' . ltrim(preg_replace('~^' . preg_quote(url(''), '~') . '~', '', $image), '/');
    $canonical = $meta['canonical'] ?? null;
    $bodyClass = $meta['body_class'] ?? '';
    $isHome = !empty($meta['home']);
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (s('seo_keywords')): ?><meta name="keywords" content="<?= e(s('seo_keywords')) ?>"><?php endif; ?>
<meta name="theme-color" content="#000000">
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<meta property="og:type" content="<?= e($meta['og_type'] ?? 'website') ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e($image) ?>">
<meta property="og:locale" content="fa_IR">
<meta name="twitter:card" content="summary_large_image">
<?php if ($canonical): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(url('assets/fonts/Vazirmatn.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
<?php if (!empty($meta['jsonld'])): ?><script type="application/ld+json"><?= json_encode($meta['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script><?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip" href="#main">رفتن به محتوای اصلی</a>
<?php $soc = social_list('topbar-socials'); if ($soc): ?>
<div class="topbar">
  <div class="wrap topbar-in">
    <span class="topbar-label"><?= e(s('hero_social_label')) ?></span>
    <?= $soc ?>
  </div>
</div>
<?php endif; ?>
<header class="site-head<?= $isHome ? ' on-hero' : '' ?>">
  <nav class="pill" aria-label="منوی اصلی">
    <a class="brand" href="<?= e(url('')) ?>" aria-label="<?= e($siteName) ?> - صفحه اصلی">
      <img src="<?= e(url('assets/img/mark-light.png')) ?>" alt="<?= e($siteName) ?>" width="150" height="35">
    </a>
    <ul class="nav-links" id="nav-links">
      <?php foreach (nav_items() as [$href, $label]): ?>
        <li><a href="<?= e(str_starts_with($href, '#') ? url('') . $href : url($href)) ?>"><?= e($label) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <a class="btn btn-yellow btn-sm nav-cta" href="<?= e(url('booking.php')) ?>"><?= e(s('hero_cta_primary')) ?></a>
    <button class="nav-toggle" type="button" aria-controls="nav-links" aria-expanded="false" aria-label="باز کردن منو"><?= icon('menu', 22) ?></button>
  </nav>
</header>
<main id="main">
<?php
}

function page_footer(): void
{
    $siteName = s('site_name');
    ?>
</main>
<footer class="site-foot">
  <div class="wrap foot-grid">
    <div class="foot-brand">
      <img src="<?= e(url('assets/img/logo-mono.png')) ?>" alt="<?= e($siteName) ?>" width="220" height="69">
      <p><?= e(s('footer_text')) ?></p>
      <?= social_list('foot-socials') ?>
    </div>
    <div>
      <h2 class="foot-h">دسترسی سریع</h2>
      <ul class="foot-list">
        <?php if (s('show_courses') === '1'): ?><li><a href="<?= e(url('') . '#courses') ?>">دوره‌های آموزشی</a></li><?php endif; ?>
        <li><a href="<?= e(url('booking.php')) ?>">رزرو مشاوره</a></li>
        <?php if (s('show_blog') === '1'): ?><li><a href="<?= e(url('blog.php')) ?>">وبلاگ و مقالات</a></li><?php endif; ?>
        <li><a href="<?= e(url('track.php')) ?>">پیگیری سفارش</a></li>
      </ul>
    </div>
    <div>
      <h2 class="foot-h">ارتباط با من</h2>
      <ul class="foot-list">
        <?php if (s('contact_phone')): ?><li><a href="tel:<?= e(en_digits(s('contact_phone'))) ?>"><?= icon('phone', 16) ?> <span dir="ltr"><?= e(fa(s('contact_phone'))) ?></span></a></li><?php endif; ?>
        <?php if (s('contact_email')): ?><li><a href="mailto:<?= e(s('contact_email')) ?>"><?= icon('mail', 16) ?> <?= e(s('contact_email')) ?></a></li><?php endif; ?>
        <?php if (s('contact_address')): ?><li><span><?= icon('pin', 16) ?> <?= e(s('contact_address')) ?></span></li><?php endif; ?>
        <?php foreach (['telegram', 'whatsapp'] as $n): if (social_url($n)): ?>
          <li><a href="<?= e(social_url($n)) ?>" target="_blank" rel="noopener"><?= icon($n, 16) ?> <?= e(social_networks()[$n][0]) ?></a></li>
        <?php endif; endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="wrap foot-bottom">
    <span>© <?= fa(g2j((int)date('Y'), (int)date('n'), (int)date('j'))[0]) ?> <?= e(s('copyright')) ?></span>
  </div>
</footer>
<?php if (s('show_float_contact') === '1' && (social_url('whatsapp') || social_url('telegram'))): ?>
<div class="float-contact">
  <?php if (social_url('telegram')): ?><a class="fc fc-tg" href="<?= e(social_url('telegram')) ?>" target="_blank" rel="noopener" aria-label="پیام در تلگرام"><?= icon('telegram', 24) ?></a><?php endif; ?>
  <?php if (social_url('whatsapp')): ?><a class="fc fc-wa" href="<?= e(social_url('whatsapp')) ?>" target="_blank" rel="noopener" aria-label="پیام در واتساپ"><?= icon('whatsapp', 24) ?></a><?php endif; ?>
</div>
<?php endif; ?>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
<?php
}

/** Section heading with the logo's quarter-circle mark. */
function section_head(string $title, string $text = '', string $id = '', string $tone = 'dark'): string
{
    return '<div class="sec-head sec-head-' . $tone . '"><h2' . ($id ? ' id="' . e($id) . '"' : '') . '><span class="qmark" aria-hidden="true"></span>' . e($title) . '</h2>'
        . ($text !== '' ? '<p>' . e($text) . '</p>' : '') . '</div>';
}

/** Placeholder cover built from the logo's shapes when no image is uploaded. */
function cover_placeholder(string $label, int $seed = 0): string
{
    $variants = ['ph-a', 'ph-b', 'ph-c'];
    return '<div class="ph ' . $variants[$seed % 3] . '" role="img" aria-label="' . e($label) . '"><span></span><span></span><span></span></div>';
}
