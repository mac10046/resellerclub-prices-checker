/**
 * ResellerClub Price Checker & Profit Monitor
 *
 * Copyright (c) 2025 Softlancer Solutions
 * Website: https://softlancersolutions.com
 *
 * This software requires attribution. See LICENSE file for details.
 * "Your Business Tech Partner"
 */

// Global state
let pricingData = {};
let sortState = {};
let currencyConfig = {
    currency: 'INR',
    symbol: '₹',
    gst_enabled: true,
    gst_rate: 18
};

// DOM Elements
const elements = {
    searchInput: document.getElementById('searchInput'),
    minMarginInput: document.getElementById('minMarginInput'),
    categoryFilter: document.getElementById('categoryFilter'),
    showLowMarginOnly: document.getElementById('showLowMarginOnly'),
    expandAllBtn: document.getElementById('expandAllBtn'),
    collapseAllBtn: document.getElementById('collapseAllBtn'),
    refreshBtn: document.getElementById('refreshBtn'),
    loadingIndicator: document.getElementById('loadingIndicator'),
    errorAlert: document.getElementById('errorAlert'),
    errorMessage: document.getElementById('errorMessage'),
    categoriesContainer: document.getElementById('categoriesContainer'),
    lastUpdated: document.getElementById('lastUpdated'),
    statsDisplay: document.getElementById('statsDisplay'),
    categoryTemplate: document.getElementById('categoryTemplate'),
    rowTemplate: document.getElementById('rowTemplate'),
};

/**
 * Initialize the application
 */
function init() {
    // Event listeners for filters
    elements.searchInput.addEventListener('input', debounce(applyFilters, 300));
    elements.minMarginInput.addEventListener('input', debounce(applyFilters, 300));
    elements.categoryFilter.addEventListener('change', applyFilters);
    elements.showLowMarginOnly.addEventListener('change', applyFilters);

    // Collapse/Expand buttons
    elements.expandAllBtn.addEventListener('click', expandAll);
    elements.collapseAllBtn.addEventListener('click', collapseAll);

    // Refresh button
    elements.refreshBtn.addEventListener('click', () => loadPrices(true));

    // Load initial data
    loadPrices();
}

/**
 * Debounce function for input events
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Format price with currency symbol
 */
function formatPrice(price) {
    if (price === null || price === undefined) {
        return '-';
    }
    return currencyConfig.symbol + parseFloat(price).toFixed(2);
}

/**
 * Get margin badge classes based on value (returns array for classList.add)
 */
function getMarginClasses(margin) {
    if (margin < 5) return ['bg-danger'];
    if (margin < 10) return ['bg-warning', 'text-dark'];
    if (margin < 20) return ['bg-info'];
    return ['bg-success'];
}

/**
 * Get row class based on margin
 */
function getRowClass(margin, threshold) {
    if (margin < threshold) {
        return 'table-danger low-margin';
    }
    return '';
}

/**
 * Load pricing data from API
 */
async function loadPrices(forceRefresh = false) {
    showLoading(true);
    hideError();

    try {
        const url = `api/fetch-prices.php?action=fetch${forceRefresh ? '&refresh=1' : ''}`;
        const response = await fetch(url);
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.error || 'Failed to fetch pricing data');
        }

        // Store currency configuration
        if (result.currency) {
            currencyConfig = result.currency;
            // Update GST indicator
            const gstIndicator = document.getElementById('gstIndicator');
            if (gstIndicator) {
                if (currencyConfig.gst_enabled) {
                    gstIndicator.textContent = `+${currencyConfig.gst_rate}% GST`;
                    gstIndicator.classList.remove('d-none');
                } else {
                    gstIndicator.classList.add('d-none');
                }
            }
        }

        pricingData = result.data;
        renderCategories();
        updateCategoryFilter();
        updateStats();

        if (result.timestamp) {
            elements.lastUpdated.textContent = `Updated: ${result.timestamp}`;
        }

        if (result.cache && result.cache.newest) {
            elements.lastUpdated.title = `Cache: ${result.cache.files} files, newest: ${result.cache.newest}`;
        }

    } catch (error) {
        showError(error.message);
    } finally {
        showLoading(false);
    }
}

/**
 * Show/hide loading indicator
 */
function showLoading(show) {
    elements.loadingIndicator.classList.toggle('d-none', !show);
    elements.categoriesContainer.classList.toggle('d-none', show);
}

/**
 * Show error message
 */
function showError(message) {
    elements.errorAlert.classList.remove('d-none');
    elements.errorMessage.textContent = message;
}

/**
 * Hide error message
 */
function hideError() {
    elements.errorAlert.classList.add('d-none');
}

/**
 * Render all categories
 */
