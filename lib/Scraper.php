<?php
/**
 * =============================================================================
 * RTL-Theme API – HTTP Scraper with Caching
 * =============================================================================
 *
 * Lightweight cURL-based scraper with file-based caching.
 * Supports cache bypass via constructor flag.
 *
 * @package RTLThemeAPI
 * @author  Farham Aghdasi
 * @version 1.1
 */
class Scraper
{
    private $ch;
    private $useCache;

    /**
     * Initialize cURL with default options.
     *
     * @param bool $useCache Whether to enable caching
     */
    public function __construct(bool $useCache = true)
    {
        $this->ch = curl_init();
        $this->useCache = $useCache;

        curl_setopt_array($this->ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => CURL_TIMEOUT,
            CURLOPT_USERAGENT      => USER_AGENT,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
    }

    /**
     * Fetch URL content with optional caching.
     *
     * @param string $url Target URL
     * @return string HTML content
     * @throws Exception On cURL error
     */
    public function getContent(string $url): string
    {
        $cacheFile = CACHE_DIR . md5($url) . '.cache';

        if ($this->useCache && file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_DURATION) {
            return file_get_contents($cacheFile);
        }

        curl_setopt($this->ch, CURLOPT_URL, $url);
        $content = curl_exec($this->ch);

        if (curl_error($this->ch)) {
            throw new Exception('CURL Error: ' . curl_error($this->ch));
        }

        if ($this->useCache && !empty($content)) {
            file_put_contents($cacheFile, $content);
        }

        return $content;
    }

    /**
     * Destructor: close cURL handle.
     */
    public function __destruct()
    {
        if ($this->ch) {
            curl_close($this->ch);
        }
    }

    /**
     * Alias for getContent() – for compatibility.
     *
     * @param string $url
     * @return string
     */
    public function fetch(string $url): string
    {
        return $this->getContent($url);
    }
}
?>