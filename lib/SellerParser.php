<?php
/**
 * =============================================================================
 * RTL-Theme API – Seller (Author) Profile Parser
 * =============================================================================
 *
 * Extracts author metadata from their profile page including:
 *  - Basic info (name, slogan, response time)
 *  - Stats (products, sales, followers)
 *  - Description and avatar
 *  - Follower list
 *
 * @package RTLThemeAPI
 * @author  Farham Aghdasi
 * @version 1.1
 */
class SellerParser
{
    private $scraper;

    public function __construct($scraper)
    {
        $this->scraper = $scraper;
    }

    /**
     * Parse full seller profile.
     *
     * @param string $authorName Author username
     * @return array Complete seller data
     */
    public function parseSeller(string $authorName): array
    {
        $url = "https://www.rtl-theme.com/author/{$authorName}/";
        $content = $this->scraper->getContent($url);

        return [
            'basic_info'  => $this->parseBasicInfo($content),
            'stats'       => $this->parseStats($content),
            'description' => $this->parseDescription($content),
            'followers'   => $this->parseFollowers($content),
            'image'       => $this->parseImage($content)
        ];
    }

    private function parseBasicInfo(string $content): array
    {
        $info = [];

        preg_match('/<div class="hero-seller__name[^>]*>([^<]*)</', $content, $matches);
        $info['name'] = trim($matches[1] ?? '');

        preg_match('/<div class="hero-seller__slogan">([^<]*)</', $content, $matches);
        $info['slogan'] = trim($matches[1] ?? '');

        preg_match('/زمان پاسخگویی: <span>([^<]*)</', $content, $matches);
        $info['response_time'] = trim($matches[1] ?? '');

        preg_match('/کیفیت پشتیبانی: <span[^>]*>([^<]*)</', $content, $matches);
        $info['support_quality'] = trim($matches[1] ?? '');

        return $info;
    }

    private function parseStats(string $content): array
    {
        $stats = [];

        preg_match('/تعداد محصولات:  <span>(\d+)</', $content, $matches);
        $stats['products_count'] = (int)($matches[1] ?? 0);

        preg_match('/تعداد فروش:  <span>(\d+)</', $content, $matches);
        $stats['sales_count'] = (int)($matches[1] ?? 0);

        preg_match('~<div class="hero-seller__content-follow__wrapper-count"><span>([^<]*)</span> دنبال کننده</div>~', $content, $matches);
        $stats['followers_count'] = trim($matches[1] ?? '0 نفر');

        return $stats;
    }

    private function parseDescription(string $content): string
    {
        preg_match('~<div class="about-seller">([^<]*)</div>~', $content, $matches);
        return trim($matches[1] ?? '');
    }

    private function parseImage(string $content): string
    {
        preg_match('/<meta property="og:image" content="([^"]*)"/', $content, $matches);
        return $matches[1] ?? '';
    }

    private function parseFollowers(string $content): array
    {
        $followers = [];

        preg_match_all('/<a[^>]*title="([^"]*)"[^>]*class="follower-item\s*([^"]*)"[^>]*>.*?<img[^>]*src="([^"]*)"[^>]*>/s', $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $followers[] = [
                'name'             => trim($match[1]),
                'is_professional'  => strpos($match[2], 'professional') !== false,
                'avatar'           => $match[3]
            ];
        }

        return $followers;
    }
}
?>