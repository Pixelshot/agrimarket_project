-- ============================================================
-- AgriMarket Solutions — Seed Data
-- Run AFTER schema.sql
-- All passwords are bcrypt hash of 'password'
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ── SUBSCRIPTION tiers ─────────────────────────────────────
INSERT INTO SUBSCRIPTION (tier, price_monthly, max_products, commission_rate, features) VALUES
('basic',    5.00,  20, 10.00, 'Up to 20 products|Basic analytics|Email support'),
('standard', 15.00, 75,  7.50, 'Up to 75 products|Advanced analytics|Priority support|Promotional tools'),
('premium',  35.00, -1,  5.00, 'Unlimited products|Full analytics suite|Dedicated support|Featured listings|API access');

-- ── USERS ──────────────────────────────────────────────────
-- password_hash for 'password' (PHP password_hash with PASSWORD_DEFAULT)
INSERT INTO USER (user_id, username, email, password_hash, role, first_name, last_name, phone, address, is_active) VALUES
(1, 'admin',        'admin@agrimarket.test',    '$2y$12$8vQpl3gxJllmn3Zlpo4fL.psfIzsuSpk0LAw0vM7AnnWrr9/.C8fO', 'admin',    'Aishah',  'Ibrahim',   '+60121234567', 'Putrajaya, Malaysia',          1),
(2, 'staff_john',   'john@agrimarket.test',     '$2y$12$8vQpl3gxJllmn3Zlpo4fL.psfIzsuSpk0LAw0vM7AnnWrr9/.C8fO', 'staff',    'Johan',   'Rizal',     '+60131234568', 'Shah Alam, Selangor',          1),
(3, 'vendor_grace', 'grace@freshfarms.test',    '$2y$12$8vQpl3gxJllmn3Zlpo4fL.psfIzsuSpk0LAw0vM7AnnWrr9/.C8fO', 'vendor',   'Farah',   'Abdullah',  '+60141234569', 'Cameron Highlands, Pahang',    1),
(4, 'vendor_kwame', 'kwame@kwameagro.test',     '$2y$12$8vQpl3gxJllmn3Zlpo4fL.psfIzsuSpk0LAw0vM7AnnWrr9/.C8fO', 'vendor',   'Hafiz',   'Yusof',     '+60151234570', 'Alor Setar, Kedah',            1),
(5, 'customer_ama', 'ama@example.test',         '$2y$12$8vQpl3gxJllmn3Zlpo4fL.psfIzsuSpk0LAw0vM7AnnWrr9/.C8fO', 'customer', 'Nurul',   'Hassan',    '+60161234571', 'Petaling Jaya, Selangor',      1),
(6, 'customer_dev', 'dev@example.test',         '$2y$12$8vQpl3gxJllmn3Zlpo4fL.psfIzsuSpk0LAw0vM7AnnWrr9/.C8fO', 'customer', 'Danial',  'Ahmad',     '+60171234572', 'Johor Bahru, Johor',           1),
-- Demo shortcut accounts (used on the login page)
(7, 'demo_vendor',   'vendor@agrimarket.test',   '$2y$12$dCA7quBn47A53buycZS4kegvq/D3dzft4BdzBSMEo7RHnTbsg/.Iu', 'vendor',   'Demo',  'Vendor',   NULL, NULL, 1),
(8, 'demo_customer', 'customer@agrimarket.test', '$2y$12$dCA7quBn47A53buycZS4kegvq/D3dzft4BdzBSMEo7RHnTbsg/.Iu', 'customer', 'Demo',  'Customer', NULL, NULL, 1),
(9, 'demo_staff',    'staff@agrimarket.test',    '$2y$12$dCA7quBn47A53buycZS4kegvq/D3dzft4BdzBSMEo7RHnTbsg/.Iu', 'staff',    'Demo',  'Staff',    NULL, NULL, 1);

