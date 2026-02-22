# 🌾 AgriMarket Solutions

> A full-featured agricultural e-commerce platform connecting farmers and multi-vendors with buyers.  
> Built with **pure PHP (OOP) · MySQL · HTML · CSS · JavaScript** — no external libraries or frameworks.

AgriMarket Solutions serves as both a **digital marketplace** for agricultural products (livestock, crops, dairy, fish farming, edible forestry, equipment) and an **agricultural knowledge hub** with articles on farming techniques, market pricing, and best practices.

---

## 📋 Prerequisites

| Requirement | Minimum Version |
|-------------|-----------------|
| **PHP**     | 8.0+            |
| **MySQL**   | 5.7+ / 8.0+    |

No Composer, npm, or any package manager is needed.

---

## 🚀 How to Run

### 1. Clone the repository

```bash
git clone <repo-url>
cd agrimarket_project
```

### 2. Set up the database

Make sure MySQL is running, then:

```bash
# Create the database
mysql -u root -e "CREATE DATABASE IF NOT EXISTS agrimarket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Import schema (17 tables)
mysql -u root agrimarket < database/schema.sql

# Import seed data (sample users, products, orders, etc.)
mysql -u root agrimarket < database/seed.sql
```

> If your MySQL requires a password, add `-p` to the commands above.

### 3. Configure database credentials

