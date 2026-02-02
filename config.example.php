<?php
/**
 * ResellerClub Price Checker - Configuration Example
 *
 * SETUP INSTRUCTIONS:
 * 1. Copy this file to config.php
 * 2. Update with your ResellerClub API credentials
 * 3. Whitelist your server IP in ResellerClub panel (Settings > API)
 *
 * Get your credentials from: Settings > API in your ResellerClub panel
 */

return [
    // ===================
    // API SETTINGS
    // ===================

    // API Base URL
    // Live: https://httpapi.com
    // Test: https://test.httpapi.com (for testing with demo account)
    'base_url' => 'https://httpapi.com',

    // Your Reseller ID (found at User Profile > Manage Profile)
    'auth_userid' => 'YOUR_RESELLER_ID',

    // Your API Key (found at Settings > API > View API Key)
    'api_key' => 'YOUR_API_KEY',

    // ===================
    // CACHE SETTINGS
    // ===================

    // Enable caching (recommended to reduce API calls)
    'cache_enabled' => true,

    // Cache duration in seconds (3600 = 1 hour, recommended by ResellerClub)
    'cache_ttl' => 3600,

    // Cache directory (default: ./cache/)
    'cache_dir' => __DIR__ . '/cache',

    // ===================
    // CURRENCY SETTINGS
    // ===================

    // Currency code (INR, USD, EUR, etc.)
    'currency' => 'INR',

    // Currency symbol for display
    'currency_symbol' => '₹',

    // ===================
    // PRICE CONVERSION
    // ===================

    // Set to true if API returns prices in paise/cents (subunits)
    // If prices appear 100x higher than expected, enable this
    'prices_in_paise' => false,

    // ===================
    // GST SETTINGS (INDIA)
    // ===================

    // Enable GST calculation (for Indian resellers)
    'gst_enabled' => true,

    // GST rate percentage (18% in India)
    'gst_rate' => 18,

    // ===================
    // USD CONVERSION (OPTIONAL)
    // ===================

    // Show USD equivalent column
    'show_usd_equivalent' => false,

    // USD to INR conversion rate (update periodically)
    'usd_to_inr_rate' => 83.50,

    // ===================
    // DISPLAY SETTINGS
    // ===================

    // Default profit margin warning threshold (percentage)
    // Products below this margin will be highlighted in red
    'default_margin_threshold' => 10,
];
