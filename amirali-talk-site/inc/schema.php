<?php
// Creates tables (MySQL or SQLite) and seeds sample content.

function install_schema(PDO $pdo, string $driver): void
{
    $id = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $tail = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $text = $driver === 'sqlite' ? 'TEXT' : 'MEDIUMTEXT';

    $tables = [
        "CREATE TABLE IF NOT EXISTS settings (
            k VARCHAR(100) NOT NULL PRIMARY KEY,
            v $text
        )$tail",
        "CREATE TABLE IF NOT EXISTS courses (
            id $id,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(190) NOT NULL,
            summary TEXT,
            description $text,
            features TEXT,
            price INT NOT NULL DEFAULT 0,
            sale_price INT NOT NULL DEFAULT 0,
            image VARCHAR(255),
            badge VARCHAR(100),
            access_link VARCHAR(500),
            sort INT NOT NULL DEFAULT 0,
            active INT NOT NULL DEFAULT 1,
            created_at VARCHAR(19)
        )$tail",
        "CREATE TABLE IF NOT EXISTS consult_types (
            id $id,
            title VARCHAR(255) NOT NULL,
            duration INT NOT NULL DEFAULT 30,
            price INT NOT NULL DEFAULT 0,
            description TEXT,
            sort INT NOT NULL DEFAULT 0,
            active INT NOT NULL DEFAULT 1
        )$tail",
        "CREATE TABLE IF NOT EXISTS orders (
            id $id,
            code VARCHAR(20) NOT NULL,
            kind VARCHAR(10) NOT NULL,
            item_id INT NOT NULL DEFAULT 0,
            item_title VARCHAR(255),
            amount INT NOT NULL DEFAULT 0,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            email VARCHAR(255),
            slot_date VARCHAR(10),
            slot_time VARCHAR(5),
            problem TEXT,
            extra VARCHAR(255),
            receipt VARCHAR(255),
            paid_at VARCHAR(19),
            payer_card VARCHAR(30),
            status VARCHAR(12) NOT NULL DEFAULT 'unpaid',
            delivery_link VARCHAR(500),
            admin_note TEXT,
            created_at VARCHAR(19),
            updated_at VARCHAR(19)
        )$tail",
        "CREATE TABLE IF NOT EXISTS posts (
            id $id,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(190) NOT NULL,
            excerpt TEXT,
            body $text,
            cover VARCHAR(255),
            category VARCHAR(100),
            reading_time INT NOT NULL DEFAULT 0,
            published INT NOT NULL DEFAULT 1,
            views INT NOT NULL DEFAULT 0,
            created_at VARCHAR(19),
            updated_at VARCHAR(19)
        )$tail",
        "CREATE TABLE IF NOT EXISTS testimonials (
            id $id,
            name VARCHAR(255) NOT NULL,
            role VARCHAR(255),
            text TEXT,
            avatar VARCHAR(255),
            sort INT NOT NULL DEFAULT 0,
            active INT NOT NULL DEFAULT 1
        )$tail",
    ];
    foreach ($tables as $sql) $pdo->exec($sql);

    $indexes = [
        'CREATE UNIQUE INDEX ux_orders_code ON orders (code)',
        'CREATE INDEX ix_orders_slot ON orders (slot_date, slot_time)',
        'CREATE INDEX ix_orders_status ON orders (status)',
        'CREATE UNIQUE INDEX ux_posts_slug ON posts (slug)',
        'CREATE UNIQUE INDEX ux_courses_slug ON courses (slug)',
    ];
    foreach ($indexes as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            // already exists
        }
    }
}

