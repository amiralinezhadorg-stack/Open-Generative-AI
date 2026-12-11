<?php
require __DIR__ . '/_layout.php';

// [key, label, type, help]  types: text, textarea, image, toggle, ltr, number, lines
$tabs = [
    'home' => ['صفحه‌ی اول', [
        ['_h', 'بالای صفحه (هیرو)'],
        ['hero_title', 'تیتر اصلی', 'text'],
        ['hero_text', 'متن زیر تیتر', 'textarea'],
        ['hero_cta_primary', 'متن دکمه‌ی اصلی (رزرو مشاوره)', 'text'],
        ['hero_cta_secondary', 'متن دکمه‌ی دوم (دوره‌ها)', 'text'],
        ['hero_image', 'عکس پرتره', 'image', 'بهترین حالت: عکس PNG با پس‌زمینه‌ی حذف‌شده، عمودی، حداقل ۹۰۰ پیکسل عرض.'],
        ['hero_badge_value', 'عدد روی نشان کنار عکس', 'text', 'مثلاً «۵+». خالی بگذاری، نشان نمایش داده نمی‌شود.'],
        ['hero_badge_label', 'متن زیر عدد نشان', 'text', 'مثلاً «سال تجربه»'],
        ['hero_social_label', 'متن کنار آیکون‌های شبکه‌های اجتماعی', 'text'],
        ['_h', 'نوار آمار'],
        ['show_stats', 'نمایش نوار آمار', 'toggle', 'فقط عددهای واقعی وارد کن.'],
        ['stat1_value', 'آمار ۱: عدد', 'text'], ['stat1_label', 'آمار ۱: عنوان', 'text'],
        ['stat2_value', 'آمار ۲: عدد', 'text'], ['stat2_label', 'آمار ۲: عنوان', 'text'],
        ['stat3_value', 'آمار ۳: عدد', 'text'], ['stat3_label', 'آمار ۳: عنوان', 'text'],
        ['stat4_value', 'آمار ۴: عدد', 'text'], ['stat4_label', 'آمار ۴: عنوان', 'text'],
        ['_h', 'نوار متحرک'],
        ['show_ticker', 'نمایش نوار متحرک', 'toggle'],
        ['ticker_words', 'عبارت‌ها (هر خط یک عبارت)', 'lines'],
        ['_h', 'بخش پایانی (دعوت به اقدام)'],
        ['show_cta', 'نمایش بخش پایانی', 'toggle'],
        ['cta_title', 'تیتر', 'text'],
        ['cta_text', 'متن', 'textarea'],
        ['cta_button', 'متن دکمه', 'text'],
        ['cta_image', 'تصویر کنار متن', 'image', 'عکس PNG بدون پس‌زمینه بهتر دیده می‌شود.'],
    ]],
    'about' => ['درباره من', [
        ['show_about', 'نمایش بخش درباره من', 'toggle'],
        ['about_title', 'عنوان بخش', 'text'],
        ['about_lead', 'جمله‌ی اول (درشت)', 'text'],
        ['about_text', 'متن درباره من', 'textarea', 'برای پاراگراف جدید یک خط خالی بگذار.'],
        ['about_points', 'نکته‌های کلیدی (هر خط یک مورد)', 'lines'],
        ['about_image', 'تصویر اول', 'image'],
        ['about_image2', 'تصویر دوم', 'image'],
    ]],
    'sections' => ['بخش‌ها', [
        ['_h', 'دوره‌ها'],
        ['show_courses', 'نمایش بخش دوره‌ها', 'toggle'],
        ['courses_title', 'عنوان', 'text'],
        ['courses_text', 'توضیح', 'textarea'],
        ['_h', 'مشاوره'],
        ['show_consult', 'نمایش بخش مشاوره در صفحه‌ی اول', 'toggle'],
        ['consult_title', 'عنوان', 'text'],
        ['consult_text', 'توضیح', 'textarea'],
        ['_h', 'وبلاگ'],
        ['show_blog', 'نمایش وبلاگ', 'toggle'],
        ['blog_title', 'عنوان', 'text'],
        ['blog_text', 'توضیح', 'text'],
        ['_h', 'نظرات'],
        ['show_testimonials', 'نمایش نظرات', 'toggle'],
        ['testimonials_title', 'عنوان', 'text'],
    ]],
    'social' => ['شبکه‌های اجتماعی', [
        ['social_instagram', 'اینستاگرام', 'ltr', 'لینک کامل یا فقط آیدی، مثلاً amiralitalk'],
        ['social_youtube', 'یوتیوب', 'ltr', 'لینک کامل کانال یا هندل، مثلاً @amiralitalk'],
        ['social_linkedin', 'لینکدین', 'ltr', 'لینک کامل پروفایل یا شناسه‌ی پروفایل'],
        ['social_whatsapp', 'واتساپ', 'ltr', 'شماره موبایل (مثلاً 09121234567) یا لینک wa.me'],
        ['social_telegram', 'تلگرام', 'ltr', 'آیدی (مثلاً amiralitalk) یا لینک t.me'],
        ['social_threads', 'تردز', 'ltr', 'آیدی یا لینک کامل'],
        ['show_float_contact', 'دکمه‌ی شناور واتساپ و تلگرام در گوشه‌ی صفحه', 'toggle'],
    ]],
    'payment' => ['اطلاعات کارت', [
        ['card_number', 'شماره کارت ۱۶ رقمی', 'ltr'],
        ['card_holder', 'نام صاحب کارت', 'text'],
        ['bank_name', 'نام بانک', 'text'],
        ['sheba', 'شماره شبا (اختیاری)', 'ltr'],
        ['payment_note', 'راهنمای پرداخت', 'textarea'],
    ]],
    'contact' => ['تماس و فوتر', [
        ['footer_text', 'متن معرفی در فوتر', 'textarea'],
        ['contact_phone', 'شماره تماس', 'ltr'],
        ['contact_email', 'ایمیل', 'ltr'],
        ['contact_address', 'آدرس', 'text'],
        ['copyright', 'متن کپی‌رایت', 'text'],
    ]],
    'seo' => ['سئو و عمومی', [
        ['site_name', 'نام سایت', 'text'],
        ['site_tagline', 'شعار کوتاه (در عنوان صفحه‌ی اول)', 'text'],
        ['seo_description', 'توضیحات متا (نمایش در گوگل)', 'textarea', 'حدود ۱۵۰ کاراکتر.'],
        ['seo_keywords', 'کلمات کلیدی (با ویرگول)', 'text'],
        ['og_image', 'تصویر اشتراک‌گذاری در شبکه‌ها', 'image', '۱۲۰۰ در ۶۳۰ پیکسل.'],
    ]],
];

