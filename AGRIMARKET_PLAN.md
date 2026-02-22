# AgriMarket Solutions — Project Plan & TODO Checklist

> **University Assignment** | PHP E-Commerce Web Application  
> **Stack:** Pure PHP (OOP) · MySQL · HTML · CSS · JavaScript  
> **No external libraries or frameworks permitted**

---

## What We're Building

AgriMarket Solutions is a full-featured agricultural e-commerce platform that connects farmers and multi-vendors with buyers. The platform serves as both a digital marketplace and an agricultural knowledge hub.

### Domain & Product Categories

The marketplace specialises in agricultural products:

- **Livestock** — cattle, poultry, hogs
- **Crops** — corn, soybeans, hay
- **Edible Forestry Products** — almonds, walnuts
- **Dairy** — milk products
- **Fish Farming** — farmed fish, seafood
- **Miscellaneous** — honey, beeswax, etc.

### User Roles

| Role | Description |
| --- | --- |
| **Customer** | Browses products, adds to cart, places orders, writes reviews |
| **Vendor** | Lists agricultural products, manages inventory, tracks orders, chooses subscription tier |
| **Staff** | Assigned tasks by admin, manages content (articles), moderate reviews |
| **Admin** | Full platform control — users, vendors, reports, system settings |

### Key Architectural Decisions

- Single `USER` table with `role` ENUM — no separate role tables
- Vendors self-register; admin must approve before their products are visible
- All prices displayed in **RM** (Malaysian Ringgit) — defined by `CURRENCY_SYMBOL` constant
- Payments are mock-simulated (no real gateway) — credit/debit card, mobile payment, bank transfer, cash on delivery forms
- Notifications are in-app (stored in DB) plus mock email/SMS/push (logged to files in `uploads/logs/`)
- Product comparison is session-based (no extra DB table)
- Bulk product upload uses CSV file parsing (demonstrates file/directory operations)
- 13 web pages total — modals and tabs used to consolidate features within the 10–15 page limit

---

## Database Schema (17 Tables)

| Table | Purpose |
| --- | --- |
| `USER` | All roles: admin, staff, vendor, customer |
| `VENDOR` | Vendor business profile, approval status, subscription tier |
| `CATEGORY` | Product categories (self-referencing for subcategories) |
| `PRODUCT` | Listings with specs, packaging, pricing, stock |
| `ORDER` | Customer orders with 7-state status flow |
| `ORDER_ITEM` | Line items per order (vendor-level) |
| `ORDER_TRACKING` | Status change history for real-time tracking |
| `CART` | Per-user cart items (unique user+product constraint) |
| `PAYMENT` | Mock payment records (1:1 with ORDER) |
| `REVIEW` | Product AND vendor reviews (discriminated by `review_type`) |
| `NOTIFICATION` | In-app notifications (order, low-stock, promo, task, system) |
| `STAFF_TASK` | Tasks assigned by admin to staff with priority & status |
| `SUBSCRIPTION` | Tier lookup table (basic / standard / premium) |
| `ARTICLE` | Knowledge hub articles (farming techniques, market pricing) |
| `USER_PREFERENCES` | Per-user settings (notification channels, theme) as key-value pairs |
| `SEARCH_LOG` | Logs every search query for analytics (term, user, timestamp) |
| `PAGE_VIEW` | Logs product page views for analytics (product, user, timestamp) |

---

## OOP Class Hierarchy

```text
User (base class)
├── properties: user_id, username, email, role, is_active
├── methods: login(), logout(), getProfile(), updateProfile(), hashPassword()
│
├── Admin extends User
│   └── getStats(), manageUsers(), approveVendor(), generateReport(), manageArticles()
│
├── Staff extends User
│   └── getTasks(), updateTask(), getPerformance(), moderateReview()
│
├── Vendor extends User
│   └── getProducts(), getOrders(), getSubscription(), bulkUploadFromCSV()
│
└── Customer extends User
    └── getCart(), placeOrder(), getOrderHistory(), reorder(), savePreference()

Product       — getAll($filters), getById(), create(), update(), delete(), search(), compare()
Order         — create(), updateStatus(), getByCustomer(), getByVendor(), getTracking()
Cart          — add(), update(), remove(), getItems(), clear(), getTotal()
Review        — create(), moderate(), getByProduct(), getByVendor(), getAverageRating()
Payment       — create(), updateStatus(), mockProcess($method)
Notification  — create(), markRead(), getUnread(), getAll(), sendLowStockAlerts(), sendPromotional()
NotificationService — sendEmail(), sendSMS(), sendPush() (mock — logs to files)
Article       — getAll(), getById(), create(), update(), delete(), incrementViews()
```

