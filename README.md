# ResellerClub Price Checker & Profit Monitor

**Stop selling at a loss!** Instantly identify products where your profit margins are too low or even negative.

---

## The Problem Every Reseller Faces

As a ResellerClub reseller, you manage **hundreds of products** across domains, hosting, SSL, email, and more. Each product has:
- Your **cost price** (what you pay ResellerClub)
- Your **selling price** (what your customers pay you)
- Different pricing for **registration, renewal, and transfer**
- Multiple **tenure options** (1 year, 2 years, etc.)

**Manually checking profit margins across all these combinations is nearly impossible.**

Many resellers unknowingly sell products at a **loss** or with margins so thin that payment gateway fees eat up all profit.

---

## The Solution

This **Price Checker & Profit Monitor** connects directly to your ResellerClub account via API and:

- Fetches **all your reseller (cost) prices**
- Fetches **all your customer (selling) prices**
- Calculates **profit margins automatically**
- Highlights **low-margin products in red**
- Shows **GST-inclusive prices** (for Indian resellers)
- Groups everything **by category** for easy review

---

## Screenshots

### Dashboard Overview
![Price Checker Dashboard](assets/images/Resellerclub%20-%20Price%20Checker%201.png)
*See all your products with cost, selling price, and profit margin at a glance*

### Products Organized by Category with Filters
![Product Categories and Filters](assets/images/Resellerclub%20-%20Product%20Categorised%20+%20Filters.png)
*Filter by category, search by name, and find low-margin products instantly*

### Smart Caching for Fast Loading
![Cached Data Info](assets/images/Resellerclub%20-%20Price%20Data%20Cached%20Info.png)
*Data is cached for 1 hour to reduce API calls and speed up loading*

---

## Key Features

| Feature | Benefit |
|---------|---------|
| **Profit Margin Calculator** | Instantly see which products make money and which don't |
| **Low Margin Alerts** | Red highlighting for products below your threshold |
| **Category Grouping** | Domains, Hosting, SSL, Email - all organized separately |
| **GST Support** | See prices with and without 18% GST (India) |
| **Search & Filter** | Find any product instantly by name |
| **Collapsible Tables** | Collapse categories you don't need to see |
| **Column Sorting** | Sort by name, price, or margin |
| **Smart Caching** | Fast loading with 1-hour cache (API recommended) |
| **One-Click Refresh** | Force refresh when you need latest prices |

---

## Installation

### Requirements
- PHP 7.4 or higher
- cURL extension enabled
- ResellerClub reseller account with API access

### Step 1: Download

```bash
git clone https://github.com/softlancersolutions/resellerclub-price-checker.git
cd resellerclub-price-checker
```

Or download the ZIP and extract to your web server.

### Step 2: Configure

1. Copy the example config:
   ```bash
   cp config.example.php config.php
   ```

2. Edit `config.php` with your credentials:
   ```php
   return [
       'base_url' => 'https://httpapi.com',  // Live API
       'auth_userid' => 'YOUR_RESELLER_ID',  // From: User Profile > Manage Profile
       'api_key' => 'YOUR_API_KEY',          // From: Settings > API

       // ... other settings
   ];
   ```

### Step 3: Whitelist Your IP

**Important:** ResellerClub requires IP whitelisting for API access.

1. Login to your ResellerClub panel
2. Go to **Settings > API**
3. Add your server's IP address
4. Wait 30-60 minutes for activation

### Step 4: Access

Open `index.php` in your browser:
```
https://yourdomain.com/price-checker/
```

---

## Configuration Options

Edit `config.php` to customize:

```php
return [
    // API Settings
    'base_url' => 'https://httpapi.com',      // Live: httpapi.com, Test: test.httpapi.com
    'auth_userid' => 'YOUR_RESELLER_ID',
    'api_key' => 'YOUR_API_KEY',

    // Cache Settings
    'cache_enabled' => true,
    'cache_ttl' => 3600,                      // 1 hour (recommended)

    // Currency (for Indian resellers)
    'currency' => 'INR',
    'currency_symbol' => '₹',

    // GST Settings
    'gst_enabled' => true,
    'gst_rate' => 18,                         // 18% GST in India

    // Price Format
    'prices_in_paise' => false,               // Set true if prices show 100x higher

    // Profit Threshold
    'default_margin_threshold' => 10,         // Highlight margins below 10%
];
```

---

