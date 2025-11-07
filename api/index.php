<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

require_once '../config/config.php';
require_once '../lib/Auth.php';
require_once '../lib/Scraper.php';
require_once '../lib/SellerParser.php';
require_once '../lib/ProductParser.php';
require_once '../lib/IncomeCalculator.php';

try {
    // بررسی توکن
    $token = Auth::getTokenFromHeader();
    if (!$token || !Auth::validateToken($token)) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or missing token']);
        exit;
    }
    
    // دریافت پارامترها
    $author = $_GET['author'] ?? '';
    $fields = $_GET['fields'] ?? 'all'; // all, basic, stats, products, income
    $fieldList = explode(',', $fields);
    $useCache = ($_GET['cache'] ?? 'true') === 'true';
    
    if (empty($author)) {
        throw new Exception('Parameter "author" is required');
    }
    
    $response = [];
    $scraper = new Scraper($useCache);
    
    // اطلاعات پایه فروشنده
    if (in_array('all', $fieldList) || in_array('basic', $fieldList) || in_array('stats', $fieldList)) {
        $sellerParser = new SellerParser($scraper);
        $sellerData = $sellerParser->parseSeller($author);
        
        $response['seller'] = [
            'basic_info' => $sellerData['basic_info'],
            'description' => $sellerData['description'],
            'image' => $sellerData['image']
        ];
        
        if (in_array('all', $fieldList) || in_array('stats', $fieldList)) {
            $response['seller']['stats'] = $sellerData['stats'];
            $response['seller']['followers'] = $sellerData['followers'];
        }
    }
    
    // محصولات
    if (in_array('all', $fieldList) || in_array('products', $fieldList) || in_array('income', $fieldList)) {
        $productParser = new ProductParser($scraper);
        $products = $productParser->parseProducts($author);
        $response['products'] = $products;
        
        // محاسبه درآمد برای هر محصول
        foreach ($response['products'] as &$product) {
            $product['income'] = IncomeCalculator::calculateProductIncome($product);
        }
        
        // محاسبه درآمد کل
        if (in_array('all', $fieldList) || in_array('income', $fieldList)) {
            $incomeData = IncomeCalculator::calculateTotalIncome($products);
            $response['income'] = $incomeData;
        }
    }
    
    // متادیتا
    $response['metadata'] = [
        'author' => $author,
        'timestamp' => date('Y-m-d H:i:s'),
        'cached' => $useCache,
        'fields_requested' => $fieldList,
        'version' => '1.1'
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