function renderCategories() {
    elements.categoriesContainer.innerHTML = '';

    for (const [category, products] of Object.entries(pricingData)) {
        const categoryElement = createCategoryElement(category, products);
        elements.categoriesContainer.appendChild(categoryElement);
    }

    // Initialize sort state for each category
    document.querySelectorAll('.price-table').forEach(table => {
        const categoryId = table.closest('.category-card').dataset.category;
        sortState[categoryId] = { column: null, direction: 'asc' };
    });
}

/**
 * Create category card element
 */
function createCategoryElement(category, products) {
    const template = elements.categoryTemplate.content.cloneNode(true);
    const card = template.querySelector('.category-card');
    const categoryId = category.toLowerCase().replace(/\s+/g, '-');

    card.dataset.category = categoryId;

    // Set category name and count
    card.querySelector('.category-name').textContent = category;
    card.querySelector('.product-count').textContent = products.length;

    // Set up collapse
    const collapseBtn = card.querySelector('.collapse-btn');
    const collapseDiv = card.querySelector('.category-collapse');
    collapseDiv.id = `collapse-${categoryId}`;
    collapseBtn.setAttribute('data-bs-target', `#collapse-${categoryId}`);
    collapseBtn.setAttribute('aria-controls', `collapse-${categoryId}`);

    // Add collapse event listener for icon rotation
    collapseDiv.addEventListener('show.bs.collapse', () => {
        collapseBtn.querySelector('.collapse-icon').classList.remove('rotated');
    });
    collapseDiv.addEventListener('hide.bs.collapse', () => {
        collapseBtn.querySelector('.collapse-icon').classList.add('rotated');
    });

    // Populate table
    const tbody = card.querySelector('tbody');
    products.forEach(product => {
        const row = createProductRow(product);
        tbody.appendChild(row);
    });

    // Calculate category stats
    const avgMargin = products.reduce((sum, p) => sum + p.margin, 0) / products.length;
    const lowMarginCount = products.filter(p => p.margin < 10).length;
    card.querySelector('.category-stats').textContent =
        `Avg margin: ${avgMargin.toFixed(1)}% | Low margin: ${lowMarginCount}`;

    // Add sorting to table headers
    card.querySelectorAll('.sortable').forEach(header => {
        header.addEventListener('click', () => sortTable(categoryId, header.dataset.sort));
    });

    return card;
}

/**
 * Create product row element
 */
function createProductRow(product) {
    const template = elements.rowTemplate.content.cloneNode(true);
    const row = template.querySelector('tr');
    const threshold = parseFloat(elements.minMarginInput.value) || 0;

    // Store data attributes for filtering/sorting
    row.dataset.name = product.name.toLowerCase();
    row.dataset.action = product.action.toLowerCase();
    row.dataset.tenure = product.tenure;
    row.dataset.resellerPrice = product.reseller_price;
    row.dataset.customerPrice = product.customer_price;
    row.dataset.margin = product.margin;

    // Populate cells
    row.querySelector('.product-name').textContent = product.name;
    row.querySelector('.product-action').textContent = product.action;
    row.querySelector('.product-tenure').textContent = product.tenure;
    row.querySelector('.reseller-price').textContent = formatPrice(product.reseller_price);
    row.querySelector('.reseller-price-gst').textContent = formatPrice(product.reseller_price_gst);
    row.querySelector('.customer-price').textContent = formatPrice(product.customer_price);
    row.querySelector('.customer-price-gst').textContent = formatPrice(product.customer_price_gst);

    // Promo price
    if (product.promo_price !== null) {
        row.querySelector('.promo-price').innerHTML =
            `<span class="text-success">${formatPrice(product.promo_price)}</span>`;
    } else {
        row.querySelector('.promo-price').textContent = '-';
    }

    // Margin badge
    const marginBadge = row.querySelector('.margin-badge');
    marginBadge.textContent = product.margin.toFixed(1) + '%';
    marginBadge.classList.add(...getMarginClasses(product.margin));

    // Row highlighting
    row.className = getRowClass(product.margin, threshold);

    return row;
}

/**
 * Update category filter dropdown
 */
function updateCategoryFilter() {
    const categories = Object.keys(pricingData).sort();

    // Clear existing options except "All"
    while (elements.categoryFilter.options.length > 1) {
        elements.categoryFilter.remove(1);
    }

    categories.forEach(category => {
        const option = document.createElement('option');
        option.value = category.toLowerCase().replace(/\s+/g, '-');
        option.textContent = category;
        elements.categoryFilter.appendChild(option);
    });
}

/**
 * Apply all filters
 */
