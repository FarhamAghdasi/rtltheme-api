<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

require_once '../config/config.php';
require_once '../lib/Auth.php';
require_once '../lib/Scraper.php';
require_once '../lib/HomepageParser.php';
require_once '../lib/StorageManager.php';
require_once '../lib/SellerParser.php';

try {
    // بررسی توکن
    $token = Auth::getTokenFromHeader();
    if (!$token || !Auth::validateToken($token)) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or missing token']);
        exit;
    }
    
    // دریافت پارامترها
    $page = max(1, (int)($_GET['page'] ?? 1));
    $getDetails = ($_GET['details'] ?? 'false') === 'true';
    $saveHtml = ($_GET['save_html'] ?? 'false') === 'true';
    $forceUpdate = ($_GET['force_update'] ?? 'false') === 'true';
    
    $response = [];
    $scraper = new Scraper();
    $homepageParser = new HomepageParser($scraper);
    $storageManager = new StorageManager();
    
    // دریافت محصولات از صفحه اول
    $products = $homepageParser->parseHomepage($page);
    $response['products'] = $products;
    $response['page'] = $page;
    
    // اگر درخواست اطلاعات کامل است
    if ($getDetails) {
        $authorsData = [];
        $sellerParser = new SellerParser($scraper);
        
        foreach ($products as &$product) {
            // دریافت اطلاعات کامل محصول
            $productDetails = $homepageParser->getProductDetails($product['url']);
            $product['full_details'] = $productDetails;
            
            // اگر نویسنده پیدا شد، اطلاعاتش را دریافت کن
            if (!empty($productDetails['author']['username'])) {
                $authorUsername = $productDetails['author']['username'];
                
                // بررسی آیا اطلاعات نویسنده قبلاً ذخیره شده و به‌روز است
                if (!$forceUpdate && $storageManager->isAuthorDataUpdated($authorUsername)) {
                    $authorData = $storageManager->loadAuthorData($authorUsername);
                    $authorsData[$authorUsername] = $authorData;
                } else {
                    // دریافت اطلاعات جدید نویسنده
                    try {
                        $authorData = $sellerParser->parseSeller($authorUsername);
                        $authorsData[$authorUsername] = $authorData;
                        
                        // ذخیره اطلاعات نویسنده
                        $storageManager->saveAuthorData($authorUsername, $authorData);
                        
                        // ذخیره خروجی HTML اگر درخواست شده
                        if ($saveHtml) {
                            $htmlContent = $storageManager->generateAuthorHtml($authorData);
                            $htmlFilename = $storageManager->saveHtmlOutput(
                                'authors/' . $authorUsername . '.html', 
                                $htmlContent
                            );
                            $authorsData[$authorUsername]['html_file'] = $htmlFilename;
                        }
                    } catch (Exception $e) {
                        $authorsData[$authorUsername] = [
                            'error' => $e->getMessage(),
                            'username' => $authorUsername
                        ];
                    }
                }
            }
        }
        
        $response['authors_data'] = $authorsData;
        $response['products_count'] = count($products);
        $response['unique_authors'] = count($authorsData);
    }
    
    $response['metadata'] = [
        'timestamp' => date('Y-m-d H:i:s'),
        'page' => $page,
        'get_details' => $getDetails,
        'save_html' => $saveHtml,
        'products_count' => count($products)
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ], JSON_UNESCAPED_UNICODE);
}
?>