-- ── VENDORS ────────────────────────────────────────────────
INSERT INTO VENDOR (vendor_id, user_id, business_name, business_desc, subscription_tier, subscription_end, bank_account, rating_avg, is_approved) VALUES
(1, 3, 'Fresh Farms Malaysia',   'We grow and sell premium organic produce from the Cameron Highlands. Specialising in maize, vegetables, and dairy.', 'standard', DATE_ADD(NOW(), INTERVAL 90 DAY), 'Maybank 512345678901', 4.60, 1),
(2, 4, 'Hafiz Agro Supplies',    'Quality livestock and poultry supplies direct from Kedah. Serving farmers across Malaysia since 2010.',                'premium',  DATE_ADD(NOW(), INTERVAL 60 DAY), 'CIMB 7601234567',     4.30, 1),
(3, 7, 'Demo Vendor Store',      'A demo vendor account for testing purposes.',                                                                          'basic',    DATE_ADD(NOW(), INTERVAL 90 DAY), NULL,                  0.00, 1);

-- ── CATEGORIES ────────────────────────────────────────────
INSERT INTO CATEGORY (category_id, name, slug, description, parent_id) VALUES
(1,  'Livestock',          'livestock',          'Farm animals for meat, milk, and work.',             NULL),
(2,  'Crops',              'crops',              'Grains, vegetables, fruits, and cash crops.',        NULL),
(3,  'Dairy',              'dairy',              'Milk, cheese, yoghurt, and butter.',                 NULL),
(4,  'Fish Farming',       'fish-farming',       'Farmed fish, prawns, and aquaculture supplies.',     NULL),
(5,  'Edible Forestry',    'edible-forestry',    'Forest-grown herbs, nuts, honey, and mushrooms.',   NULL),
(6,  'Miscellaneous',      'miscellaneous',      'Farming tools, seeds, fertilisers, and equipment.', NULL),
-- Subcategories
(7,  'Poultry',            'poultry',            'Chickens, ducks, turkeys.',                         1),
(8,  'Cattle',             'cattle',             'Beef and dairy cattle.',                            1),
(9,  'Goats & Sheep',      'goats-sheep',        'Goats and sheep for meat and dairy.',               1),
(10, 'Maize & Grains',     'maize-grains',       'Maize, sorghum, wheat, rice.',                     2),
(11, 'Vegetables',         'vegetables',         'Leafy greens, root vegetables, and more.',          2),
(12, 'Fruits',             'fruits',             'Tropical and subtropical fruits.',                  2);

-- ── PRODUCTS ───────────────────────────────────────────────
INSERT INTO PRODUCT (product_id, vendor_id, category_id, name, slug, description, specifications, packaging, price, stock_qty, low_stock_threshold, unit, is_active) VALUES
(1,  1, 10, 'Certified Maize Grain',       'certified-maize-grain',
 'Premium certified maize grain suitable for human consumption and animal feed.',
 'Moisture content: ≤13% | Purity: ≥98% | Variety: H614D hybrid', '90kg bag', 32.00, 500, 50, 'bag',  1),
(2,  1, 10, 'Organic Brown Rice',          'organic-brown-rice',
 'Organically grown brown rice with full nutritional profile intact.',
 'Moisture: ≤14% | No pesticides | Certified organic', '25kg bag', 28.50, 200, 30, 'bag', 1),
(3,  1, 11, 'Fresh Spinach Bundles',       'fresh-spinach-bundles',
 'Freshly harvested spinach, washed and bundled for retail or wholesale.',
 'Weight per bundle: ~500g | Shelf life: 3 days refrigerated', '10-bundle crate', 8.00,  150, 20, 'crate',1),
(4,  1, 11, 'Roma Tomatoes',               'roma-tomatoes',
 'Firm, ripe Roma tomatoes grown under drip irrigation.',
 'Weight: 60-80g per fruit | Brix: ≥4.5%', '10kg crate', 12.00, 300, 40, 'crate',1),
(5,  1, 3,  'Fresh Whole Milk',            'fresh-whole-milk',
 'Farm-fresh full-cream milk collected daily from grass-fed Friesian cows.',
 'Fat content: ≥3.5% | Pasteurised | Shelf life: 5 days', '1-litre bottle', 1.20,  800, 100,'litre', 1),
(6,  1, 3,  'Natural Yoghurt',             'natural-yoghurt',
 'Thick, creamy natural yoghurt made from fresh whole milk. No added sugar.',
 'Live cultures | Fat: 3.2% | Shelf life: 14 days', '500ml tub', 2.50,  200, 30, 'tub',  1),
(7,  2, 7,  'Day-Old Broiler Chicks',      'day-old-broiler-chicks',
 'Day-old Ross 308 broiler chicks, vaccinated against Marek\'s and ND.',
 'Strain: Ross 308 | Vaccinated: Marek\'s, ND | Sex: as hatched', 'Box of 100', 58.00, 50, 10, 'box',  1),