$tab = (string)($_GET['tab'] ?? 'home');
if (!isset($tabs[$tab])) $tab = 'home';
[$tabTitle, $fields] = $tabs[$tab];

if (is_post()) {
    csrf_check();
    try {
        foreach ($fields as $f) {
            [$key, , $type] = $f + [2 => ''];
            if ($key === '_h') continue;
            if ($type === 'toggle') { set_setting($key, post($key) ? '1' : '0'); continue; }
            if ($type === 'image') { set_setting($key, handle_image($key, s($key))); continue; }
            $val = $type === 'textarea' || $type === 'lines' ? trim(str_replace("\r\n", "\n", (string)($_POST[$key] ?? ''))) : post($key);
            if ($key === 'card_number') $val = preg_replace('~\D~', '', en_digits($val));
            set_setting($key, $val);
        }
        flash('تغییرات ذخیره شد.');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
    redirect('settings.php?tab=' . $tab);
}

$active = $tab === 'social' ? 'social' : ($tab === 'payment' ? 'payment' : 'settings');
admin_header($tabTitle, $active);
?>
<div class="tabs">
  <?php foreach ($tabs as $k => [$t]): ?><a href="settings.php?tab=<?= $k ?>" class="<?= $k === $tab ? 'on' : '' ?>"><?= e($t) ?></a><?php endforeach; ?>
</div>

<form method="post" enctype="multipart/form-data" class="panel form settings-form">
  <?= csrf_field() ?>
  <?php foreach ($fields as $f):
      $key = $f[0];
      if ($key === '_h') { echo '<h2 class="group">' . e($f[1]) . '</h2>'; continue; }
      [, $label, $type] = $f;
      $help = $f[3] ?? '';
      $val = s($key);
      if ($type === 'image') { echo image_field($key, $val, $label, $help); continue; }
  ?>
    <?php if ($type === 'toggle'): ?>
      <label class="check big"><input type="checkbox" name="<?= e($key) ?>" value="1" <?= $val === '1' ? 'checked' : '' ?>> <?= e($label) ?><?php if ($help): ?> <small class="muted"><?= e($help) ?></small><?php endif; ?></label>
    <?php else: ?>
      <div class="field">
        <label for="f-<?= e($key) ?>"><?= e($label) ?></label>
        <?php if ($type === 'textarea' || $type === 'lines'): ?>
          <textarea id="f-<?= e($key) ?>" name="<?= e($key) ?>" rows="<?= $type === 'lines' ? 4 : 4 ?>"><?= e($val) ?></textarea>
        <?php else: ?>
          <input id="f-<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($val) ?>" <?= $type === 'ltr' ? 'dir="ltr"' : '' ?>>
        <?php endif; ?>
        <?php if ($tab === 'social' && str_starts_with($key, 'social_') && ($u = social_url(substr($key, 7)))): ?>
          <small>لینک نهایی: <a href="<?= e($u) ?>" target="_blank" rel="noopener" dir="ltr"><?= e($u) ?></a></small>
        <?php elseif ($help): ?><small><?= e($help) ?></small><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
  <div class="save-bar"><button class="btn btn-yellow" type="submit">ذخیره‌ی تغییرات</button><a class="link" href="<?= e(url('')) ?>" target="_blank">مشاهده‌ی سایت</a></div>
</form>
<?php admin_footer();
