<?php
/**
 * =============================================================================
 * RTL-Theme API – Storage Manager
 * =============================================================================
 *
 * Handles persistent storage of author data (JSON) and HTML exports.
 * Includes cache validation and HTML template generation.
 *
 * @package RTLThemeAPI
 * @author  Farham Aghdasi
 * @version 1.1
 */
class StorageManager
{
    private $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?: __DIR__ . '/../storage/';
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }
    }

    /**
     * Save author data as JSON with metadata.
     *
     * @param string $authorUsername Author username
     * @param array $data Author data
     * @return string File path
     */
    public function saveAuthorData(string $authorUsername, array $data): string
    {
        $filename = $this->storageDir . 'authors/' . $authorUsername . '.json';
        $dir = dirname($filename);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $data['last_updated'] = date('Y-m-d H:i:s');
        $data['author_username'] = $authorUsername;

        file_put_contents($filename, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $filename;
    }

    /**
     * Load cached author data.
     *
     * @param string $authorUsername
     * @return array|null Data or null if not exists
     */
    public function loadAuthorData(string $authorUsername): ?array
    {
        $filename = $this->storageDir . 'authors/' . $authorUsername . '.json';
        return file_exists($filename) ? json_decode(file_get_contents($filename), true) : null;
    }

    /**
     * Check if cached author data is still fresh.
     *
     * @param string $authorUsername
     * @param int $maxAgeHours Default: 24 hours
     * @return bool
     */
    public function isAuthorDataUpdated(string $authorUsername, int $maxAgeHours = 24): bool
    {
        $filename = $this->storageDir . 'authors/' . $authorUsername . '.json';
        if (!file_exists($filename)) return false;

        $fileTime = filemtime($filename);
        $maxAge = $maxAgeHours * 3600;
        return (time() - $fileTime) < $maxAge;
    }

    /**
     * Save generated HTML to file.
     *
     * @param string $filename Relative path
     * @param string $htmlContent HTML string
     * @return string Full file path
     */
    public function saveHtmlOutput(string $filename, string $htmlContent): string
    {
        $fullPath = $this->storageDir . 'html/' . $filename;
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($fullPath, $htmlContent);
        return $fullPath;
    }

    /**
     * Generate standalone HTML page for author profile.
     *
     * @param array $authorData Author data
     * @return string Complete HTML
     */
    public function generateAuthorHtml(array $authorData): string
    {
        $html = '<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اطلاعات نویسنده: ' . htmlspecialchars($authorData['basic_info']['name'] ?? '') . '</title>
    <style>
        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .author-header { display: flex; align-items: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #eee; }
        .author-avatar { width: 100px; height: 100px; border-radius: 50%; margin-left: 20px; }
        .author-info h1 { margin: 0 0 10px 0; color: #333; }
        .author-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-card { background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; }
        .stat-value { font-size: 24px; font-weight: bold; color: #007bff; }
        .stat-label { color: #666; margin-top: 5px; }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 30px; }
        .product-card { border: 1px solid #ddd; border-radius: 8px; padding: 15px; background: white; }
        .product-image { width: 100%; height: 150px; object-fit: cover; border-radius: 5px; }
        .product-title { font-weight: bold; margin: 10px 0; color: #333; }
        .product-price { color: #28a745; font-weight: bold; }
        .last-updated { text-align: left; color: #888; font-size: 12px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="author-header">
            <img src="' . htmlspecialchars($authorData['image'] ?? '') . '" alt="Avatar" class="author-avatar">
            <div class="author-info">
                <h1>' . htmlspecialchars($authorData['basic_info']['name'] ?? '') . '</h1>
                <p>' . htmlspecialchars($authorData['basic_info']['slogan'] ?? '') . '</p>
                <p>زمان پاسخگویی: ' . htmlspecialchars($authorData['basic_info']['response_time'] ?? '') . '</p>
            </div>
        </div>

        <div class="author-stats">
            <div class="stat-card">
                <div class="stat-value">' . ($authorData['stats']['products_count'] ?? 0) . '</div>
                <div class="stat-label">تعداد محصولات</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">' . ($authorData['stats']['sales_count'] ?? 0) . '</div>
                <div class="stat-label">تعداد فروش</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">' . ($authorData['stats']['followers_count'] ?? '0') . '</div>
                <div class="stat-label">دنبال کننده</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">' . htmlspecialchars($authorData['basic_info']['support_quality'] ?? '') . '</div>
                <div class="stat-label">کیفیت پشتیبانی</div>
            </div>
        </div>

        <h2>محصولات</h2>
        <div class="products-grid">';

        if (!empty($authorData['products'])) {
            foreach ($authorData['products'] as $product) {
                $html .= '
            <div class="product-card">
                <img src="' . htmlspecialchars($product['image'] ?? '') . '" alt="' . htmlspecialchars($product['title'] ?? '') . '" class="product-image">
                <div class="product-title">' . htmlspecialchars($product['title'] ?? '') . '</div>
                <div class="product-price">' . htmlspecialchars($product['details']['price_formatted'] ?? '') . '</div>
                <div>فروش: ' . ($product['details']['sales'] ?? 0) . '</div>
            </div>';
            }
        }

        $html .= '
        </div>

        <div class="last-updated">
            آخرین بروزرسانی: ' . ($authorData['last_updated'] ?? '') . '
        </div>
    </div>
</body>
</html>';

        return $html;
    }
}
?>