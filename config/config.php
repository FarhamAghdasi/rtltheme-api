<?php
// توکن‌های مجاز
define('ALLOWED_TOKENS', [
    'your-secret-token-here' => true
]);

// تنظیمات CURL
define('CURL_TIMEOUT', 30);
define('USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

// تنظیمات API
define('CACHE_DURATION', 1800); // 30 minutes cache
define('CACHE_DIR', __DIR__ . '/../cache/');
define('MAX_PRODUCTS', 100);

// ایجاد پوشه کش اگر وجود ندارد
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}
?>