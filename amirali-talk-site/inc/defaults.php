<?php
// Default values for every editable setting. Anything saved from the admin panel overrides these.

function default_settings(): array
{
    return [
        // general
        'site_name' => 'امیرعلی تاک',
        'site_tagline' => 'آموزش و مشاوره‌ی یک‌به‌یک',
        'seo_description' => 'سایت شخصی امیرعلی تاک: آموزش‌های کاربردی، مقاله‌ها و رزرو مشاوره‌ی یک‌به‌یک.',
        'seo_keywords' => 'امیرعلی تاک, مشاوره, دوره آموزشی, برند شخصی',
        'og_image' => '',

        // hero
        'hero_title' => 'یاد بگیر، بساز، دیده شو.',
        'hero_text' => 'من امیرعلی‌ام. اینجا آموزش‌های کاربردی و مشاوره‌ی یک‌به‌یک پیدا می‌کنی تا کارت را با یک برنامه‌ی روشن جلو ببری.',
        'hero_cta_primary' => 'رزرو مشاوره',
        'hero_cta_secondary' => 'دیدن دوره‌ها',
        'hero_image' => '',
        'hero_badge_value' => '',
        'hero_badge_label' => '',
        'hero_social_label' => 'من را در شبکه‌ها دنبال کن',

        // stats (hidden until real numbers are entered)
        'show_stats' => '0',
        'stat1_value' => '', 'stat1_label' => '',
        'stat2_value' => '', 'stat2_label' => '',
        'stat3_value' => '', 'stat3_label' => '',
        'stat4_value' => '', 'stat4_label' => '',

        // about
        'show_about' => '1',
        'about_title' => 'درباره‌ی من',
        'about_lead' => 'سلام، امیرعلی هستم.',
        'about_text' => "این متن نمونه است و از پنل مدیریت، بخش «درباره من» قابل تغییر است.\n\nاینجا از مسیرت بنویس: از کجا شروع کردی، الان روی چه کاری تمرکز داری و چرا آدم‌ها برای یادگرفتن سراغ تو می‌آیند.",
        'about_points' => "آموزش‌های قدم‌به‌قدم و کاربردی\nمشاوره‌ی یک‌به‌یک و اختصاصی\nپشتیبانی بعد از خرید",
        'about_image' => '',
        'about_image2' => '',

        // ticker
        'show_ticker' => '1',
        'ticker_words' => "آموزش کاربردی\nمشاوره‌ی یک‌به‌یک\nنتیجه‌ی قابل‌اندازه‌گیری\nمسیر روشن",

        // courses
        'show_courses' => '1',
        'courses_title' => 'دوره‌های آموزشی',
        'courses_text' => 'هر دوره با تمرین و پشتیبانی همراه است. بعد از تأیید پرداخت، لینک دسترسی در صفحه‌ی پیگیری سفارش نمایش داده می‌شود.',

        // consultation
        'show_consult' => '1',
        'consult_title' => 'رزرو مشاوره',
        'consult_text' => 'نوع جلسه را انتخاب کن، روز و ساعت را از تقویم بردار و مشکلت را بنویس. بعد از تأیید پرداخت، لینک جلسه برایت فعال می‌شود.',
        'consult_schedule' => json_encode([
            '6' => ['10:00', '11:00', '12:00', '17:00', '18:00'],
            '0' => ['10:00', '11:00', '12:00', '17:00', '18:00'],
            '1' => ['10:00', '11:00', '12:00', '17:00', '18:00'],
            '2' => ['10:00', '11:00', '12:00', '17:00', '18:00'],
            '3' => ['10:00', '11:00', '12:00'],
            '4' => [],
            '5' => [],
        ], JSON_UNESCAPED_UNICODE),
        'consult_blocked' => '',
        'consult_window_days' => '30',
        'consult_min_hours' => '12',
        'consult_hold_minutes' => '60',
        'consult_meeting_link' => '',
        'consult_extra_field' => 'حوزه‌ی کاری',

        // blog
        'show_blog' => '1',
        'blog_title' => 'وبلاگ و مقالات',
        'blog_text' => 'یادداشت‌ها و آموزش‌های کوتاه.',

        // testimonials
        'show_testimonials' => '1',
        'testimonials_title' => 'تجربه‌ی همراهان',

        // final cta
        'show_cta' => '1',
        'cta_title' => 'آماده‌ای شروع کنیم؟',
        'cta_text' => 'یک جلسه‌ی مشاوره رزرو کن تا با هم مسیرت را مشخص کنیم.',
        'cta_button' => 'رزرو مشاوره',
        'cta_image' => '',

        // payment
        'card_number' => '6037000000000000',
        'card_holder' => 'امیرعلی ...',
        'bank_name' => 'بانک ...',
        'sheba' => '',
        'payment_note' => 'مبلغ را دقیقاً به همین کارت واریز کن و تصویر فیش یا اسکرین‌شات پرداخت را بارگذاری کن. بررسی فیش معمولاً کمتر از ۲۴ ساعت طول می‌کشد.',

        // social
        'social_instagram' => '',
        'social_youtube' => '',
        'social_linkedin' => '',
        'social_whatsapp' => '',
        'social_telegram' => '',
        'social_threads' => '',
        'show_float_contact' => '1',

        // footer / contact
        'footer_text' => 'آموزش‌های کاربردی و مشاوره‌ی یک‌به‌یک برای ساختن مسیر حرفه‌ای.',
        'contact_email' => '',
        'contact_phone' => '',
        'contact_address' => '',
        'copyright' => 'تمام حقوق برای امیرعلی تاک محفوظ است.',
    ];
}