(8,  2, 7,  'Indigenous Hen (Live)',       'indigenous-hen-live',
 'Hardy, free-range indigenous hens, ideal for backyard farming.',
 'Average weight: 1.5–2kg | Age: 20+ weeks | Dewormed', 'Per bird', 9.00,  120, 15, 'bird', 1),
(9,  2, 1,  'Boer Goats (Breeding Pair)', 'boer-goats-breeding-pair',
 'Pure Boer goat breeding pair — one buck, one doe. Excellent meat conformation.',
 'Buck: 60kg+ | Doe: 45kg+ | Age: 18 months | Vaccinated', 'Per pair', 420.00, 8,  3,  'pair',  1),
(10, 2, 4,  'Tilapia Fingerlings',         'tilapia-fingerlings',
 'Nile tilapia fingerlings (GIFT strain) for pond or cage farming.',
 'Size: 3–5cm | Strain: GIFT | Disease-free certified', 'Bag of 500', 22.00, 400, 50, 'bag',  1),
(11, 2, 6,  'NPK Fertiliser 17:17:17',    'npk-fertiliser-17-17-17',
 'Balanced compound fertiliser suitable for maize, vegetables, and cash crops.',
 'Grade: 17:17:17 | Form: granular | Application: 50kg/acre', '50kg bag', 26.00, 600, 80, 'bag',  1),
(12, 2, 5,  'Raw Forest Honey',            'raw-forest-honey',
 'Unprocessed wild honey harvested from highland forest beehives.',
 'Moisture: ≤20% | HMF: <40mg/kg | No additives', '500g jar', 7.50,  250, 30, 'jar',  1),
(13, 1, 12, 'Sweet Mango (Ngowe)',         'sweet-mango-ngowe',
 'Juicy Ngowe mangoes from coastal farms. Best eaten fresh or juiced.',
 'Size: Grade A (>350g) | Brix: ≥14% | Shelf life: 7 days', '10kg box', 14.00, 180, 25, 'box',  1),
(14, 1, 2,  'Dry French Beans',            'dry-french-beans',
 'Export-quality French beans, sun-dried and sorted.',
 'Moisture: ≤12% | No weevils | Variety: Malaysia Improved', '25kg bag', 18.00, 400, 50, 'bag',  1),
(15, 2, 8,  'Dairy Heifer (Holstein)',     'dairy-heifer-holstein',
 'Holstein Friesian dairy heifer, 12 months old, from high-production lineage.',
 'Age: 12 months | Vaccinated | Expected yield: 15–20L/day at peak', 'Per animal', 850.00, 5,  2,  'animal',1);

-- ── ORDERS ─────────────────────────────────────────────────
INSERT INTO `ORDER` (order_id, customer_id, total_amount, status, shipping_addr, notes) VALUES
(1, 5, 154.00, 'delivered',   'Nurul Hassan, 12 Jalan Merdeka, Petaling Jaya, Selangor',   'Leave at gate'),
(2, 6, 58.00,  'processing',  'Danial Ahmad, 45 Jalan Tun Razak, Johor Bahru, Johor', NULL),
(3, 5,  28.50, 'pending',     'Nurul Hassan, 12 Jalan Merdeka, Petaling Jaya, Selangor',   NULL);

-- ── ORDER ITEMS ────────────────────────────────────────────
INSERT INTO ORDER_ITEM (order_id, product_id, vendor_id, quantity, unit_price, subtotal) VALUES
(1, 1,  1, 3,  32.00,  96.00),
(1, 5,  1, 10,  1.20,  12.00),
(1, 11, 2, 2,  26.00,  52.00),  -- (=160, but total 154 after rounding + no tax on seed)
(2, 7,  2, 1,  58.00,  58.00),
(3, 2,  1, 1,  28.50,  28.50);

-- ── ORDER TRACKING ─────────────────────────────────────────
INSERT INTO ORDER_TRACKING (order_id, status, note, updated_by) VALUES
(1, 'pending',          'Order placed',                1),
(1, 'processing',       'Payment confirmed',           1),
(1, 'shipped',          'Dispatched via courier',      2),
(1, 'out_for_delivery', 'Out with delivery agent',     2),
(1, 'delivered',        'Delivered and signed for',    2),
(2, 'pending',          'Order placed',                1),
(2, 'processing',       'Vendor confirmed order',      2),
(3, 'pending',          'Awaiting payment confirmation',1);