---

## Page Map (13 Pages)

| # | File | Access | Features |
| --- | --- | --- | --- |
| 1 | `index.php` | All | Hero banner, featured products, category grid |
| 2 | `auth/login.php` | Guest | Login form, redirect by role |
| 3 | `auth/register.php` | Guest | Customer + Vendor registration (type selector) |
| 4 | `pages/shop.php` | All | Catalog, search, filter, compare panel |
| 5 | `pages/product.php` | All | Product detail, specs, reviews (write review modal) |
| 6 | `pages/cart.php` | Customer | Cart, comparison table modal |
| 7 | `pages/checkout.php` | Customer | Checkout, payment form, order confirmation |
| 8 | `pages/orders.php` | Customer | Order history, reorder, tracking timeline modal |
| 9 | `pages/profile.php` | All auth | Profile edit, notifications, security, account settings (tabs) |
| 10 | `pages/knowledge.php` | All | Article listing + inline/modal article reader |
| 11 | `admin/dashboard.php` | Admin | Stats, users, vendor approval, reports, articles (tabs) |
| 12 | `vendor_panel/dashboard.php` | Vendor | Products, bulk upload, orders, subscription (tabs) |
| 13 | `staff/dashboard.php` | Staff | Tasks, performance tracking (tabs + modals) |

**Not counted as pages:** `auth/logout.php` (redirect script), `api/*.php` (JSON endpoints)

---

## Coursework Requirements Coverage

| Requirement | Implementation |
| --- | --- |
| Variables | Used throughout all pages and class methods |
| Constants | `config/constants.php` — SITE_NAME, TAX_RATE, UPLOAD_DIR, LOW_STOCK_THRESHOLD, ROLES[], AGRI_CATEGORIES[] |
| 1D Arrays | Role list, category list, payment methods, status options, preference keys |
| Multidimensional arrays | Report data, parsed CSV rows, order items, product comparison list, search analytics |
| Strings | `slugify()`, `sanitize()`, `formatCurrency()`, `truncateText()` in `functions.php` |
| Files & Directories | CSV bulk upload (fopen/fgetcsv), image file upload (move_uploaded_file), directory existence check (is_dir/mkdir), mock notification log files (fopen/fwrite/fclose) |
| OOP classes | 13 class files in `classes/` |
| Inheritance | Admin/Staff/Vendor/Customer all extend User |
| Conditionals | Role guards, stock checks, payment routing, status validation |
| Loops | Product listings, cart iteration, CSV row processing, report generation |
| Functions | Utility function library in `includes/functions.php` |
| Role-based access | `auth_check.php` required on every protected page |
| Footer on every page | `includes/footer.php` — "This is a fictitious business created for [Course Name], [University]" |
| All pages linked | Navigation + role-specific dashboards + breadcrumbs |
| MySQL storage | All data persisted across 17 tables |
| No external libraries | Pure PHP/HTML/CSS/JS only |

---

## TODO Checklist

### Stage 1 — Database

- [x] Write `database/schema.sql` (all 17 tables, InnoDB, utf8mb4, FK constraints)
- [x] Write `database/seed.sql` (sample data: 6 users, 2 vendors, 12 categories, 15 products, orders, reviews, articles, preferences, search logs, page views)
- [x] Test schema imports cleanly with no errors

### Stage 2 — Configuration & Infrastructure