## How to Find Products Sold at Loss

1. **Set your minimum margin** in the filter box (e.g., 10%)
2. **Check "Show only low margin products"** checkbox
3. **Review the red-highlighted rows** - these are below your threshold
4. **Go to ResellerClub panel** and adjust customer prices

### Pro Tip
Set your minimum margin to at least **5-10%** to cover:
- Payment gateway fees (2-3%)
- Support costs
- Your profit

---

## Understanding the Columns

| Column | Description |
|--------|-------------|
| **Product** | Product name (domain TLD, hosting plan, etc.) |
| **Action** | Register, Renew, or Transfer |
| **Tenure** | Duration (1 year, 2 years, 12 months, etc.) |
| **Cost (Base)** | What you pay ResellerClub (without GST) |
| **Cost +GST** | Your cost including 18% GST |
| **Sell (Base)** | What customer pays you (without GST) |
| **Sell +GST** | Customer price including 18% GST |
| **Promo** | Promotional price if active |
| **Margin %** | Your profit margin percentage |

### Margin Badges
- 🟢 **Green (20%+)** - Healthy margin
- 🔵 **Blue (10-20%)** - Acceptable margin
- 🟡 **Yellow (5-10%)** - Low margin, review needed
- 🔴 **Red (<5%)** - Critical! Likely selling at loss

---

## Frequently Asked Questions

### Why don't prices match my ResellerClub panel?

1. **GST:** Panel shows prices WITH GST, API returns WITHOUT GST. Compare the "+GST" columns.
2. **Paise:** If prices are 100x higher, set `'prices_in_paise' => true` in config.

### How often should I check?

- **Weekly:** Quick review of low-margin products
- **After price changes:** ResellerClub updates pricing periodically
- **Before promotions:** Ensure you're not selling at a loss during sales

### Is my API key safe?

- `config.php` is in `.gitignore` - never committed to git
- Use `.htaccess` to block direct access (included)
- Host on HTTPS for security

### Can I use this for multiple reseller accounts?

Yes! Create separate installations or modify config to switch accounts.

---

## Security Notes

- **Never commit `config.php`** - it contains your API credentials
- The `cache/` and `includes/` folders have `.htaccess` protection
- Always use HTTPS in production
- Regularly rotate your API key

---

## Contributing

Found a bug or have a feature request?

1. Fork the repository
2. Create your feature branch
3. Submit a pull request

---

## Support

- **Issues:** [GitHub Issues](https://github.com/softlancersolutions/resellerclub-price-checker/issues)
- **Demo:** [https://softlancersolutions.com/rsclub/](https://softlancersolutions.com/rsclub/)

---

## Support This Project

If this tool helped you identify loss-making products and saved you money, consider buying me a coffee!

[![Buy Me A Coffee](https://img.shields.io/badge/Buy%20Me%20A%20Coffee-%245-orange?style=for-the-badge&logo=buy-me-a-coffee)](https://www.buymeacoffee.com/abdeali.c)

Your support helps maintain and improve this tool for the reseller community!

---

## License

**Attribution Required License**

Copyright (c) 2025 [Softlancer Solutions](https://softlancersolutions.com)

Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the "Software"), to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, subject to the following conditions:

1. **Attribution Required:** The above copyright notice, this permission notice, and **visible credit to "Softlancer Solutions (https://softlancersolutions.com)"** shall be included in all copies or substantial portions of the Software, including but not limited to:
   - Footer or about section of any deployed application
   - README or documentation of any derivative work
   - Source code comments in modified versions

2. **No Removal of Credits:** You may not remove, obscure, or modify the attribution to Softlancer Solutions in the user interface, documentation, or source code.

3. **Share-Alike:** If you distribute modified versions, you must clearly indicate the changes made while maintaining the original attribution.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.

---

## About

Built with ❤️ by [Softlancer Solutions](https://softlancersolutions.com) - **Your Business Tech Partner**

Helping resellers maximize their profits since 2015.

**Stop losing money. Start monitoring your margins today!**

[![Live Demo](https://img.shields.io/badge/Try%20Live%20Demo-Click%20Here-blue?style=for-the-badge)](https://softlancersolutions.com/rsclub/)
[![Buy Me A Coffee](https://img.shields.io/badge/Buy%20Me%20A%20Coffee-Support-orange?style=for-the-badge&logo=buy-me-a-coffee)](https://buymeacoffee.com/softlancer)