-- ── PAYMENTS ───────────────────────────────────────────────
INSERT INTO PAYMENT (order_id, method, amount, status, transaction_ref, paid_at) VALUES
(1, 'mobile_payment', 154.00, 'completed', 'AGM-20240101-XK9TQ', NOW()),
(2, 'bank_transfer',   58.00, 'completed', 'AGM-20240202-ZM3PW', NOW()),
(3, 'mobile_payment',  28.50, 'pending',    NULL,                  NULL);

-- ── REVIEWS ────────────────────────────────────────────────
INSERT INTO REVIEW (review_type, product_id, vendor_id, customer_id, order_id, rating, comment, status) VALUES
('product', 1,  NULL, 5, 1, 5, 'Excellent maize! Well sorted and packed, arrived on time.', 'approved'),
('product', 5,  NULL, 5, 1, 4, 'Fresh and tasty. Would prefer slightly longer shelf life.', 'approved'),
('product', 11, NULL, 5, 1, 5, 'Great fertiliser, good price. Already seeing results.', 'approved'),
('vendor',  NULL, 1,  5, 1, 5, 'Fresh Farms Malaysia is superb! Will definitely order again.', 'approved'),
('product', 7,  NULL, 6, 2, 5, 'All 100 chicks arrived healthy. Very happy.', 'pending');

-- ── NOTIFICATIONS ──────────────────────────────────────────
INSERT INTO NOTIFICATION (user_id, type, title, message, is_read, link) VALUES
(5, 'order_update', 'Order #1 Delivered', 'Your order has been delivered. Thank you for shopping with AgriMarket!', 1, '/pages/orders.php'),
(5, 'order_update', 'Order #2 Processing', 'Your order #2 is being processed by the vendor.', 0, '/pages/orders.php'),
(3, 'low_stock',    'Low Stock Alert: Maize Grain', 'Certified Maize Grain stock is at 500 units — consider restocking soon.', 0, '/vendor_panel/dashboard.php'),
(1, 'review',       'New Review Pending', 'A new product review is awaiting moderation.', 0, '/admin/dashboard.php?tab=reviews'),
(2, 'task',         'Task Assigned: Review Listings', 'Admin has assigned you a new task.', 0, '/staff/dashboard.php');

-- ── STAFF TASKS ────────────────────────────────────────────
INSERT INTO STAFF_TASK (task_id, assigned_to, assigned_by, title, description, priority, status, due_date) VALUES
(1, 2, 1, 'Review and moderate product listings', 'Check all new product listings for accuracy and compliance with platform guidelines.', 'high',   'in_progress', DATE_ADD(NOW(), INTERVAL 3 DAY)),
(2, 2, 1, 'Respond to customer support tickets',  'Review open support tickets and provide resolutions within SLA.',                     'medium', 'pending',     DATE_ADD(NOW(), INTERVAL 5 DAY)),
(3, 2, 1, 'Verify vendor business documents',     'Cross-check vendor registration documents and flag any anomalies.',                   'urgent', 'pending',     DATE_ADD(NOW(), INTERVAL 1 DAY));

-- ── ARTICLES (Knowledge Hub) ───────────────────────────────
INSERT INTO ARTICLE (author_id, title, slug, content, category, status, views) VALUES
(1, 'Getting Started with Drip Irrigation', 'getting-started-drip-irrigation',
'Drip irrigation is one of the most water-efficient methods available to Malaysian smallholder farmers...\n\nKey benefits include:\n- Up to 50% water savings compared to flood irrigation\n- Reduced weed growth\n- Lower incidence of fungal disease\n\nSetting up a basic drip system requires a water source (tank or borehole), a filter, a mainline pipe, and lateral drip lines...\n\nAlways inspect emitters weekly for blockages. Flush the system monthly for best results.',
'farming_technique', 'published', 142),

(2, 'Understanding Maize Market Prices in Malaysia', 'maize-market-prices-malaysia',
'Maize prices in Malaysia fluctuate significantly between harvest and lean seasons. Understanding these patterns can help farmers plan their sales strategically...\n\nTypical price calendar:\n- Post-harvest (April–June): prices are lowest due to glut\n- Mid-year (July–September): prices begin to recover\n- Pre-harvest (November–February): prices peak\n\nFarmers who store maize safely and sell in the January–March window typically earn 30–50% more per bag.\n\nStorage tips: ensure moisture below 13%, use certified grain bags, and apply diatomaceous earth for pest control.',
'market_pricing', 'published', 98),

