<?php

# Set JSON response headers with CORS support
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

# Load configuration and core classes
require_once '../config/config.php';
require_once '../lib/Auth.php';
require_once '../lib/Scraper.php';
require_once '../lib/HomepageParser.php';
require_once '../lib/SellerParser.php';
require_once '../lib/ProductParser.php';
require_once '../lib/IncomeCalculator.php';
require_once '../lib/StorageManager.php';

# Log execution for monitoring
file_put_contents(
    __DIR__ . '/../debug.log',
    "[" . date('Y-m-d H:i:s') . "] EXECUTED: api/index.php | URI: " . $_SERVER['REQUEST_URI'] .
    " | Query: " . $_SERVER['QUERY_STRING'] . PHP_EOL,
    FILE_APPEND | LOCK_EX
);

try {
    # ---------------------------------------------------------------------
    # 1. Authentication
    # ---------------------------------------------------------------------
    $token = Auth::getTokenFromHeader();
    if (!$token || !Auth::validateToken($token)) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or missing token']);
        exit;
    }

    # ---------------------------------------------------------------------
    # 2. Determine Request Type
    # ---------------------------------------------------------------------
    $author = $_GET['author'] ?? '';
    $isHomepageRequest = isset($_GET['page']) || strpos($_SERVER['REQUEST_URI'], 'homepage') !== false;

    # ---------------------------------------------------------------------
    # 3. Handle Homepage Request
    # ---------------------------------------------------------------------
    if ($isHomepageRequest) {
        $page         = max(1, (int)($_GET['page'] ?? 1));
        $getDetails   = ($_GET['details'] ?? 'false') === 'true';
        $saveHtml     = ($_GET['save_html'] ?? 'false') === 'true';
        $forceUpdate  = ($_GET['force_update'] ?? 'false') === 'true';

        $response = [];
        $scraper = new Scraper();
        $homepageParser = new HomepageParser($scraper);
        $storageManager = new StorageManager();

        # Fetch products from homepage
        $products = $homepageParser->parseHomepage($page);
        $response['products'] = $products;
        $response['page'] = $page;

        # Optional: Enrich with author details
        if ($getDetails) {
            $authorsData = [];
            $sellerParser = new SellerParser($scraper);

            foreach ($products as &$product) {
                # Extract author from product detail page
                $productDetails = $homepageParser->getProductDetails($product['url']);
                $product['full_details'] = $productDetails;

                $authorUsername = $productDetails['author']['username'] ?? '';
                $authorUrl = $productDetails['author']['url'] ?? '';
                $authorName = $productDetails['author']['name'] ?? '';

                # Populate base author info in product
                $product['author'] = [
                    'username' => $authorUsername,
                    'name' => $authorName,
                    'url' => $authorUrl,
                    'need_further_processing' => false
                ];

                # Skip if author cannot be identified
                if (empty($authorUsername)) {
                    $product['author_data'] = ['error' => 'Author not found'];
                    continue;
                }

                # Load or fetch full author profile
                if (!$forceUpdate && $storageManager->isAuthorDataUpdated($authorUsername)) {
                    $authorData = $storageManager->loadAuthorData($authorUsername);
                } else {
                    try {
                        $authorData = $sellerParser->parseSeller($authorUsername);
                        $storageManager->saveAuthorData($authorUsername, $authorData);

                        # Optional: Generate static HTML profile
                        if ($saveHtml) {
                            $htmlContent = $storageManager->generateAuthorHtml($authorData);
                            $htmlFilename = $storageManager->saveHtmlOutput(
                                'authors/' . $authorUsername . '.html',
                                $htmlContent
                            );
                            $authorData['html_file'] = $htmlFilename;
                        }
                    } catch (Exception $e) {
                        $authorData = [
                            'error' => $e->getMessage(),
                            'username' => $authorUsername
                        ];
                    }
                }

                # Update product author name with real display name from profile
                if (!empty($authorData['basic_info']['name'])) {
                    $product['author']['name'] = $authorData['basic_info']['name'];
                }

                $product['author_data'] = $authorData;
                $authorsData[$authorUsername] = $authorData;
            }

            $response['authors_data'] = $authorsData;
            $response['products_count'] = count($products);
            $response['unique_authors'] = count($authorsData);
        }

        # Add response metadata
        $response['metadata'] = [
            'endpoint' => 'homepage',
            'timestamp' => date('Y-m-d H:i:s'),
            'page' => $page,
            'get_details' => $getDetails,
            'save_html' => $saveHtml,
            'force_update' => $forceUpdate,
            'products_count' => count($products)
        ];

    }
    # ---------------------------------------------------------------------
    # 4. Handle Author Request
    # ---------------------------------------------------------------------
    else {
        if (empty($author)) {
            throw new Exception('Parameter "author" is required for author endpoint');
        }

        $fields = $_GET['fields'] ?? 'all';
        $fieldList = array_map('trim', explode(',', $fields));
        $useCache = ($_GET['cache'] ?? 'true') === 'true';

        $response = [];
        $scraper = new Scraper($useCache);

        # Fetch Seller Basic Info & Stats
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

        # Fetch Products & Calculate Income
        if (in_array('all', $fieldList) || in_array('products', $fieldList) || in_array('income', $fieldList)) {
            $productParser = new ProductParser($scraper);
            $products = $productParser->parseProducts($author);
            $response['products'] = $products;

            # Calculate per-product income (50% commission)
            foreach ($response['products'] as &$product) {
                $product['income'] = IncomeCalculator::calculateProductIncome($product);
            }

            # Calculate total estimated income
            if (in_array('all', $fieldList) || in_array('income', $fieldList)) {
                $incomeData = IncomeCalculator::calculateTotalIncome($products);
                $response['income'] = $incomeData;
            }
        }

        # Add metadata
        $response['metadata'] = [
            'endpoint' => 'author',
            'author' => $author,
            'timestamp' => date('Y-m-d H:i:s'),
            'cached' => $useCache,
            'fields_requested' => $fieldList,
            'version' => '1.2'
        ];
    }

    # ---------------------------------------------------------------------
    # 5. Output JSON Response
    # ---------------------------------------------------------------------
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    # Global exception handler
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ], JSON_UNESCAPED_UNICODE);
}
?>