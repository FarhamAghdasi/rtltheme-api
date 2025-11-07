<?php
/**
 * =============================================================================
 * RTL-Theme API – Author Product Parser
 * =============================================================================
 *
 * Parses all products belonging to a specific author from their profile page.
 * Fetches detailed stats (price, sales, attributes) from individual product pages.
 *
 * @package RTLThemeAPI
 * @author  Farham Aghdasi
 * @version 1.1
 */
class ProductParser
{
    private $scraper;

    public function __construct($scraper)
    {
        $this->scraper = $scraper;
    }

    /**
     * Parse all products for a given author.
     *
     * @param string $authorName Author username
     * @return array List of products with details
     */
    public function parseProducts(string $authorName): array
    {
        $url = "https://www.rtl-theme.com/author/{$authorName}/products/";
        $content = $this->scraper->getContent($url);

        $products = $this->parseProductsList($content);

        foreach ($products as &$product) {
            if (!empty($product['url'])) {
                $productDetails = $this->parseProductDetails($product['url']);
                $product['details'] = $productDetails;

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
                    'sales'           => 0,
                    'ratings'         => [],
                    'attributes'      => [],
                    'preview_url'     => '',
                    'price'           => 0,
                    'price_formatted' => '',
                    'price_source'    => 'none'
                ];
            }
        }

        return $products;
    }

    /**
     * Extract product list from author profile page.
     *
     * @param string $content HTML content
     * @return array Raw product entries
     */
    private function parseProductsList(string $content): array
    {
        $products = [];

        preg_match_all('/<div class="checkboxes__item"[^>]*data-index="(\d+)"[^>]*>.*?<img src="([^"]*)"[^>]*alt="([^"]*)"[^>]*>.*?<div class="checkbox__body-title">([^<]*)</s', $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $productId = $match[1];
            $products[] = [
                'id'     => $productId,
                'image'  => $match[2],
                'alt'    => $match[3],
                'title'  => $match[4],
                'url'    => "https://www.rtl-theme.com/?p={$productId}"
            ];
        }

        if (empty($products)) {
            preg_match_all('/<div class="checkboxes__item"[^>]*>.*?<img src="([^"]*)"[^>]*>.*?<div class="checkbox__body-title">([^<]*)</s', $content, $matches, PREG_SET_ORDER);

            foreach ($matches as $index => $match) {
                $products[] = [
                    'id'     => $index + 1,
                    'image'  => $match[1],
                    'alt'    => $match[2],
                    'title'  => $match[2],
                    'url'    => $this->extractProductUrl($match[0])
                ];
            }
        }

        return array_slice($products, 0, MAX_PRODUCTS);
    }

    /**
     * Extract product URL from HTML snippet.
     *
     * @param string $html HTML fragment
     * @return string URL or empty
     */
    private function extractProductUrl(string $html): string
    {
        preg_match('/<a[^>]*href="([^"]*)"[^>]*>/', $html, $matches);
        return $matches[1] ?? '';
    }

    /**
     * Parse detailed product page.
     *
     * @param string $productUrl Product URL
     * @return array Detailed stats
     */
    private function parseProductDetails(string $productUrl): array
    {
        if (empty($productUrl)) return [];

        try {
            $content = $this->scraper->getContent($productUrl);

            return [
                'sales'            => $this->parseProductSales($content),
                'ratings'          => $this->parseProductRatings($content),
                'attributes'       => $this->parseProductAttributes($content),
                'preview_url'      => $this->parsePreviewUrl($content),
                'price'            => $this->parseProductPrice($content),
                'price_formatted'  => $this->parseProductPriceFormatted($content)
            ];
        } catch (Exception $e) {
            return [
                'sales'            => 0,
                'ratings'          => [],
                'attributes'       => [],
                'preview_url'      => '',
                'price'            => 0,
                'price_formatted'  => '',
                'error'            => $e->getMessage()
            ];
        }
    }

    private function parseProductSales(string $content): int
    {
        preg_match('/<span class="count">(\d+)<\/span>\s*<span class="title">\s*فروش\s*<\/span>/', $content, $matches);
        if (isset($matches[1])) return (int)$matches[1];

        preg_match('/<div class="detail-item sale">.*?<span class="count">(\d+)<\/span>/s', $content, $matches);
        return isset($matches[1]) ? (int)$matches[1] : 0;
    }

    private function parseProductRatings(string $content): array
    {
        $ratings = [];
        preg_match('/<span class="count">(\d+%)<\/span>/', $content, $matches);
        $ratings['satisfaction'] = $matches[1] ?? '';
        preg_match('/<span class="count color-green">([^<]*)<\/span>/', $content, $matches);
        $ratings['support'] = $matches[1] ?? '';
        return $ratings;
    }

    private function parseProductAttributes(string $content): array
    {
        $attributes = [];
        preg_match_all('/<td class="name">([^<]*)<\/td>\s*<td class="value">([^<]*)<\/td>/', $content, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $attributes[trim($match[1])] = trim(strip_tags($match[2]));
        }
        return $attributes;
    }

    private function parsePreviewUrl(string $content): string
    {
        preg_match('/data-target="([^"]*)"/', $content, $matches);
        return $matches[1] ?? '';
    }

    private function parseProductPrice(string $content): int
    {
        preg_match('/"price":"(\d+)"/', $content, $matches);
        if (isset($matches[1])) return (int)$matches[1];

        preg_match('/<ins class="sale">\s*([\d,]+)\s*<span class="sym">/', $content, $matches);
        if (isset($matches[1])) return (int)str_replace(',', '', $matches[1]);

        preg_match('/<div class="floatingPurchaseBar__price">\s*([\d,]+)\s*<span/s', $content, $matches);
        if (isset($matches[1])) {
            $priceInThousand = (int)str_replace(',', '', $matches[1]);
            return $priceInThousand * 1000;
        }

        return 0;
    }

    private function parseProductPriceFormatted(string $content): string
    {
        preg_match('/<ins class="sale">\s*([\d,]+)\s*<span class="sym">([^<]*)<\/span>/', $content, $matches);
        return isset($matches[1], $matches[2]) ? $matches[1] . ' ' . $matches[2] : '';
    }

    /**
     * Fallback: search for product title to find price if not on detail page.
     *
     * @param string $productTitle Product title
     * @return int Price in IRR
     */
    private function getPriceFromSearch(string $productTitle): int
    {
        $encodedTitle = urlencode(trim($productTitle));
        $searchUrl = "https://www.rtl-theme.com/?s={$encodedTitle}&order=DESC&orderBy=saleCount&style=grid";

        try {
            $searchContent = $this->scraper->getContent($searchUrl);
            preg_match('/<ins class="sale">\s*([\d,]+)\s*<span class="sym">/', $searchContent, $matches);
            return isset($matches[1]) ? (int)str_replace(',', '', $matches[1]) : 0;
        } catch (Exception $e) {
            error_log("Search error for {$productTitle}: " . $e->getMessage());
        }

        return 0;
    }
}
?>