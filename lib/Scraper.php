<?php
class Scraper {
    private $ch;
    private $useCache;
    
    public function __construct($useCache = true) {
        $this->ch = curl_init();
        $this->useCache = $useCache;
        
        curl_setopt_array($this->ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => CURL_TIMEOUT,
            CURLOPT_USERAGENT => USER_AGENT,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
    }
    
    public function getContent($url) {
        // استفاده از کش اگر فعال باشد
        if ($this->useCache) {
            $cacheFile = CACHE_DIR . md5($url) . '.cache';
            if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_DURATION) {
                return file_get_contents($cacheFile);
            }
        }
        
        curl_setopt($this->ch, CURLOPT_URL, $url);
        $content = curl_exec($this->ch);
        
        if (curl_error($this->ch)) {
            throw new Exception('CURL Error: ' . curl_error($this->ch));
        }
        
        // ذخیره در کش
        if ($this->useCache && !empty($content)) {
            file_put_contents($cacheFile, $content);
        }
        
        return $content;
    }
    
    public function __destruct() {
        if ($this->ch) {
            curl_close($this->ch);
        }
    }
}
?>