<?php
/**
 * ResellerClub Price Checker & Profit Monitor
 *
 * Copyright (c) 2025 Softlancer Solutions
 * Website: https://softlancersolutions.com
 *
 * This software requires attribution. See LICENSE file for details.
 * "Your Business Tech Partner"
 */

/**
 * Get configuration settings
 */
function getConfig(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config.php';
    }
    return $config;
}

/**
 * Get cached data if valid, or null if expired/missing
 */
function getCache(string $key): ?array
{
    $config = getConfig();
    if (!$config['cache_enabled']) {
        return null;
    }

    $cacheFile = $config['cache_dir'] . '/' . md5($key) . '.json';
    if (!file_exists($cacheFile)) {
        return null;
    }

    $cacheData = json_decode(file_get_contents($cacheFile), true);
    if (!$cacheData || !isset($cacheData['timestamp']) || !isset($cacheData['data'])) {
        return null;
    }

    if (time() - $cacheData['timestamp'] > $config['cache_ttl']) {
        return null;
    }

    return $cacheData['data'];
}

/**
 * Save data to cache
 */
function setCache(string $key, array $data): void
{
    $config = getConfig();
    if (!$config['cache_enabled']) {
        return;
    }

    if (!is_dir($config['cache_dir'])) {
        mkdir($config['cache_dir'], 0755, true);
    }

    $cacheFile = $config['cache_dir'] . '/' . md5($key) . '.json';
    $cacheData = [
        'timestamp' => time(),
        'data' => $data,
    ];

    file_put_contents($cacheFile, json_encode($cacheData));
}

/**
 * Clear all cache files
 */
function clearCache(): void
{
    $config = getConfig();
    $files = glob($config['cache_dir'] . '/*.json');
    foreach ($files as $file) {
        unlink($file);
    }
}

/**
 * Make API request to ResellerClub
 */
function fetchFromApi(string $endpoint, array $extraParams = []): array
{
    $config = getConfig();

    $params = array_merge([
        'auth-userid' => $config['auth_userid'],
        'api-key' => $config['api_key'],
    ], $extraParams);

    $url = rtrim($config['base_url'], '/') . $endpoint . '?' . http_build_query($params);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        throw new Exception("API request failed: " . $error);
    }

    if ($httpCode !== 200) {
        throw new Exception("API returned HTTP $httpCode");
    }

    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON response from API");
    }

    if (isset($data['status']) && $data['status'] === 'ERROR') {
        throw new Exception("API Error: " . ($data['message'] ?? 'Unknown error'));
    }

    return $data;
}

/**
 * Get reseller/cost prices (with caching)
 */