Edit `config/database.php` if your MySQL credentials differ from the defaults:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'agrimarket');
define('DB_USER', 'root');
define('DB_PASS', '');        // Add your password here if needed
```

### 4. Start the PHP development server

```bash
php -S localhost:8000
```

### 5. Open in browser

Navigate to **[http://localhost:8000](http://localhost:8000)**

---

## 🔑 Demo Accounts

All demo accounts use the password: **`password`**

| Role       | Email                      | Dashboard                  |
|------------|----------------------------|----------------------------|
| **Admin**    | `admin@agrimarket.test`    | Stats, users, vendors, reports, articles |
| **Staff**    | `john@agrimarket.test`     | Tasks, reviews, performance |
| **Vendor**   | `grace@freshfarms.test`    | Products, bulk upload, orders, subscription |
| **Customer** | `ama@example.test`         | Shop, cart, orders, profile |

---

## 📁 Project Structure

```
agrimarket_project/
│
├── index.php                    # Landing page (hero, featured products, categories)
│
├── config/
│   ├── constants.php            # Site-wide constants, arrays, and configuration
│   └── database.php             # PDO singleton database connection
│
├── classes/                     # OOP PHP classes (13 files)
│   ├── User.php                 # Base class — auth, profile, preferences
│   ├── Admin.php                # Extends User — platform management, reports
│   ├── Staff.php                # Extends User — task management, moderation
│   ├── Vendor.php               # Extends User — products, orders, subscriptions
│   ├── Customer.php             # Extends User — order history, reordering
│   ├── Product.php              # Product CRUD, search, stock management
│   ├── Cart.php                 # Shopping cart operations
│   ├── Order.php                # Order creation, tracking, status updates
│   ├── Payment.php              # Mock payment processing
│   ├── Review.php               # Product & vendor reviews, moderation
│   ├── Notification.php         # In-app notifications + dispatch to services
│   ├── NotificationService.php  # Mock email/SMS/push (logs to files)
│   └── Article.php              # Knowledge hub article management
│
├── includes/
│   ├── header.php               # HTML <head>, meta tags, CSS links
│   ├── nav.php                  # Role-aware navigation bar
│   ├── footer.php               # Footer with university disclaimer
│   ├── auth_check.php           # Authentication & role-based access helpers
│   └── functions.php            # Utility functions (sanitize, format, upload, etc.)
│
├── auth/
│   ├── login.php                # Login page with demo account quick-fill
│   ├── register.php             # Customer + Vendor registration
│   └── logout.php               # Session destroy + redirect
│
├── pages/
│   ├── shop.php                 # Product catalog with search, filter, compare
│   ├── product.php              # Product detail, reviews, add to cart
│   ├── cart.php                 # Shopping cart with comparison modal
│   ├── checkout.php             # 3-step checkout (address → payment → confirm)
│   ├── orders.php               # Order history with tracking timeline
│   ├── profile.php              # Profile, notifications, security, settings
│   └── knowledge.php            # Agricultural knowledge hub articles
│
├── admin/
│   └── dashboard.php            # Admin panel (stats, users, vendors, reports, articles, reviews, staff)
│
├── vendor_panel/
│   └── dashboard.php            # Vendor panel (products, bulk upload, orders, subscription)
│
├── staff/
│   └── dashboard.php            # Staff panel (tasks, review moderation, performance)
│
├── api/                         # JSON API endpoints
│   ├── cart.php                 # AJAX cart operations
│   ├── search.php               # Live search suggestions
│   ├── compare.php              # Product comparison list management
│   └── notifications.php        # Notification actions + order detail
│
├── assets/
│   ├── css/
│   │   ├── style.css            # Global styles (1000+ lines)
│   │   ├── admin.css            # Admin/staff dashboard styles
│   │   └── vendor.css           # Vendor panel styles
│   └── js/
│       ├── main.js              # Modals, tabs, flash messages, live search
│       ├── cart.js              # AJAX cart + badge updates
│       └── compare.js           # Product comparison UI
│
├── database/
│   ├── schema.sql               # 17 tables with FK constraints & indexes
│   └── seed.sql                 # Sample data (users, products, orders, etc.)
│
├── uploads/
│   ├── products/                # Product images
│   ├── avatars/                 # User profile photos
│   ├── csv/                     # Vendor bulk upload CSVs
│   └── logs/                    # Mock notification log files
│
└── AGRIMARKET_PLAN.md           # Full project plan & TODO checklist
```

---

## 🧩 Core Features

### 1. User Authentication & Security
- Login / logout / registration for all 4 roles
- Role-based access control on every protected page
- Password hashing with `bcrypt`

### 2. Product Management
- Full CRUD with image upload
- Search, filter by category/price, sort
- Bulk CSV upload for vendors

### 3. Shopping Cart & Orders
- Session-aware cart with AJAX updates
- Product comparison (side-by-side)
- 3-step checkout flow
- 5 mock payment methods (credit card, debit, mobile, bank transfer, COD)
- Real-time order tracking with status timeline

### 4. Customer Management
- Profile editing with avatar upload
- Order history & reorder functionality
- Saved preferences

### 5. Vendor Management
- Vendor registration with admin approval
- Product, order & subscription management
- 3 subscription tiers (Basic, Standard, Premium)
- Dashboard with sales statistics

### 6. Ratings & Reviews
- Product and vendor reviews with star ratings
- Purchase verification before review submission
- Admin & staff moderation (approve/reject)

### 7. Notifications & Alerts
- In-app notifications (order updates, low-stock, promos, tasks)
- Mock email, SMS & push notifications (logged to files)
- User-configurable notification channel preferences

### 8. Reports & Analytics
- Sales reports with date range filtering
- Top products by units sold
- Revenue breakdown by category
- Most searched terms
- Most viewed products

### 9. Staff Management
- Task assignment with priority levels & due dates
- Task status tracking & performance metrics
- Review moderation capability

### 10. Knowledge Hub
- Agricultural articles (farming techniques, market pricing)
- Category filtering & search
- View count tracking
- Admin article management (create, publish, draft, delete)

---

## 🗄️ Database Schema (17 Tables)

| Table | Purpose |
|-------|---------|
| `USER` | All user accounts (admin, staff, vendor, customer) |
| `VENDOR` | Vendor business profiles & subscription info |
| `SUBSCRIPTION` | Tier definitions (basic, standard, premium) |
| `CATEGORY` | Product categories with subcategory support |
| `PRODUCT` | Product listings with specs, pricing, stock |
| `CART` | Shopping cart items per user |
| `ORDER` | Customer orders with 7-state status flow |
| `ORDER_ITEM` | Line items per order |
| `ORDER_TRACKING` | Order status change history |
| `PAYMENT` | Payment records (mock processed) |
| `REVIEW` | Product & vendor reviews |
| `NOTIFICATION` | In-app notifications |
| `STAFF_TASK` | Admin-assigned tasks for staff |
| `ARTICLE` | Knowledge hub content |
| `USER_PREFERENCES` | Per-user settings (notification channels, theme) |
| `SEARCH_LOG` | Search query analytics |
| `PAGE_VIEW` | Product page view analytics |

---

## ⚙️ Technical Requirements Covered

| Requirement | Implementation |
|-------------|---------------|
| Variables & Constants | Used throughout; `config/constants.php` defines 30+ constants |
| 1D & 2D Arrays | Role lists, category trees, report data, CSV rows |
| String Manipulation | `slugify()`, `sanitize()`, `formatCurrency()`, `truncateText()` |
| Files & Directories | CSV upload, image upload, mock notification log files |
| OOP & Inheritance | 13 classes; `Admin`, `Staff`, `Vendor`, `Customer` extend `User` |
| Control Structures | Conditionals, loops, switch statements throughout |
| SQL Database | MySQL with 17 tables, PDO prepared statements |
| No External Libraries | Pure PHP/HTML/CSS/JS only |

---

## 📝 Notes

- All prices are displayed in **RM** (Malaysian Ringgit)
- Payment processing is **simulated** (95% success rate mock)
- Email / SMS / Push notifications are **mocked** — logged to `uploads/logs/`
- This is a **fictitious business** created for academic purposes as part of a university coursework submission

---

## 👥 Team

| Name   | Role                  |
|--------|-----------------------|
| Hazri  | Lead + Core Developer |

---

*AgriMarket Solutions is a fictitious business created for academic purposes only. This website is part of a university coursework submission.*