function seed_content(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');
    if ((int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO courses (title, slug, summary, description, features, price, sale_price, badge, access_link, sort, active, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            'دوره‌ی اول (نمونه)', 'course-1',
            'توضیح کوتاه دوره را از پنل مدیریت، بخش دوره‌ها بنویس.',
            "این متن نمونه است.\n\nدر این بخش توضیح کامل دوره، سرفصل‌ها و اینکه دوره برای چه کسی مناسب است را بنویس.",
            "دسترسی دائمی به ویدیوها\nتمرین و پروژه‌ی عملی\nپشتیبانی در گروه",
            2900000, 0, 'پرفروش', '', 1, 1, $now,
        ]);
        $st->execute([
            'دوره‌ی دوم (نمونه)', 'course-2',
            'توضیح کوتاه دوره‌ی دوم را از پنل مدیریت تغییر بده.',
            "این متن نمونه است.\n\nسرفصل‌ها، پیش‌نیازها و خروجی دوره را اینجا بنویس.",
            "جلسه‌های ضبط‌شده\nفایل‌های تمرین\nگواهی پایان دوره",
            3900000, 3400000, 'تخفیف ویژه', '', 2, 1, $now,
        ]);
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM consult_types')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO consult_types (title, duration, price, description, sort, active) VALUES (?,?,?,?,?,?)');
        $st->execute(['مشاوره‌ی کوتاه', 30, 900000, 'برای یک سؤال مشخص یا بررسی سریع یک ایده.', 1, 1]);
        $st->execute(['مشاوره‌ی کامل', 60, 1600000, 'بررسی دقیق وضعیت فعلی و طراحی یک برنامه‌ی قدم‌به‌قدم.', 2, 1]);
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO posts (title, slug, excerpt, body, category, reading_time, published, views, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $posts = [
            ['اولین مقاله‌ی وبلاگ (نمونه)', 'first-post', 'این یک مقاله‌ی نمونه است. از پنل مدیریت، بخش وبلاگ، می‌توانی آن را ویرایش یا حذف کنی.', '<p>این یک مقاله‌ی نمونه است. از پنل مدیریت، بخش وبلاگ، می‌توانی متن، تصویر شاخص و دسته‌بندی آن را تغییر بدهی.</p><h2>یک تیتر میانی</h2><p>برای خوانایی بهتر، متن را با تیترهای کوتاه به بخش‌های کوچک تقسیم کن.</p><ul><li>تیترهای کوتاه</li><li>پاراگراف‌های چند خطی</li><li>یک نتیجه‌ی روشن در پایان</li></ul>', 'آموزش', 3],
            ['چطور برای جلسه‌ی مشاوره آماده شویم', 'prepare-for-consultation', 'چند کار ساده قبل از جلسه که باعث می‌شود از وقت مشاوره بیشترین استفاده را ببری.', '<p>قبل از جلسه، سؤال اصلی‌ات را در یک جمله بنویس. هرچه سؤال دقیق‌تر باشد، جلسه هم دقیق‌تر پیش می‌رود.</p><h2>قبل از جلسه</h2><ul><li>وضعیت فعلی‌ات را کوتاه بنویس.</li><li>کارهایی که تا الان امتحان کرده‌ای را فهرست کن.</li><li>نتیجه‌ای که از جلسه انتظار داری را مشخص کن.</li></ul><h2>بعد از جلسه</h2><p>نکته‌ها را همان روز مرور کن و اولین قدم را در ۴۸ ساعت انجام بده.</p>', 'مشاوره', 2],
            ['سه اشتباه رایج در شروع مسیر', 'three-common-mistakes', 'یک یادداشت نمونه درباره‌ی اشتباه‌هایی که سرعت پیشرفت را کم می‌کنند.', '<p>این یادداشت نمونه است و می‌توانی آن را با محتوای خودت جایگزین کنی.</p><h2>۱. شروع بدون هدف مشخص</h2><p>وقتی مقصد روشن نیست، هر مسیری درست به نظر می‌رسد.</p><h2>۲. یادگرفتن بدون اجرا</h2><p>هر چیزی را که یاد می‌گیری، در همان هفته روی یک پروژه‌ی کوچک امتحان کن.</p><h2>۳. مقایسه‌ی مداوم</h2><p>پیشرفت خودت را با نسخه‌ی ماه قبل خودت مقایسه کن.</p>', 'یادداشت', 3],
        ];
        $i = 0;
        foreach ($posts as $p) {
            $d = date('Y-m-d H:i:s', time() - (3 - $i++) * 86400 * 4);
            $st->execute([$p[0], $p[1], $p[2], $p[3], $p[4], $p[5], 1, 0, $d, $d]);
        }
    }
}