- [x] `config/database.php` — PDO singleton connection class
- [x] `config/constants.php` — all app-wide constants and arrays
- [x] `includes/functions.php` — utility functions (slugify, sanitize, formatCurrency, truncateText, redirect, flashMessage)
- [x] `includes/auth_check.php` — `require_role($role)` and `is_logged_in()` helpers
- [x] `includes/header.php` — `<head>`, meta, CSS links
- [x] `includes/footer.php` — fictitious business disclaimer, links
- [x] `includes/nav.php` — role-aware navigation bar
- [x] Create `uploads/products/`, `uploads/avatars/`, `uploads/csv/` directories with `.gitkeep`

### Stage 3 — OOP Classes

- [x] `classes/User.php` — base class
- [x] `classes/Admin.php` — extends User
- [x] `classes/Staff.php` — extends User
- [x] `classes/Vendor.php` — extends User
- [x] `classes/Customer.php` — extends User
- [x] `classes/Product.php`
- [x] `classes/Cart.php`
- [x] `classes/Order.php`
- [x] `classes/Payment.php`
- [x] `classes/Review.php`
- [x] `classes/Notification.php`
- [x] `classes/Article.php`
- [x] `classes/NotificationService.php` — mock email/SMS/push (logs to files)

### Stage 4 — Authentication Pages

- [x] `auth/register.php` — customer/vendor registration form + PHP handler
- [x] `auth/login.php` — login form + session creation + role-based redirect
- [x] `auth/logout.php` — session destroy + redirect

### Stage 5 — Public Pages

- [x] `index.php` — home/landing page (hero, featured products, categories)
- [x] `pages/shop.php` — product catalog, search, filter by category/price, comparison panel
- [x] `pages/product.php` — product detail, specs, packaging, add to cart, reviews, vendor info
- [x] `pages/knowledge.php` — article listing, article reader (inline expand or modal)

### Stage 6 — Customer Pages

- [x] `pages/cart.php` — cart items, quantities, remove, totals, comparison modal
- [x] `pages/checkout.php` — address form, payment method selection (mock), order summary, confirmation
- [x] `pages/orders.php` — order history table, reorder button, tracking timeline modal
- [x] `pages/profile.php` — profile edit, notification inbox, security, account settings (tabs)

### Stage 7 — Admin Panel

- [x] `admin/dashboard.php`
  - [x] Tab: Dashboard stats (total users, orders, revenue, top products)
  - [x] Tab: User management (list, activate/deactivate, change role)
  - [x] Tab: Vendor approval (pending vendors list, approve/reject)
  - [x] Tab: Sales reports (date range filter, revenue by category, popular products, most searched, most viewed)
  - [x] Tab: Articles management (list, publish/draft, delete)

### Stage 8 — Vendor Panel

