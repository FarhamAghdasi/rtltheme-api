<?php
class HomepageParser {
    private $scraper;
    
    public function __construct($scraper) {
        $this->scraper = $scraper;
    }
    
    public function parseHomepage($page = 1) {
        $url = "https://www.rtl-theme.com/category/template-html/";
        $params = [
            'order' => 'DESC',
            'orderBy' => 'date',
            'style' => 'grid'
        ];
        
        if ($page > 1) {
            $params['paged'] = $page;
        }
        
        $url .= '?' . http_build_query($params);
        $content = $this->scraper->getContent($url);
        
        return $this->parseProducts($content);
    }
    
    private function parseProducts($content) {
        $products = [];
        
        // پیدا کردن تمام محصولات در صفحه
        preg_match_all('/<article class="card card-product">(.*?)<\/article>/s', $content, $articleMatches, PREG_SET_ORDER);
        
        foreach ($articleMatches as $articleMatch) {
            $productHtml = $articleMatch[1];
            $product = $this->parseProductData($productHtml);
            if ($product) {
                $products[] = $product;
            }
        }
        
        return $products;
    }
    
    private function parseProductData($productHtml) {
        $product = [];
        
        // عنوان و لینک محصول
        preg_match('/<a href="([^"]*)"[^>]*data-ga=\'[^\']*"item_name":"([^"]*)"[^\']*\'>.*?<img[^>]*alt="([^"]*)"/s', $productHtml, $titleMatches);
        if (isset($titleMatches[1])) {
            $product['url'] = $titleMatches[1];
            $product['title'] = $titleMatches[3] ?? $titleMatches[2];
            
            // استخراج ID محصول از URL
            preg_match('/\/([^\/]+)\/$/', $product['url'], $slugMatches);
            if (isset($slugMatches[1])) {
                $product['slug'] = $slugMatches[1];
            }
        }
        
        // تصویر محصول
        preg_match('/<img[^>]*data-src="([^"]*)"[^>]*>/', $productHtml, $imageMatches);
        $product['image'] = $imageMatches[1] ?? '';
        
        // دسته‌بندی
        preg_match('/<div class="usage">.*?<span>([^<]*)<\/span>/s', $productHtml, $categoryMatches);
        $product['category'] = $categoryMatches[1] ?? '';
        
        // قیمت
        preg_match('/<ins class="sale[^>]*>([^<]*)<span class="sym">([^<]*)<\/span>/s', $productHtml, $priceMatches);
        if (isset($priceMatches[1])) {
            $product['price'] = (int)str_replace([',', ' '], '', trim($priceMatches[1]));
            $product['price_formatted'] = trim($priceMatches[1]) . ' ' . trim($priceMatches[2]);
        } else {
            $product['price'] = 0;
            $product['price_formatted'] = '';
        }
        
        // آمار محصول
        $product['stats'] = $this->parseProductStats($productHtml);
        
        // لینک پیش‌نمایش
        preg_match('/data-target="([^"]*)"/', $productHtml, $previewMatches);
        $product['preview_url'] = $previewMatches[1] ?? '';
        
        // اطلاعات نویسنده
        $product['author'] = $this->extractAuthorInfo($productHtml);
        
        return $product;
    }
    
    private function parseProductStats($productHtml) {
        $stats = [];
        
        // تعداد فروش
        preg_match('/<div class="detail-item rate">.*?<span class="count">\s*(\d+)\s*<\/span>.*?<span class="title">\s*فروش\s*<\/span>/s', $productHtml, $saleMatches);
        $stats['sales'] = isset($saleMatches[1]) ? (int)$saleMatches[1] : 0;
        
        // وضعیت محصول
        preg_match('/<span class="no-value">([^<]*)<\/span>/s', $productHtml, $statusMatches);
        $stats['status'] = trim($statusMatches[1] ?? '');
        
        // کیفیت پشتیبانی
        preg_match('/<div class="detail-item rate">.*?<span class="count color-muted">([^<]*)<\/span>.*?<span class="title">\s*پشتیبانی\s*<\/span>/s', $productHtml, $supportMatches);
        $stats['support_quality'] = trim($supportMatches[1] ?? '');
        
        return $stats;
    }
    
    private function extractAuthorInfo($productHtml) {
        // از لینک محصول می‌توانیم نویسنده را استخراج کنیم
        // معمولاً در راستچین، لینک محصولات به صورت /product-name/ است
        // برای پیدا کردن نویسنده باید به صفحه محصول برویم
        return [
            'name' => '',
            'url' => '',
            'need_further_processing' => true
        ];
    }
    
    public function getProductDetails($productUrl) {
        if (empty($productUrl)) return [];
        
        try {
            $content = $this->scraper->getContent($productUrl);
            
            // پیدا کردن نویسنده
            preg_match('/<a href="https:\/\/www\.rtl-theme\.com\/author\/([^\/]+)\/"[^>]*>([^<]*)<\/a>/', $content, $authorMatches);
            $author = [];
            if (isset($authorMatches[1])) {
                $author = [
                    'username' => $authorMatches[1],
                    'name' => $authorMatches[2] ?? $authorMatches[1],
                    'url' => "https://www.rtl-theme.com/author/{$authorMatches[1]}/"
                ];
            }
            
            // پیدا کردن اطلاعات کامل محصول
            preg_match('/<div class="product-grid-details">(.*?)<\/div>/s', $content, $statsMatches);
            $detailedStats = [];
            if (isset($statsMatches[1])) {
                preg_match('/<span class="count">(\d+)<\/span>/', $statsMatches[1], $salesMatches);
                $detailedStats['sales'] = isset($salesMatches[1]) ? (int)$salesMatches[1] : 0;
                
                preg_match('/<span class="count color-green">([^<]*)<\/span>/', $statsMatches[1], $supportMatches);
                $detailedStats['support_quality'] = $supportMatches[1] ?? '';
            }
            
            return [
                'author' => $author,
                'detailed_stats' => $detailedStats,
                'product_url' => $productUrl
            ];
            
        } catch (Exception $e) {
            return [
                'error' => $e->getMessage(),
                'author' => [],
                'detailed_stats' => []
            ];
        }
    }
}
?>