function getResellerPrices(bool $forceRefresh = false): array
{
    $cacheKey = 'reseller_prices';

    if (!$forceRefresh) {
        $cached = getCache($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }

    $data = fetchFromApi('/api/products/reseller-price.json');
    setCache($cacheKey, $data);
    return $data;
}

/**
 * Get customer/selling prices (with caching)
 */
function getCustomerPrices(bool $forceRefresh = false): array
{
    $cacheKey = 'customer_prices';

    if (!$forceRefresh) {
        $cached = getCache($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }

    $data = fetchFromApi('/api/products/customer-price.json');
    setCache($cacheKey, $data);
    return $data;
}

/**
 * Get product details (with caching)
 */
function getProductDetails(bool $forceRefresh = false): array
{
    $cacheKey = 'product_details';

    if (!$forceRefresh) {
        $cached = getCache($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }

    $data = fetchFromApi('/api/products/details.json');
    setCache($cacheKey, $data);
    return $data;
}

/**
 * Get plan details (with caching)
 */
function getPlanDetails(bool $forceRefresh = false): array
{
    $cacheKey = 'plan_details';

    if (!$forceRefresh) {
        $cached = getCache($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }

    $data = fetchFromApi('/api/products/plan-details.json');
    setCache($cacheKey, $data);
    return $data;
}

/**
 * Get promotional prices (with caching)
 */
function getPromoPrices(bool $forceRefresh = false): array
{
    $cacheKey = 'promo_prices';

    if (!$forceRefresh) {
        $cached = getCache($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
    }

    try {
        $data = fetchFromApi('/api/resellers/promo-details.json');
        setCache($cacheKey, $data);
        return $data;
    } catch (Exception $e) {
        // Promo prices may not always be available
        return [];
    }
}

/**
 * Convert price from paise to rupees if configured
 */
function convertFromPaise(float $price): float
{
    $config = getConfig();
    if ($config['prices_in_paise'] ?? false) {
        return $price / 100;
    }
    return $price;
}

/**
 * Add GST to price if configured
 */
function addGst(float $price): float
{
    $config = getConfig();
    if ($config['gst_enabled'] ?? false) {
        $gstRate = $config['gst_rate'] ?? 18;
        return $price * (1 + $gstRate / 100);
    }
    return $price;
}

/**
 * Convert INR to USD if configured
 */
function convertToUsd(float $inrPrice): ?float
{
    $config = getConfig();
    if ($config['show_usd_equivalent'] ?? false) {
        $rate = $config['usd_to_inr_rate'] ?? 83.50;
        return $inrPrice / $rate;
    }
    return null;
}

/**
 * Calculate profit margin percentage
 */
function calculateMargin(float $resellerPrice, float $customerPrice): float
{
    if ($customerPrice <= 0) {
        return 0;
    }
    return (($customerPrice - $resellerPrice) / $customerPrice) * 100;
}

/**
 * Format price with currency symbol
 */
function formatPrice(float $price): string
{
    $config = getConfig();
    return $config['currency_symbol'] . number_format($price, 2);
}

/**
 * Get currency configuration for frontend
 */
function getCurrencyConfig(): array
{
    $config = getConfig();
    return [
        'currency' => $config['currency'] ?? 'INR',
        'symbol' => $config['currency_symbol'] ?? '₹',
        'gst_enabled' => $config['gst_enabled'] ?? false,
        'gst_rate' => $config['gst_rate'] ?? 18,
        'show_usd' => $config['show_usd_equivalent'] ?? false,
        'usd_rate' => $config['usd_to_inr_rate'] ?? 83.50,
    ];
}

/**
 * Determine product category from product key
 */
function getProductCategory(string $productKey): string
{
    $categories = [
        'domorder' => 'Domains',
        'dotcom' => 'Domains',
        'dotnet' => 'Domains',
        'dotorg' => 'Domains',
        'dotinfo' => 'Domains',
        'dotbiz' => 'Domains',
        'hosting' => 'Hosting',
        'multidomainhosting' => 'Hosting',
        'singledomainhosting' => 'Hosting',
        'resellerhosting' => 'Hosting',
        'email' => 'Email',
        'enterpriseemail' => 'Email',
        'ssl' => 'SSL Certificates',
        'sslcert' => 'SSL Certificates',
        'thawte' => 'SSL Certificates',
        'verisign' => 'SSL Certificates',
        'geotrust' => 'SSL Certificates',
        'rapidssl' => 'SSL Certificates',
        'comodo' => 'SSL Certificates',
        'sitelock' => 'SiteLock',
        'codeguard' => 'CodeGuard',
        'dedicatedserver' => 'Dedicated Servers',
        'managedserver' => 'Dedicated Servers',
        'vps' => 'VPS',
        'cloudhosting' => 'Cloud Hosting',
    ];

    $lowerKey = strtolower($productKey);

    // Check for exact match first
    if (isset($categories[$lowerKey])) {
        return $categories[$lowerKey];
    }

    // Check for partial matches
    foreach ($categories as $pattern => $category) {
        if (strpos($lowerKey, $pattern) !== false) {
            return $category;
        }
    }

    // Check if it looks like a domain TLD
    if (preg_match('/^dot[a-z]+$/', $lowerKey) || preg_match('/^\.[a-z]+$/', $lowerKey)) {
        return 'Domains';
    }

    return 'Other';
}

/**
 * Merge and process all pricing data
 */
function getAllPricingData(bool $forceRefresh = false): array
{
    $resellerPrices = getResellerPrices($forceRefresh);
    $customerPrices = getCustomerPrices($forceRefresh);
    $promoPrices = getPromoPrices($forceRefresh);

    $products = [];
    $promoMap = [];

    // Build promo map for quick lookup
    if (is_array($promoPrices)) {
        foreach ($promoPrices as $promo) {
            if (isset($promo['productkey']) && isset($promo['isactive']) && $promo['isactive']) {
                $key = $promo['productkey'];
                if (!isset($promoMap[$key])) {
                    $promoMap[$key] = [];
                }
                $promoMap[$key][] = $promo;
            }
        }
    }

    // Process each product from reseller prices
    foreach ($resellerPrices as $productKey => $productData) {
        if (!is_array($productData)) {
            continue;
        }

        $category = getProductCategory($productKey);
        $customerData = $customerPrices[$productKey] ?? [];

        // Handle different product structures
        $items = extractPricingItems($productKey, $productData, $customerData, $promoMap[$productKey] ?? []);

        foreach ($items as $item) {
            $item['category'] = $category;
            $item['product_key'] = $productKey;
            $products[] = $item;
        }
    }

    // Group by category
    $grouped = [];
    foreach ($products as $product) {
        $category = $product['category'];
        if (!isset($grouped[$category])) {
            $grouped[$category] = [];
        }
        $grouped[$category][] = $product;
    }

    // Sort categories alphabetically
    ksort($grouped);

    // Sort products within each category by name
    foreach ($grouped as &$categoryProducts) {
        usort($categoryProducts, function ($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });
    }

    return $grouped;
}

/**
 * Extract pricing items from product data
 */
function extractPricingItems(string $productKey, array $resellerData, array $customerData, array $promos): array
{
    $items = [];

    // Handle domain-style pricing (action -> tenure -> price)
    if (isset($resellerData['addnewdomain']) || isset($resellerData['addtransferdomain']) ||
        isset($resellerData['renewdomain']) || isset($resellerData['add']) ||
        isset($resellerData['renew']) || isset($resellerData['transfer'])) {

        $actions = ['addnewdomain' => 'Register', 'add' => 'Register',
                    'renewdomain' => 'Renew', 'renew' => 'Renew',
                    'addtransferdomain' => 'Transfer', 'transfer' => 'Transfer'];

        foreach ($actions as $actionKey => $actionName) {
            if (!isset($resellerData[$actionKey])) {
                continue;
            }

            $actionData = $resellerData[$actionKey];
            $customerActionData = $customerData[$actionKey] ?? [];

            if (is_array($actionData)) {
                foreach ($actionData as $tenure => $resellerPrice) {
                    if (!is_numeric($resellerPrice)) {
                        continue;
                    }

                    $customerPrice = $customerActionData[$tenure] ?? $resellerPrice;
                    $promoPrice = findPromoPrice($promos, $actionKey, $tenure);

                    // Convert from paise if needed
                    $resellerPriceBase = convertFromPaise((float)$resellerPrice);
                    $customerPriceBase = convertFromPaise((float)$customerPrice);
                    $promoPriceBase = $promoPrice !== null ? convertFromPaise((float)$promoPrice) : null;

                    // Calculate with GST
                    $resellerPriceGst = addGst($resellerPriceBase);
                    $customerPriceGst = addGst($customerPriceBase);

                    $items[] = [
                        'name' => formatProductName($productKey),
                        'action' => $actionName,
                        'tenure' => $tenure . ' year' . ($tenure > 1 ? 's' : ''),
                        'reseller_price' => $resellerPriceBase,
                        'reseller_price_gst' => $resellerPriceGst,
                        'customer_price' => $customerPriceBase,
                        'customer_price_gst' => $customerPriceGst,
                        'promo_price' => $promoPriceBase,
                        'margin' => calculateMargin($resellerPriceBase, $customerPriceBase),
                        'margin_gst' => calculateMargin($resellerPriceGst, $customerPriceGst),
                    ];
                }
            }
        }
    }

    // Handle plan-based pricing (hosting, email, etc.)
    if (isset($resellerData['plans']) || hasNumericKeys($resellerData)) {
        $plans = $resellerData['plans'] ?? $resellerData;
        $customerPlans = $customerData['plans'] ?? $customerData;

        foreach ($plans as $planId => $planData) {
            if (!is_array($planData) || $planId === 'addons') {
                continue;
            }

            $customerPlanData = $customerPlans[$planId] ?? [];
            $actions = ['add' => 'New', 'renew' => 'Renew'];

            foreach ($actions as $actionKey => $actionName) {
                $actionPrices = $planData[$actionKey] ?? $planData['pricing'][$actionKey] ?? null;
                $customerActionPrices = $customerPlanData[$actionKey] ?? $customerPlanData['pricing'][$actionKey] ?? [];

                if (!is_array($actionPrices)) {
                    continue;
                }

                foreach ($actionPrices as $tenure => $resellerPrice) {
                    if (!is_numeric($resellerPrice)) {
                        continue;
                    }

                    $customerPrice = $customerActionPrices[$tenure] ?? $resellerPrice;

                    // Convert from paise if needed
                    $resellerPriceBase = convertFromPaise((float)$resellerPrice);
                    $customerPriceBase = convertFromPaise((float)$customerPrice);

                    // Calculate with GST
                    $resellerPriceGst = addGst($resellerPriceBase);
                    $customerPriceGst = addGst($customerPriceBase);

                    $items[] = [
                        'name' => formatProductName($productKey) . ' - Plan ' . $planId,
                        'action' => $actionName,
                        'tenure' => $tenure . ' month' . ($tenure > 1 ? 's' : ''),
                        'reseller_price' => $resellerPriceBase,
                        'reseller_price_gst' => $resellerPriceGst,
                        'customer_price' => $customerPriceBase,
                        'customer_price_gst' => $customerPriceGst,
                        'promo_price' => null,
                        'margin' => calculateMargin($resellerPriceBase, $customerPriceBase),
                        'margin_gst' => calculateMargin($resellerPriceGst, $customerPriceGst),
                    ];
                }
            }
        }
    }

    return $items;
}

/**
 * Check if array has numeric keys (indicating plan IDs)
 */
function hasNumericKeys(array $arr): bool
{
    foreach (array_keys($arr) as $key) {
        if (is_numeric($key)) {
            return true;
        }
    }
    return false;
}

/**
 * Find promotional price for a specific action and tenure
 */
function findPromoPrice(array $promos, string $action, string $tenure): ?float
{
    foreach ($promos as $promo) {
        if (isset($promo['actiontype']) && stripos($promo['actiontype'], $action) !== false) {
            if (isset($promo['resellerprice'])) {
                return (float)$promo['resellerprice'];
            }
        }
    }
    return null;
}

/**
 * Format product key into readable name
 */
function formatProductName(string $productKey): string
{
    // Remove common prefixes
    $name = preg_replace('/^(dot|dom)/', '.', $productKey);

    // Add spaces before capitals
    $name = preg_replace('/([a-z])([A-Z])/', '$1 $2', $name);

    // Capitalize first letter
    $name = ucfirst($name);

    return $name;
}

/**
 * Get cache status information
 */
function getCacheStatus(): array
{
    $config = getConfig();
    $cacheFiles = glob($config['cache_dir'] . '/*.json');

    $status = [
        'enabled' => $config['cache_enabled'],
        'ttl' => $config['cache_ttl'],
        'files' => count($cacheFiles),
        'oldest' => null,
        'newest' => null,
    ];

    if (!empty($cacheFiles)) {
        $times = array_map('filemtime', $cacheFiles);
        $status['oldest'] = date('Y-m-d H:i:s', min($times));
        $status['newest'] = date('Y-m-d H:i:s', max($times));
    }

    return $status;
}
