<?php
/**
 * =============================================================================
 * RTL-Theme API – Homepage Product Parser
 * =============================================================================
 *
 * Parses the RTL-Theme homepage (or category pages) to extract product cards.
 * When `details=true`, it fetches individual product pages to extract author info.
 *
 * @package RTLThemeAPI
 * @author  Farham Aghdasi
 * @version 1.1
 */
class HomepageParser
{
    private $scraper;

    /**
     * Constructor.
     *
     * @param Scraper $scraper HTTP client instance
     */
    public function __construct($scraper)
    {
        $this->scraper = $scraper;
    }

    /**
     * Parse products from a specific homepage/category page.
     *
     * @param int $page Page number (1-based)
     * @return array List of parsed products
     */
    public function parseHomepage(int $page = 1): array
    {
        $url = "https://www.rtl-theme.com/category/template-html/";
        $params = [
            'order'   => 'DESC',
            'orderBy' => 'date',
            'style'   => 'grid'
        ];

        if ($page > 1) {
            $params['paged'] = $page;
        }

        $url .= '?' . http_build_query($params);
        $content = $this->scraper->getContent($url);

        return $this->parseProducts($content);
    }

    /**
     * Extract individual product data from HTML article blocks.
     *
     * @param string $content Full page HTML
     * @return array Parsed products
     */
    private function parseProducts(string $content): array
    {
        $products = [];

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

    /**
     * Parse a single product card HTML into structured data.
     *
     * @param string $productHtml HTML of one product card
     * @return array|null Product data or null if parsing fails
     */
    private function parseProductData(string $productHtml): ?array
    {
        $product = [];

        preg_match('/<a href="([^"]*)"[^>]*data-ga=\'[^\']*"item_name":"([^"]*)"[^\']*\'>.*?<img[^>]*alt="([^"]*)"/s', $productHtml, $titleMatches);
        if (isset($titleMatches[1])) {
            $product['url'] = $titleMatches[1];
            $product['title'] = $titleMatches[3] ?? $titleMatches[2];

            preg_match('/\/([^\/]+)\/$/', $product['url'], $slugMatches);
            if (isset($slugMatches[1])) {
                $product['slug'] = $slugMatches[1];
            }
        }

        preg_match('/<img[^>]*data-src="([^"]*)"[^>]*>/', $productHtml, $imageMatches);
        $product['image'] = $imageMatches[1] ?? '';

        preg_match('/<div class="usage">.*?<span>([^<]*)<\/span>/s', $productHtml, $categoryMatches);
        $product['category'] = $categoryMatches[1] ?? '';

        preg_match('/<ins class="sale[^>]*>([^<]*)<span class="sym">([^<]*)<\/span>/s', $productHtml, $priceMatches);
        if (isset($priceMatches[1])) {
            $product['price'] = (int)str_replace([',', ' '], '', trim($priceMatches[1]));
            $product['price_formatted'] = trim($priceMatches[1]) . ' ' . trim($priceMatches[2]);
        } else {
            $product['price'] = 0;
            $product['price_formatted'] = '';
        }

        $product['stats'] = $this->parseProductStats($productHtml);

        preg_match('/data-target="([^"]*)"/', $productHtml, $previewMatches);
        $product['preview_url'] = $previewMatches[1] ?? '';

        $product['author'] = $this->extractAuthorInfo($productHtml);

        return $product;
    }

    /**
     * Extract basic stats (sales, support, status) from product card.
     *
     * @param string $productHtml Product card HTML
     * @return array Stats array
     */
    private function parseProductStats(string $productHtml): array
    {
        $stats = [];

        preg_match('/<div class="detail-item rate">.*?<span class="count">\s*(\d+)\s*<\/span>.*?<span class="title">\s*فروش\s*<\/span>/s', $productHtml, $saleMatches);
        $stats['sales'] = isset($saleMatches[1]) ? (int)$saleMatches[1] : 0;

        preg_match('/<span class="no-value">([^<]*)<\/span>/s', $productHtml, $statusMatches);
        $stats['status'] = trim($statusMatches[1] ?? '');

        preg_match('/<div class="detail-item rate">.*?<span class="count color-muted">([^<]*)<\/span>.*?<span class="title">\s*پشتیبانی\s*<\/span>/s', $productHtml, $supportMatches);
        $stats['support_quality'] = trim($supportMatches[1] ?? '');

        return $stats;
    }

    /**
     * Placeholder for author info in homepage cards.
     * Author data is not available here — requires product page fetch.
     *
     * @param string $productHtml Unused
     * @return array Default author placeholder
     */
    private function extractAuthorInfo(string $productHtml): array
    {
        return [
            'name'                    => '',
            'url'                     => '',
            "username"                => '',
            'need_further_processing' => true
        ];
    }

    /**
     * Fetch and parse individual product page to extract author and detailed stats.
     *
     * @param string $productUrl Full product URL
     * @return array Author info and detailed stats
     */
    public function getProductDetails(string $productUrl): array
    {
        file_put_contents(
            __DIR__ . '/../debug.log',
            "[" . date('Y-m-d H:i:s') . "] getProductDetails called for: $productUrl" . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        try {
            $html = $this->scraper->getContent($productUrl);
            if (!$html) {
                throw new Exception("Failed to fetch product page");
            }

            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            $dom->loadHTML($html);
            libxml_clear_errors();

            $xpath = new DOMXPath($dom);

            $authorNode = $xpath->query("//a[contains(@href, '/author/') or contains(@class, 'author') or contains(@class, 'seller')]");

            $author = ['username' => '', 'name' => '', 'url' => ''];

            if ($authorNode->length > 0) {
                $link = $authorNode->item(0);
                if ($link instanceof DOMElement) {
                    $author['url'] = $link->getAttribute('href');
                    $author['name'] = trim($link->textContent);

                    $path = parse_url($author['url'], PHP_URL_PATH);
                    $author['username'] = ltrim(basename($path), '@');
                }
            }

            file_put_contents(
                __DIR__ . '/../debug.log',
                "[" . date('Y-m-d H:i:s') . "] AUTHOR FOUND: " . json_encode($author, JSON_UNESCAPED_UNICODE) . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );

            return [
                'author' => $author,
                'detailed_stats' => [
                    'sales'            => $this->extractSales($xpath),
                    'support_quality'  => $this->extractSupportQuality($xpath)
                ]
            ];
        } catch (Exception $e) {
            file_put_contents(
                __DIR__ . '/../debug.log',
                "[" . date('Y-m-d H:i:s') . "] ERROR in getProductDetails: " . $e->getMessage() . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
            return [
                'author' => ['username' => '', 'name' => '', 'url' => ''],
                'detailed_stats' => ['sales' => 0, 'support_quality' => '']
            ];
        }
    }

    /**
     * Extract sales count from product detail page using XPath.
     *
     * @param DOMXPath $xpath DOM XPath query object
     * @return int Sales count
     */
    private function extractSales(DOMXPath $xpath): int
    {
        $node = $xpath->query("//span[contains(@class, 'count') and following-sibling::span[contains(text(), 'فروش')]]");
        return $node->length > 0 ? (int)preg_replace('/[^\d]/', '', $node->item(0)->textContent) : 0;
    }

    /**
     * Extract support quality rating from product detail page.
     *
     * @param DOMXPath $xpath DOM XPath query object
     * @return string Support quality text
     */
    private function extractSupportQuality(DOMXPath $xpath): string
    {
        $node = $xpath->query("//span[contains(@class, 'count') and following-sibling::span[contains(text(), 'پشتیبانی')]]");
        return $node->length > 0 ? trim($node->item(0)->textContent) : '';
    }
}
?>