(1, 'Profitable Broiler Farming for Beginners', 'profitable-broiler-farming-beginners',
'Broiler chickens reach market weight (2–2.5kg) in just 5–6 weeks, making them one of the fastest returns on investment in livestock farming...\n\nKey considerations:\n- Choose a reputable hatchery for day-old chicks\n- Maintain brooder temperature at 32°C for the first week, reducing by 2°C weekly\n- Use a balanced finisher feed from week 4\n- Biosecurity is critical: disinfect housing between batches\n\nA well-managed flock of 500 birds can yield a net profit of RM400–RM600 per cycle after all costs.',
'livestock', 'published', 205),

(2, 'Soil Testing: Why Every Farmer Should Do It', 'soil-testing-why-every-farmer-should',
'Soil testing takes the guesswork out of fertiliser application and can save you significant money each season...\n\nA basic soil test measures pH, nitrogen (N), phosphorus (P), and potassium (K).\n\nMost Malaysian soils are acidic (pH 4.5–5.5). Liming to raise pH to 6.0–6.5 dramatically improves nutrient uptake.\n\nHow to take a soil sample:\n1. Collect 15–20 sub-samples from across your field at 20cm depth\n2. Mix thoroughly\n3. Submit a 500g sample to your nearest agricultural lab\n\nCost: typically RM3–RM8 per sample. Results available in 5–7 days.',
'farming_technique', 'draft', 12);

-- ── USER PREFERENCES ──────────────────────────────────────
INSERT INTO USER_PREFERENCES (user_id, pref_key, pref_value) VALUES
(1, 'notify_email', '1'), (1, 'notify_sms', '0'), (1, 'notify_push', '1'), (1, 'theme', 'light'),
(2, 'notify_email', '1'), (2, 'notify_sms', '1'), (2, 'notify_push', '1'), (2, 'theme', 'light'),
(3, 'notify_email', '1'), (3, 'notify_sms', '1'), (3, 'notify_push', '0'), (3, 'theme', 'light'),
(5, 'notify_email', '1'), (5, 'notify_sms', '1'), (5, 'notify_push', '1'), (5, 'theme', 'light'),
(6, 'notify_email', '1'), (6, 'notify_sms', '0'), (6, 'notify_push', '1'), (6, 'theme', 'dark');

-- ── SEARCH LOG (sample analytics data) ────────────────────
INSERT INTO SEARCH_LOG (query_term, user_id, result_count, source, created_at) VALUES
('maize',      5,    3, 'shop', DATE_SUB(NOW(), INTERVAL 5 DAY)),
('maize',      NULL, 3, 'api',  DATE_SUB(NOW(), INTERVAL 4 DAY)),
('organic',    5,    2, 'shop', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('chicks',     6,    1, 'api',  DATE_SUB(NOW(), INTERVAL 3 DAY)),
('fertiliser', NULL, 1, 'shop', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('goat',       5,    1, 'shop', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('tilapia',    6,    1, 'api',  DATE_SUB(NOW(), INTERVAL 1 DAY)),
('honey',      NULL, 1, 'shop', NOW()),
('maize',      6,    3, 'shop', NOW()),
('milk',       5,    1, 'api',  NOW());

-- ── PAGE VIEWS (sample analytics data) ────────────────────
INSERT INTO PAGE_VIEW (product_id, user_id, created_at) VALUES
(1,  5,    DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1,  6,    DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1,  NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(5,  5,    DATE_SUB(NOW(), INTERVAL 5 DAY)),
(5,  6,    DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7,  6,    DATE_SUB(NOW(), INTERVAL 4 DAY)),
(7,  NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7,  5,    DATE_SUB(NOW(), INTERVAL 1 DAY)),
(10, 6,    DATE_SUB(NOW(), INTERVAL 2 DAY)),
(12, 5,    DATE_SUB(NOW(), INTERVAL 1 DAY)),
(12, NULL, NOW()),
(3,  5,    NOW()),
(9,  6,    NOW());

SET FOREIGN_KEY_CHECKS = 1;
