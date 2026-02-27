<?php
/**
 * Application Constants
 * This file holds all the app-wide settings, fixed values, and arrays
 * that we reuse across the whole project. Think of it as the central config.
 */

// ── Site Identity ────────────────────────────────────────────
// Basic info about the site like its name, tagline, and contact details
define('SITE_NAME', 'AgriMarket Solutions');
define('SITE_TAGLINE', 'Your Digital Agricultural Marketplace');
define('SITE_VERSION', '1.0.0');
define('SITE_EMAIL', 'support@agrimarket.example.com');
define('SITE_PHONE', '+60 (755) 2525-AGRI');

// ── University Footer ────────────────────────────────────────
// Disclaimer text shown in the footer since this is a coursework project
define(
    'FOOTER_DISCLAIMER',
    'AgriMarket Solutions is a fictitious business created for academic purposes only. ' .
    'This website is part of a university coursework submission.'
);
define('COURSE_NAME', 'Web Application Development');

// ── Paths ────────────────────────────────────────────────────
// URL and directory paths used for navigation and file uploads
define('BASE_URL', 'http://localhost:8000');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB in bytes

// ── Allowed Upload Types ─────────────────────────────────────
// MIME types we accept for image uploads (array of strings)
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// MIME types we accept for CSV file uploads (array of strings)
define('ALLOWED_CSV_TYPES', [
    'text/csv',
    'text/plain',
    'application/csv',
    'application/vnd.ms-excel'
]);

// ── Tax and Pricing ──────────────────────────────────────────
// These are float and integer constants used in price calculations
define('TAX_RATE', 0.06);              // 6% tax rate (float)
define('FREE_SHIPPING_OVER', 100.00);  // orders above RM100 get free shipping (float)
define('SHIPPING_FEE', 8.50);          // flat shipping fee if under the threshold (float)
define('LOW_STOCK_THRESHOLD', 10);     // warn vendors when stock drops below this (integer)
define('CURRENCY_SYMBOL', 'RM');       // Malaysian Ringgit symbol (string)
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // same as MAX_FILE_SIZE, kept as an alias

// ── Pagination ───────────────────────────────────────────────
// How many items to show per page on different listing pages (integers)
define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE', 10);
define('ARTICLES_PER_PAGE', 9);

// ── Max Product Comparison ───────────────────────────────────
// Users can compare up to this many products side by side (integer)
define('MAX_COMPARE_ITEMS', 4);

// ── User Roles (1D array) ────────────────────────────────────
// Simple flat array listing all the possible roles a user can have
const ROLES = ['admin', 'staff', 'vendor', 'customer'];

// ── Order Statuses (associative array) ───────────────────────
// Maps the internal status key to a human readable label
const ORDER_STATUSES = [
    'pending' => 'Pending',
    'processing' => 'Processing',
    'shipped' => 'Shipped',
    'out_for_delivery' => 'Out for Delivery',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
    'refunded' => 'Refunded',
];

// ── Payment Methods (associative array) ──────────────────────
// All the payment options available at checkout
const PAYMENT_METHODS = [
    'credit_card' => 'Credit Card',
    'debit_card' => 'Debit Card',
    'mobile_payment' => 'Mobile Payment',
    'bank_transfer' => 'Bank Transfer',
    'cash_on_delivery' => 'Cash on Delivery',
];

// ── Agricultural Product Categories (multidimensional array) ─
// Each category has a name, slug, description, and an array of subcategories.
// This makes it a nested (2D) array since each entry contains another array inside it.
const AGRI_CATEGORIES = [
    [
        'name' => 'Livestock',
        'slug' => 'livestock',
        'description' => 'Cattle, poultry, hogs, and other farm animals',
        'subcategories' => [
            ['name' => 'Cattle', 'slug' => 'cattle'],
            ['name' => 'Poultry', 'slug' => 'poultry'],
            ['name' => 'Hogs', 'slug' => 'hogs'],
        ],
    ],
    [
        'name' => 'Crops',
        'slug' => 'crops',
        'description' => 'Grains, cereals, hay, and field crops',
        'subcategories' => [
            ['name' => 'Corn', 'slug' => 'corn'],
            ['name' => 'Soybeans', 'slug' => 'soybeans'],
            ['name' => 'Hay', 'slug' => 'hay'],
        ],
    ],
    [
        'name' => 'Edible Forestry',
        'slug' => 'edible-forestry',
        'description' => 'Nuts and edible products from forest cultivation',
        'subcategories' => [
            ['name' => 'Almonds', 'slug' => 'almonds'],
            ['name' => 'Walnuts', 'slug' => 'walnuts'],
        ],
    ],
    [
        'name' => 'Dairy',
        'slug' => 'dairy',
        'description' => 'Milk, cheese, butter, and dairy products',
        'subcategories' => [
            ['name' => 'Fresh Milk', 'slug' => 'fresh-milk'],
            ['name' => 'Cheese', 'slug' => 'cheese'],
            ['name' => 'Butter', 'slug' => 'butter'],
        ],
    ],
    [
        'name' => 'Fish Farming',
        'slug' => 'fish-farming',
        'description' => 'Farmed fish, shellfish, and aquaculture products',
        'subcategories' => [
            ['name' => 'Tilapia', 'slug' => 'tilapia'],
            ['name' => 'Catfish', 'slug' => 'catfish'],
            ['name' => 'Shrimp', 'slug' => 'shrimp'],
        ],
    ],
    [
        'name' => 'Miscellaneous',
        'slug' => 'miscellaneous',
        'description' => 'Honey, beeswax, and other agricultural products',
        'subcategories' => [
            ['name' => 'Honey', 'slug' => 'honey'],
            ['name' => 'Beeswax', 'slug' => 'beeswax'],
        ],
    ],
];

// ── Subscription Tiers (multidimensional array) ──────────────
// Each tier has a price, product limit, commission rate, and a list of features.
// This is another example of a nested array with multiple data types inside.
const SUBSCRIPTION_TIERS = [
    'basic' => [
        'price' => 0.00,
        'max_products' => 10,
        'commission_rate' => 8.0,
        'features' => ['Up to 10 product listings', 'Basic analytics', 'Email support'],
    ],
    'standard' => [
        'price' => 29.99,
        'max_products' => 50,
        'commission_rate' => 5.0,
        'features' => ['Up to 50 listings', 'Advanced analytics', 'Priority support', 'Bulk CSV upload'],
    ],
    'premium' => [
        'price' => 79.99,
        'max_products' => 999,
        'commission_rate' => 2.5,
        'features' => ['Unlimited listings', 'Full analytics', '24/7 support', 'Bulk upload', 'Featured placement'],
    ],
];

// ── Task Priorities (1D array) ───────────────────────────────
// Simple flat array of priority levels for staff tasks
const TASK_PRIORITIES = ['low', 'medium', 'high', 'urgent'];

// ── Article Categories (associative array) ───────────────────
// Maps internal keys to display names for knowledge hub articles
const ARTICLE_CATEGORIES = [
    'farming_technique' => 'Farming Techniques',
    'market_pricing' => 'Market Pricing',
    'livestock' => 'Livestock',
    'crops' => 'Crops',
    'general' => 'General',
];
