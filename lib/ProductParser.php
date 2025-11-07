<?php
class ProductParser {
    private $scraper;
    
    public function __construct($scraper) {
        $this->scraper = $scraper;
    }
    
    public function parseProducts($authorName) {
        $url = "https://www.rtl-theme.com/author/{$authorName}/products/";
        $content = $this->scraper->getContent($url);
        
        $products = $this->parseProductsList($content);
        
        // دریافت اطلاعات تکمیلی برای هر محصول
        foreach ($products as &$product) {
            if (!empty($product['url'])) {
                $productDetails = $this->parseProductDetails($product['url']);
                $product['details'] = $productDetails;
                
                // اگر قیمت پیدا نشد، از طریق جستجو پیدا کن
                if (empty($productDetails['price']) || $productDetails['price'] == 0) {
                    $searchPrice = $this->getPriceFromSearch($product['title']);
                    if ($searchPrice > 0) {
                        $product['details']['price'] = $searchPrice;
                        $product['details']['price_source'] = 'search';
                    }
                } else {
                    $product['details']['price_source'] = 'product_page';
                }
            } else {
                $product['details'] = [
                    'sales' => 0,
                    'ratings' => [],
                    'attributes' => [],
                    'preview_url' => '',
                    'price' => 0,
                    'price_formatted' => '',
                    'price_source' => 'none'
                ];
            }
        }
        
        return $products;
    }
    
    private function parseProductsList($content) {
        $products = [];
        
        // الگوی اصلاح شده برای استخراج لینک محصولات
        preg_match_all('/<div class="checkboxes__item"[^>]*data-index="(\d+)"[^>]*>.*?<img src="([^"]*)"[^>]*alt="([^"]*)"[^>]*>.*?<div class="checkbox__body-title">([^<]*)</s', $content, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $productId = $match[1];
            $products[] = [
                'id' => $productId,
                'image' => $match[2],
                'alt' => $match[3],
                'title' => $match[4],
                'url' => "https://www.rtl-theme.com/?p={$productId}"
            ];
        }
        
        // اگر با الگوی بالا محصولی پیدا نشد، از الگوی جایگزین استفاده کن
        if (empty($products)) {
            preg_match_all('/<div class="checkboxes__item"[^>]*>.*?<img src="([^"]*)"[^>]*>.*?<div class="checkbox__body-title">([^<]*)</s', $content, $matches, PREG_SET_ORDER);
            
            foreach ($matches as $index => $match) {
                $products[] = [
                    'id' => $index + 1,
                    'image' => $match[1],
                    'alt' => $match[2],
                    'title' => $match[2],
                    'url' => $this->extractProductUrl($match[0])
                ];
            }
        }
        
        return array_slice($products, 0, MAX_PRODUCTS);
    }
    
    private function extractProductUrl($html) {
        preg_match('/<a[^>]*href="([^"]*)"[^>]*>/', $html, $matches);
        return $matches[1] ?? '';
    }
    
    private function parseProductDetails($productUrl) {
        if (empty($productUrl)) return [];
        
        try {
            $content = $this->scraper->getContent($productUrl);
            
            return [
                'sales' => $this->parseProductSales($content),
                'ratings' => $this->parseProductRatings($content),
                'attributes' => $this->parseProductAttributes($content),
                'preview_url' => $this->parsePreviewUrl($content),
                'price' => $this->parseProductPrice($content),
                'price_formatted' => $this->parseProductPriceFormatted($content)
            ];
        } catch (Exception $e) {
            return [
                'sales' => 0,
                'ratings' => [],
                'attributes' => [],
                'preview_url' => '',
                'price' => 0,
                'price_formatted' => '',
                'error' => $e->getMessage()
            ];
        }
    }
    
    private function parseProductSales($content) {
        // دو الگو برای پیدا کردن تعداد فروش
        preg_match('/<span class="count">(\d+)<\/span>\s*<span class="title">\s*فروش\s*<\/span>/', $content, $matches);
        if (isset($matches[1])) {
            return (int)$matches[1];
        }
        
        // الگوی جایگزین
        preg_match('/<div class="detail-item sale">.*?<span class="count">(\d+)<\/span>/s', $content, $matches);
        return isset($matches[1]) ? (int)$matches[1] : 0;
    }
    
    private function parseProductRatings($content) {
        $ratings = [];
        
        // رضایت
        preg_match('/<span class="count">(\d+%)<\/span>/', $content, $matches);
        $ratings['satisfaction'] = $matches[1] ?? '';
        
        // پشتیبانی
        preg_match('/<span class="count color-green">([^<]*)<\/span>/', $content, $matches);
        $ratings['support'] = $matches[1] ?? '';
        
        return $ratings;
    }
    
    private function parseProductAttributes($content) {
        $attributes = [];
        
        preg_match_all('/<td class="name">([^<]*)<\/td>\s*<td class="value">([^<]*)<\/td>/', $content, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $attributes[trim($match[1])] = trim(strip_tags($match[2]));
        }
        
        return $attributes;
    }
    
    private function parsePreviewUrl($content) {
        preg_match('/data-target="([^"]*)"/', $content, $matches);
        return $matches[1] ?? '';
    }
    
    private function parseProductPrice($content) {
        // اول از اسکریپت JSON پیدا کنیم
        preg_match('/"price":"(\d+)"/', $content, $matches);
        if (isset($matches[1])) {
            return (int)$matches[1];
        }
        
        // سپس از قسمت قیمت
        preg_match('/<ins class="sale">\s*([\d,]+)\s*<span class="sym">/', $content, $matches);
        if (isset($matches[1])) {
            return (int)str_replace(',', '', $matches[1]);
        }
        
        // الگوی جایگزین برای قیمت
        preg_match('/<div class="floatingPurchaseBar__price">\s*([\d,]+)\s*<span/s', $content, $matches);
        if (isset($matches[1])) {
            $priceInThousand = (int)str_replace(',', '', $matches[1]);
            return $priceInThousand * 1000; // تبدیل هزار تومان به تومان
        }
        
        return 0;
    }
    
    private function parseProductPriceFormatted($content) {
        preg_match('/<ins class="sale">\s*([\d,]+)\s*<span class="sym">([^<]*)<\/span>/', $content, $matches);
        if (isset($matches[1], $matches[2])) {
            return $matches[1] . ' ' . $matches[2];
        }
        
        return '';
    }
    
    private function getPriceFromSearch($productTitle) {
        // کد کردن عنوان برای جستجو
        $encodedTitle = urlencode(trim($productTitle));
        $searchUrl = "https://www.rtl-theme.com/?s={$encodedTitle}&order=DESC&orderBy=saleCount&style=grid";
        
        try {
            $searchContent = $this->scraper->getContent($searchUrl);
            
            // پیدا کردن اولین محصول در نتایج جستجو
            preg_match('/<ins class="sale">\s*([\d,]+)\s*<span class="sym">/', $searchContent, $matches);
            if (isset($matches[1])) {
                return (int)str_replace(',', '', $matches[1]);
            }
        } catch (Exception $e) {
            // در صورت خطا در جستجو، قیمت 0 برگردان
            error_log("Search error for {$productTitle}: " . $e->getMessage());
        }
        
        return 0;
    }
}
?>