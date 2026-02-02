<?php
/**
 * ResellerClub Price Checker & Profit Monitor - API Endpoint
 *
 * Copyright (c) 2025 Softlancer Solutions
 * Website: https://softlancersolutions.com
 *
 * This software requires attribution. See LICENSE file for details.
 * "Your Business Tech Partner"
 */

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/../includes/functions.php';

try {
    $action = $_GET['action'] ?? 'fetch';
    $forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';

    switch ($action) {
        case 'fetch':
            $data = getAllPricingData($forceRefresh);
            echo json_encode([
                'success' => true,
                'data' => $data,
                'currency' => getCurrencyConfig(),
                'cache' => getCacheStatus(),
                'timestamp' => date('Y-m-d H:i:s'),
            ]);
            break;

        case 'clear-cache':
            clearCache();
            echo json_encode([
                'success' => true,
                'message' => 'Cache cleared successfully',
            ]);
            break;

        case 'cache-status':
            echo json_encode([
                'success' => true,
                'cache' => getCacheStatus(),
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid action',
            ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
    ]);
}