function applyFilters() {
    const searchTerm = elements.searchInput.value.toLowerCase().trim();
    const minMargin = parseFloat(elements.minMarginInput.value) || 0;
    const selectedCategory = elements.categoryFilter.value;
    const showLowOnly = elements.showLowMarginOnly.checked;

    let totalVisible = 0;
    let totalProducts = 0;

    document.querySelectorAll('.category-card').forEach(card => {
        const categoryId = card.dataset.category;
        const matchesCategory = !selectedCategory || categoryId === selectedCategory;

        if (!matchesCategory) {
            card.classList.add('d-none');
            return;
        }

        card.classList.remove('d-none');

        const rows = card.querySelectorAll('tbody tr');
        let visibleInCategory = 0;

        rows.forEach(row => {
            const name = row.dataset.name;
            const margin = parseFloat(row.dataset.margin);
            const threshold = minMargin;

            const matchesSearch = !searchTerm || name.includes(searchTerm);
            const matchesMargin = showLowOnly ? margin < threshold : true;
            const isVisible = matchesSearch && matchesMargin;

            row.classList.toggle('d-none', !isVisible);
            row.className = row.className.replace(/table-danger|low-margin/g, '').trim();

            if (isVisible) {
                visibleInCategory++;
                if (margin < threshold) {
                    row.classList.add('table-danger', 'low-margin');
                }
            }

            totalProducts++;
        });

        totalVisible += visibleInCategory;

        // Update visible count badge
        const countBadge = card.querySelector('.product-count');
        const totalInCategory = rows.length;
        if (visibleInCategory < totalInCategory) {
            countBadge.textContent = `${visibleInCategory}/${totalInCategory}`;
        } else {
            countBadge.textContent = totalInCategory;
        }

        // Hide category if no visible products
        if (visibleInCategory === 0 && (searchTerm || showLowOnly)) {
            card.classList.add('d-none');
        }
    });

    updateStats(totalVisible, totalProducts);
}

/**
 * Update statistics display
 */
function updateStats(visible, total) {
    if (visible !== undefined && total !== undefined) {
        elements.statsDisplay.textContent = `Showing ${visible} of ${total} products`;
    } else {
        let totalProducts = 0;
        let lowMarginCount = 0;
        const threshold = parseFloat(elements.minMarginInput.value) || 10;

        for (const products of Object.values(pricingData)) {
            totalProducts += products.length;
            lowMarginCount += products.filter(p => p.margin < threshold).length;
        }

        elements.statsDisplay.textContent =
            `Total: ${totalProducts} products | Below ${threshold}%: ${lowMarginCount}`;
    }
}

/**
 * Sort table by column
 */
function sortTable(categoryId, column) {
    const card = document.querySelector(`[data-category="${categoryId}"]`);
    const tbody = card.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));

    // Toggle sort direction
    if (sortState[categoryId].column === column) {
        sortState[categoryId].direction =
            sortState[categoryId].direction === 'asc' ? 'desc' : 'asc';
    } else {
        sortState[categoryId].column = column;
        sortState[categoryId].direction = 'asc';
    }

    const direction = sortState[categoryId].direction;
    const isNumeric = ['reseller_price', 'customer_price', 'margin'].includes(column);

    // Map column names to data attributes
    const columnMap = {
        'name': 'name',
        'action': 'action',
        'tenure': 'tenure',
        'reseller_price': 'resellerPrice',
        'customer_price': 'customerPrice',
        'margin': 'margin'
    };

    const dataAttr = columnMap[column] || column;

    rows.sort((a, b) => {
        let valA = a.dataset[dataAttr];
        let valB = b.dataset[dataAttr];

        if (isNumeric) {
            valA = parseFloat(valA) || 0;
            valB = parseFloat(valB) || 0;
        } else {
            valA = valA.toLowerCase();
            valB = valB.toLowerCase();
        }

        if (valA < valB) return direction === 'asc' ? -1 : 1;
        if (valA > valB) return direction === 'asc' ? 1 : -1;
        return 0;
    });

    // Reorder rows
    rows.forEach(row => tbody.appendChild(row));

    // Update sort indicators
    card.querySelectorAll('.sortable').forEach(header => {
        header.classList.remove('sort-asc', 'sort-desc');
        if (header.dataset.sort === column) {
            header.classList.add(direction === 'asc' ? 'sort-asc' : 'sort-desc');
        }
    });
}

/**
 * Expand all categories
 */
function expandAll() {
    document.querySelectorAll('.category-collapse').forEach(collapse => {
        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapse, { toggle: false });
        bsCollapse.show();
    });
}

/**
 * Collapse all categories
 */
function collapseAll() {
    document.querySelectorAll('.category-collapse').forEach(collapse => {
        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapse, { toggle: false });
        bsCollapse.hide();
    });
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', init);