- [x] `vendor_panel/dashboard.php`
  - [x] Tab: Product list (CRUD, activate/deactivate)
  - [x] Tab: Add/Edit product (modal or inline form)
  - [x] Tab: Bulk upload (CSV file upload, parse & insert, error reporting)
  - [x] Tab: Orders (orders containing vendor's products, update fulfillment status)
  - [x] Tab: Subscription tier (current plan, upgrade options, mock payment)

### Stage 9 — Staff Panel

- [x] `staff/dashboard.php`
  - [x] Tab: My tasks (list, filter by status/priority, mark complete)
  - [x] Tab: Performance stats (tasks completed, on-time rate)
  - [x] Modal: Task detail / update notes

### Stage 10 — AJAX API Endpoints

- [x] `api/cart.php` — add, update quantity, remove item (JSON response)
- [x] `api/search.php` — live product search suggestions (JSON)
- [x] `api/compare.php` — add/remove from comparison session list (JSON)
- [x] `api/notifications.php` — mark notification as read, get unread count, order detail HTML (JSON)

### Stage 11 — Assets (CSS & JS)

- [x] `assets/css/style.css` — global layout, typography, cards, modals, responsive
- [x] `assets/css/admin.css` — admin panel tab layout, tables, stat cards
- [x] `assets/css/vendor.css` — vendor panel specific styles
- [x] `assets/js/main.js` — modal open/close, tab switching, flash messages, live search
- [x] `assets/js/cart.js` — AJAX cart operations, cart count badge update
- [x] `assets/js/compare.js` — add to compare, comparison table render, session management

### Stage 12 — Enhancement Features

- [x] **Mock Email/SMS/Push Notifications**
  - [x] Create `classes/NotificationService.php` (mock email, SMS, push — logs to files)
  - [x] Update `classes/Notification.php` to dispatch via NotificationService
  - [x] Create `uploads/logs/` directory for notification log files
  - [x] Add `USER_PREFERENCES` table to schema
  - [x] Add preference methods to `User.php` (`getPreferences`, `savePreferences`)

- [x] **Search Analytics & Reports**
  - [x] Create `SEARCH_LOG` table in schema
  - [x] Create `PAGE_VIEW` table in schema
  - [x] Log searches in `api/search.php` and `pages/shop.php`
  - [x] Log product page views in `pages/product.php`
  - [x] Add `getMostSearched()` and `getMostViewedProducts()` to `Admin.php`
  - [x] Add Most Searched and Most Viewed cards to admin Reports tab

- [x] **Account Settings Page**
  - [x] Add "Settings" tab to `pages/profile.php`
  - [x] Notification channel toggles (email, SMS, push on/off)
  - [x] Display preferences (theme selector)
  - [x] Wire settings to `USER_PREFERENCES` table

- [x] Seed data for preferences, search logs, and page views

### Stage 13 — Final Review

- [x] Verify all 13 pages are linked to each other via navigation
- [x] Confirm footer appears on all 13 pages with university disclaimer
- [x] Test all 4 role logins (admin, staff, vendor, customer)
- [x] Verify role guards block unauthorised access
- [x] Test order flow end-to-end (add to cart → checkout → payment mock → order confirmation → order tracking)
- [x] Test CSV bulk upload with sample file
- [x] Test product comparison (add 2+ products, view comparison table)
- [x] Verify low-stock notification triggers when stock drops below threshold
- [x] Check mock email/SMS/push logs are created in `uploads/logs/`
- [x] Verify search analytics appear in admin reports
- [x] Verify settings tab saves and loads preferences
- [x] Check all forms have validation (client-side JS + server-side PHP)
- [x] Test responsive layout on mobile viewport

---

## File Delivery Checklist

```text
agrimarket/
├── [x] index.php
├── [x] assets/css/style.css
├── [x] assets/css/admin.css
├── [x] assets/css/vendor.css
├── [x] assets/js/main.js
├── [x] assets/js/cart.js
├── [x] assets/js/compare.js
├── [x] classes/User.php
├── [x] classes/Admin.php
├── [x] classes/Staff.php
├── [x] classes/Vendor.php
├── [x] classes/Customer.php
├── [x] classes/Product.php
├── [x] classes/Order.php
├── [x] classes/Cart.php
├── [x] classes/Payment.php
├── [x] classes/Review.php
├── [x] classes/Notification.php
├── [x] classes/Article.php
├── [x] classes/NotificationService.php
├── [x] config/database.php
├── [x] config/constants.php
├── [x] includes/header.php
├── [x] includes/footer.php
├── [x] includes/nav.php
├── [x] includes/auth_check.php
├── [x] includes/functions.php
├── [x] auth/login.php
├── [x] auth/register.php
├── [x] auth/logout.php
├── [x] pages/shop.php
├── [x] pages/product.php
├── [x] pages/cart.php
├── [x] pages/checkout.php
├── [x] pages/orders.php
├── [x] pages/profile.php
├── [x] pages/knowledge.php
├── [x] admin/dashboard.php
├── [x] vendor_panel/dashboard.php
├── [x] staff/dashboard.php
├── [x] api/cart.php
├── [x] api/search.php
├── [x] api/compare.php
├── [x] api/notifications.php
├── [x] database/schema.sql
├── [x] database/seed.sql
└── [x] uploads/logs/   (mock email/SMS/push log files)
```

---

*This is a fictitious business created for academic purposes.*
