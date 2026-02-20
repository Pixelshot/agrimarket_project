<?php
/**
 * Application Constants — AgriMarket Solutions
 * All app-wide constants, arrays, and configuration values.
 */

// ── Site Identity ────────────────────────────────────────────
define('SITE_NAME',    'AgriMarket Solutions');
define('SITE_TAGLINE', 'Your Digital Agricultural Marketplace');
define('SITE_VERSION', '1.0.0');
define('SITE_EMAIL',   'support@agrimarket.example.com');
define('SITE_PHONE',   '+1 (800) 555-AGRI');

// ── University Footer ────────────────────────────────────────
define('FOOTER_DISCLAIMER',
    'AgriMarket Solutions is a fictitious business created for academic purposes only. ' .
    'This website is part of a university coursework submission.'
);
define('COURSE_NAME', 'Web Application Development');

// ── Paths ────────────────────────────────────────────────────
define('BASE_URL',    'http://localhost:8000');
define('UPLOAD_DIR',  __DIR__ . '/../uploads/');
define('UPLOAD_URL',  BASE_URL . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

// ── Allowed upload types ─────────────────────────────────────
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_CSV_TYPES',   ['text/csv', 'text/plain', 'application/csv',
                                'application/vnd.ms-excel']);

// ── Tax & Pricing ────────────────────────────────────────────
define('TAX_RATE',           0.06);  // 6%
define('FREE_SHIPPING_OVER', 100.00);
define('SHIPPING_FEE',       8.50);
define('LOW_STOCK_THRESHOLD', 10);
define('CURRENCY_SYMBOL',    'RM');
define('MAX_UPLOAD_SIZE',    5 * 1024 * 1024); // 5 MB (alias for MAX_FILE_SIZE)

// ── Pagination ───────────────────────────────────────────────
define('PRODUCTS_PER_PAGE',  12);
define('ORDERS_PER_PAGE',    10);
define('ARTICLES_PER_PAGE',  9);

// ── Max product comparison ───────────────────────────────────
define('MAX_COMPARE_ITEMS', 4);

// ── User Roles (1D array) ────────────────────────────────────
const ROLES = ['admin', 'staff', 'vendor', 'customer'];

// ── Order Statuses (1D array) ────────────────────────────────
const ORDER_STATUSES = [
    'pending'          => 'Pending',
    'processing'       => 'Processing',
    'shipped'          => 'Shipped',
    'out_for_delivery' => 'Out for Delivery',
    'delivered'        => 'Delivered',
    'cancelled'        => 'Cancelled',
    'refunded'         => 'Refunded',
];

// ── Payment Methods (1D array) ───────────────────────────────
const PAYMENT_METHODS = [
    'credit_card'      => 'Credit Card',
    'debit_card'       => 'Debit Card',
    'mobile_payment'   => 'Mobile Payment',
    'bank_transfer'    => 'Bank Transfer',
    'cash_on_delivery' => 'Cash on Delivery',
];

// ── Agricultural Product Categories (multidimensional array) ─
// Each entry: name, slug, description, subcategories[]
const AGRI_CATEGORIES = [
    [
        'name'        => 'Livestock',
        'slug'        => 'livestock',
        'description' => 'Cattle, poultry, hogs, and other farm animals',
        'subcategories' => [
            ['name' => 'Cattle',  'slug' => 'cattle'],
            ['name' => 'Poultry', 'slug' => 'poultry'],
            ['name' => 'Hogs',    'slug' => 'hogs'],
        ],
    ],
    [
        'name'        => 'Crops',
        'slug'        => 'crops',
        'description' => 'Grains, cereals, hay, and field crops',
        'subcategories' => [
            ['name' => 'Corn',     'slug' => 'corn'],
            ['name' => 'Soybeans', 'slug' => 'soybeans'],
            ['name' => 'Hay',      'slug' => 'hay'],
        ],
    ],
    [
        'name'        => 'Edible Forestry',
        'slug'        => 'edible-forestry',
        'description' => 'Nuts and edible products from forest cultivation',
        'subcategories' => [
            ['name' => 'Almonds', 'slug' => 'almonds'],
            ['name' => 'Walnuts', 'slug' => 'walnuts'],
        ],
    ],
    [
        'name'        => 'Dairy',
        'slug'        => 'dairy',
        'description' => 'Milk, cheese, butter, and dairy products',
        'subcategories' => [
            ['name' => 'Fresh Milk', 'slug' => 'fresh-milk'],
            ['name' => 'Cheese',     'slug' => 'cheese'],
            ['name' => 'Butter',     'slug' => 'butter'],
        ],
    ],
    [
        'name'        => 'Fish Farming',
        'slug'        => 'fish-farming',
        'description' => 'Farmed fish, shellfish, and aquaculture products',
        'subcategories' => [
            ['name' => 'Tilapia', 'slug' => 'tilapia'],
            ['name' => 'Catfish', 'slug' => 'catfish'],
            ['name' => 'Shrimp',  'slug' => 'shrimp'],
        ],
    ],
    [
        'name'        => 'Miscellaneous',
        'slug'        => 'miscellaneous',
        'description' => 'Honey, beeswax, and other agricultural products',
        'subcategories' => [
            ['name' => 'Honey',   'slug' => 'honey'],
            ['name' => 'Beeswax', 'slug' => 'beeswax'],
        ],
    ],
];

// ── Subscription Tiers (multidimensional array) ──────────────
const SUBSCRIPTION_TIERS = [
    'basic' => [
        'price'           => 0.00,
        'max_products'    => 10,
        'commission_rate' => 8.0,
        'features'        => ['Up to 10 product listings', 'Basic analytics', 'Email support'],
    ],
    'standard' => [
        'price'           => 29.99,
        'max_products'    => 50,
        'commission_rate' => 5.0,
        'features'        => ['Up to 50 listings', 'Advanced analytics', 'Priority support', 'Bulk CSV upload'],
    ],
    'premium' => [
        'price'           => 79.99,
        'max_products'    => 999,
        'commission_rate' => 2.5,
        'features'        => ['Unlimited listings', 'Full analytics', '24/7 support', 'Bulk upload', 'Featured placement'],
    ],
];

// ── Task Priorities (1D array) ───────────────────────────────
const TASK_PRIORITIES = ['low', 'medium', 'high', 'urgent'];

// ── Article Categories (1D array) ────────────────────────────
const ARTICLE_CATEGORIES = [
    'farming_technique' => 'Farming Techniques',
    'market_pricing'    => 'Market Pricing',
    'livestock'         => 'Livestock',
    'crops'             => 'Crops',
    'general'           => 'General',
];
