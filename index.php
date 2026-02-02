<!--
    ResellerClub Price Checker & Profit Monitor

    Copyright (c) 2025 Softlancer Solutions
    Website: https://softlancersolutions.com

    This software requires attribution. See LICENSE file for details.
    "Your Business Tech Partner"
-->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResellerClub Price Checker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="bi bi-currency-dollar"></i> ResellerClub Price Checker
            </span>
            <div class="d-flex align-items-center gap-2">
                <span id="gstIndicator" class="badge bg-info">+18% GST</span>
                <span id="lastUpdated" class="text-light small"></span>
                <button id="refreshBtn" class="btn btn-outline-light btn-sm" title="Refresh prices">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-3">
        <!-- Filter Controls -->
        <div class="card mb-3 filter-card">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="searchInput" class="form-label">
                            <i class="bi bi-search"></i> Search Product
                        </label>
                        <input type="text" class="form-control" id="searchInput"
                               placeholder="Filter by product name...">
                    </div>
                    <div class="col-md-3">
                        <label for="minMarginInput" class="form-label">
                            <i class="bi bi-percent"></i> Min Profit Margin
                        </label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="minMarginInput"
                                   value="0" min="0" max="100" step="1">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="categoryFilter" class="form-label">
                            <i class="bi bi-funnel"></i> Category
                        </label>
                        <select class="form-select" id="categoryFilter">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="btn-group w-100">
                            <button id="expandAllBtn" class="btn btn-outline-primary">
                                <i class="bi bi-arrows-expand"></i> Expand All
                            </button>
                            <button id="collapseAllBtn" class="btn btn-outline-secondary">
                                <i class="bi bi-arrows-collapse"></i> Collapse All
                            </button>
                        </div>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-12">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" id="showLowMarginOnly">
                            <label class="form-check-label" for="showLowMarginOnly">
                                Show only low margin products (below threshold)
                            </label>
                        </div>
                        <span id="statsDisplay" class="ms-3 text-muted small"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Loading Indicator -->
        <div id="loadingIndicator" class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 text-muted">Fetching pricing data...</p>
        </div>

        <!-- Error Alert -->
        <div id="errorAlert" class="alert alert-danger d-none" role="alert">
            <i class="bi bi-exclamation-triangle"></i>
            <span id="errorMessage"></span>
            <button type="button" class="btn btn-sm btn-outline-danger ms-3" onclick="loadPrices()">
                Try Again
            </button>
        </div>

        <!-- Categories Container -->
        <div id="categoriesContainer"></div>
    </div>

    <!-- Category Template -->
    <template id="categoryTemplate">
        <div class="card mb-3 category-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 category-title">
                    <button class="btn btn-link text-decoration-none p-0 collapse-btn"
                            type="button" data-bs-toggle="collapse">
                        <i class="bi bi-chevron-down collapse-icon"></i>
                        <span class="category-name"></span>
                        <span class="badge bg-secondary ms-2 product-count"></span>
                    </button>
                </h5>
                <div class="category-stats small text-muted"></div>
            </div>
            <div class="collapse show category-collapse">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0 price-table">
                            <thead class="table-dark">
                                <tr>
                                    <th class="sortable" data-sort="name">
                                        Product <i class="bi bi-arrow-down-up"></i>
                                    </th>
                                    <th class="sortable" data-sort="action">
                                        Action <i class="bi bi-arrow-down-up"></i>
                                    </th>
                                    <th class="sortable" data-sort="tenure">
                                        Tenure <i class="bi bi-arrow-down-up"></i>
                                    </th>
                                    <th class="sortable text-end" data-sort="reseller_price">
                                        Cost (Base) <i class="bi bi-arrow-down-up"></i>
                                    </th>
                                    <th class="text-end">Cost +GST</th>
                                    <th class="sortable text-end" data-sort="customer_price">
                                        Sell (Base) <i class="bi bi-arrow-down-up"></i>
                                    </th>
                                    <th class="text-end">Sell +GST</th>
                                    <th class="text-end">Promo</th>
                                    <th class="sortable text-end" data-sort="margin">
                                        Margin % <i class="bi bi-arrow-down-up"></i>
                                    </th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Row Template -->
    <template id="rowTemplate">
        <tr>
            <td class="product-name"></td>
            <td class="product-action"></td>
            <td class="product-tenure"></td>
            <td class="text-end reseller-price"></td>
            <td class="text-end reseller-price-gst text-muted"></td>
            <td class="text-end customer-price"></td>
            <td class="text-end customer-price-gst text-muted"></td>
            <td class="text-end promo-price"></td>
            <td class="text-end margin-cell">
                <span class="badge margin-badge"></span>
            </td>
        </tr>
    </template>

    <!-- Footer -->
    <footer class="bg-dark text-light py-3 mt-4">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <span class="text-muted">Built by</span>
                    <a href="https://softlancersolutions.com" target="_blank" class="text-info text-decoration-none fw-bold">
                        Softlancersolutions.com
                    </a>
                    <span class="text-muted">- "Your Business Tech Partner"</span>
                </div>
                <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
                    <a href="https://buymeacoffee.com/softlancer" target="_blank" class="btn btn-sm btn-outline-warning">
                        <i class="bi bi-cup-hot-fill"></i> Buy Me a Coffee
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
