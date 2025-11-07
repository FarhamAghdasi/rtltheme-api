<?php
/**
 * =============================================================================
 * RTL-Theme API – Configuration & Constants
 * =============================================================================
 *
 * Central configuration file defining paths, caching behavior, security tokens,
 * and HTTP client settings. All constants are defined once at bootstrap.
 *
 * @package RTLThemeAPI
 * @author  Farham Aghdasi
 * @version 1.1
 */

# ---------------------------------------------------------------------
# 1. Directory Configuration
# ---------------------------------------------------------------------

/**
 * Cache directory for storing HTTP responses.
 * @var string
 */
define('CACHE_DIR', __DIR__ . '/../cache/');

/**
 * Persistent storage directory for author data and HTML exports.
 * @var string
 */
define('STORAGE_DIR', __DIR__ . '/../storage/');

# ---------------------------------------------------------------------
# 2. Ensure Required Directories Exist
# ---------------------------------------------------------------------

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

# ---------------------------------------------------------------------
# 3. Application Constants
# ---------------------------------------------------------------------

/**
 * Cache duration in seconds (30 minutes).
 * @var int
 */
define('CACHE_DURATION', 1800);

/**
 * Maximum number of products to parse per author.
 * @var int
 */
define('MAX_PRODUCTS', 100);

/**
 * List of authorized API tokens (Bearer or query param).
 * Replace with strong, unique tokens in production.
 * @var array<string, bool>
 */
define('ALLOWED_TOKENS', [
    'your-secret-token-here' => true
]);

/**
 * cURL request timeout in seconds.
 * @var int
 */
define('CURL_TIMEOUT', 30);

/**
 * HTTP User-Agent header for web requests.
 * @var string
 */
define('USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
?>