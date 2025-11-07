<?php
// توکن‌های مجاز
define('ALLOWED_TOKENS', [
    'your-secret-token-here' => true
]);

// تنظیمات CURL
define('CURL_TIMEOUT', 30);
define('USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

define('STORAGE_DIR', __DIR__ . '/../storage/');

// ایجاد پوشه‌های مورد نیاز
$directories = [
    CACHE_DIR,
    STORAGE_DIR,
    STORAGE_DIR . 'authors/',
    STORAGE_DIR . 'html/',
    STORAGE_DIR . 'html/authors/'
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// تنظیمات API
define('CACHE_DURATION', 1800); // 30 minutes cache
define('CACHE_DIR', __DIR__ . '/../cache/');
define('MAX_PRODUCTS', 100);

// ایجاد پوشه کش اگر وجود ندارد
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}
?>