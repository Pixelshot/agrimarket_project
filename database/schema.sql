-- ============================================================
-- AgriMarket Solutions — Database Schema
-- Engine: InnoDB | Charset: utf8mb4
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS agrimarket;
CREATE DATABASE agrimarket
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE agrimarket;

-- ------------------------------------------------------------
-- 1. USER
--    Stores all platform users across all roles.
-- ------------------------------------------------------------
CREATE TABLE USER (
    user_id       INT            AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)    NOT NULL UNIQUE,
    email         VARCHAR(100)   NOT NULL UNIQUE,
    password_hash VARCHAR(255)   NOT NULL,
    role          ENUM('admin','staff','vendor','customer') NOT NULL DEFAULT 'customer',
    first_name    VARCHAR(50),
    last_name     VARCHAR(50),
    phone         VARCHAR(20),
    address       TEXT,
    profile_image VARCHAR(255)   DEFAULT NULL,
    is_active     TINYINT(1)     NOT NULL DEFAULT 1,
    created_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME       DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. SUBSCRIPTION
--    Vendor subscription tier definitions (lookup table).
--    Inserted before VENDOR so FK can reference it.
-- ------------------------------------------------------------
CREATE TABLE SUBSCRIPTION (
    subscription_id INT            AUTO_INCREMENT PRIMARY KEY,
    tier            ENUM('basic','standard','premium') NOT NULL UNIQUE,
    price_monthly   DECIMAL(10,2)  NOT NULL,
    max_products    INT            NOT NULL,
    commission_rate DECIMAL(5,2)   NOT NULL COMMENT 'Platform commission % per sale',
    features        TEXT           DEFAULT NULL COMMENT 'JSON or comma-separated feature list',
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. VENDOR
--    Extended profile for users with role = 'vendor'.
--    is_approved = 0 → pending admin approval.
-- ------------------------------------------------------------
CREATE TABLE VENDOR (
    vendor_id         INT            AUTO_INCREMENT PRIMARY KEY,
    user_id           INT            NOT NULL UNIQUE,
    business_name     VARCHAR(100)   NOT NULL,
    business_desc     TEXT           DEFAULT NULL,
    business_logo     VARCHAR(255)   DEFAULT NULL,
    subscription_tier ENUM('basic','standard','premium') NOT NULL DEFAULT 'basic',
    subscription_end  DATE           DEFAULT NULL,
    bank_account      VARCHAR(100)   DEFAULT NULL,
    rating_avg        DECIMAL(3,2)   NOT NULL DEFAULT 0.00,
    is_approved       TINYINT(1)     NOT NULL DEFAULT 0,
    created_at        DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vendor_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. CATEGORY
--    Self-referencing for subcategories.
--    Root categories: Livestock, Crops, Edible Forestry,
--                     Dairy, Fish Farming, Miscellaneous
-- ------------------------------------------------------------
CREATE TABLE CATEGORY (
    category_id  INT            AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100)   NOT NULL,
    slug         VARCHAR(100)   NOT NULL UNIQUE,
    description  TEXT           DEFAULT NULL,
    parent_id    INT            DEFAULT NULL,
    CONSTRAINT fk_category_parent
        FOREIGN KEY (parent_id) REFERENCES CATEGORY(category_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. PRODUCT
--    Agricultural product listings.
--    specifications and packaging fields per coursework spec.
-- ------------------------------------------------------------
CREATE TABLE PRODUCT (
    product_id          INT            AUTO_INCREMENT PRIMARY KEY,
    vendor_id           INT            NOT NULL,
    category_id         INT            NOT NULL,
    name                VARCHAR(200)   NOT NULL,
    slug                VARCHAR(200)   NOT NULL UNIQUE,
    description         TEXT           DEFAULT NULL,
    specifications      TEXT           DEFAULT NULL COMMENT 'e.g. breed, age, weight, origin',
    packaging           VARCHAR(100)   DEFAULT NULL COMMENT 'e.g. 50kg bag, per head, per litre',
    price               DECIMAL(10,2)  NOT NULL,
    stock_qty           INT            NOT NULL DEFAULT 0,
    low_stock_threshold INT            NOT NULL DEFAULT 10,
    image               VARCHAR(255)   DEFAULT NULL,
    unit                VARCHAR(50)    NOT NULL DEFAULT 'kg',
    is_active           TINYINT(1)     NOT NULL DEFAULT 1,
    created_at          DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME       DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_vendor
        FOREIGN KEY (vendor_id)   REFERENCES VENDOR(vendor_id)   ON DELETE CASCADE,
    CONSTRAINT fk_product_category
        FOREIGN KEY (category_id) REFERENCES CATEGORY(category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. ORDER
--    Customer purchase orders.
--    status follows: pending → processing → shipped →
--                    out_for_delivery → delivered
--    or: cancelled / refunded
-- ------------------------------------------------------------
CREATE TABLE `ORDER` (
    order_id      INT            AUTO_INCREMENT PRIMARY KEY,
    customer_id   INT            NOT NULL,
    total_amount  DECIMAL(10,2)  NOT NULL,
    status        ENUM('pending','processing','shipped','out_for_delivery',
                       'delivered','cancelled','refunded')
                  NOT NULL DEFAULT 'pending',
    shipping_addr TEXT           NOT NULL,
    notes         TEXT           DEFAULT NULL,
    created_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME       DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_customer
        FOREIGN KEY (customer_id) REFERENCES USER(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. ORDER_ITEM
--    Individual line items within an order.
--    vendor_id stored for vendor-level order views.
-- ------------------------------------------------------------
CREATE TABLE ORDER_ITEM (
    item_id     INT            AUTO_INCREMENT PRIMARY KEY,
    order_id    INT            NOT NULL,
    product_id  INT            NOT NULL,
    vendor_id   INT            NOT NULL,
    quantity    INT            NOT NULL,
    unit_price  DECIMAL(10,2)  NOT NULL COMMENT 'Price at time of purchase',
    subtotal    DECIMAL(10,2)  NOT NULL,
    CONSTRAINT fk_item_order
        FOREIGN KEY (order_id)   REFERENCES `ORDER`(order_id)  ON DELETE CASCADE,
    CONSTRAINT fk_item_product
        FOREIGN KEY (product_id) REFERENCES PRODUCT(product_id),
    CONSTRAINT fk_item_vendor
        FOREIGN KEY (vendor_id)  REFERENCES VENDOR(vendor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. ORDER_TRACKING
--    Audit log of every status change for real-time tracking.
-- ------------------------------------------------------------
CREATE TABLE ORDER_TRACKING (
    tracking_id INT            AUTO_INCREMENT PRIMARY KEY,
    order_id    INT            NOT NULL,
    status      ENUM('pending','processing','shipped','out_for_delivery',
                     'delivered','cancelled','refunded') NOT NULL,
    note        VARCHAR(255)   DEFAULT NULL,
    updated_by  INT            NOT NULL COMMENT 'User who made the status change',
    created_at  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tracking_order
        FOREIGN KEY (order_id)   REFERENCES `ORDER`(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_tracking_user
        FOREIGN KEY (updated_by) REFERENCES USER(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. CART
--    Per-user shopping cart.
--    UNIQUE constraint prevents duplicate product rows.
-- ------------------------------------------------------------
CREATE TABLE CART (
    cart_id    INT      AUTO_INCREMENT PRIMARY KEY,
    user_id    INT      NOT NULL,
    product_id INT      NOT NULL,
    quantity   INT      NOT NULL DEFAULT 1,
    added_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_cart_item (user_id, product_id),
    CONSTRAINT fk_cart_user
        FOREIGN KEY (user_id)    REFERENCES USER(user_id)       ON DELETE CASCADE,
    CONSTRAINT fk_cart_product
        FOREIGN KEY (product_id) REFERENCES PRODUCT(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. PAYMENT
--     One payment record per order (1:1).
--     All methods are mock-simulated.
-- ------------------------------------------------------------
CREATE TABLE PAYMENT (
    payment_id      INT            AUTO_INCREMENT PRIMARY KEY,
    order_id        INT            NOT NULL UNIQUE,
    method          ENUM('credit_card','debit_card','mobile_payment',
                         'bank_transfer','cash_on_delivery') NOT NULL,
    amount          DECIMAL(10,2)  NOT NULL,
    status          ENUM('pending','completed','failed','refunded')
                    NOT NULL DEFAULT 'pending',
    transaction_ref VARCHAR(100)   DEFAULT NULL COMMENT 'Mock reference number',
    paid_at         DATETIME       DEFAULT NULL,
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payment_order
        FOREIGN KEY (order_id) REFERENCES `ORDER`(order_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11. REVIEW
--     Covers both product reviews (review_type='product')
--     and vendor reviews (review_type='vendor').
--     Customers can only review after purchasing.
-- ------------------------------------------------------------
CREATE TABLE REVIEW (
    review_id   INT      AUTO_INCREMENT PRIMARY KEY,
    review_type ENUM('product','vendor') NOT NULL DEFAULT 'product',
    product_id  INT      DEFAULT NULL,
    vendor_id   INT      DEFAULT NULL,
    customer_id INT      NOT NULL,
    order_id    INT      NOT NULL COMMENT 'Must have purchased to review',
    rating      TINYINT  NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment     TEXT     DEFAULT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_review_product
        FOREIGN KEY (product_id)  REFERENCES PRODUCT(product_id) ON DELETE CASCADE,
    CONSTRAINT fk_review_vendor
        FOREIGN KEY (vendor_id)   REFERENCES VENDOR(vendor_id)   ON DELETE CASCADE,
    CONSTRAINT fk_review_customer
        FOREIGN KEY (customer_id) REFERENCES USER(user_id),
    CONSTRAINT fk_review_order
        FOREIGN KEY (order_id)    REFERENCES `ORDER`(order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 12. NOTIFICATION
--     In-app notifications for all roles.
--     type covers: order updates, low stock, reviews,
--                  system alerts, task assignments, promotions.
-- ------------------------------------------------------------
CREATE TABLE NOTIFICATION (
    notification_id INT          AUTO_INCREMENT PRIMARY KEY,
    user_id         INT          NOT NULL,
    type            ENUM('order_update','low_stock','review',
                         'system','task','promotional') NOT NULL,
    title           VARCHAR(200) NOT NULL,
    message         TEXT         NOT NULL,
    is_read         TINYINT(1)   NOT NULL DEFAULT 0,
    link            VARCHAR(255) DEFAULT NULL COMMENT 'Optional deep link URL',
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 13. STAFF_TASK
--     Tasks assigned by admin to staff members.
-- ------------------------------------------------------------
CREATE TABLE STAFF_TASK (
    task_id      INT          AUTO_INCREMENT PRIMARY KEY,
    assigned_to  INT          NOT NULL,
    assigned_by  INT          NOT NULL,
    title        VARCHAR(200) NOT NULL,
    description  TEXT         DEFAULT NULL,
    priority     ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
    status       ENUM('pending','in_progress','completed','cancelled')
                 NOT NULL DEFAULT 'pending',
    due_date     DATE         DEFAULT NULL,
    completed_at DATETIME     DEFAULT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_task_assignee
        FOREIGN KEY (assigned_to) REFERENCES USER(user_id),
    CONSTRAINT fk_task_assigner
        FOREIGN KEY (assigned_by) REFERENCES USER(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 14. ARTICLE
--     Agricultural knowledge hub content.
--     Authors are admin or staff users.
-- ------------------------------------------------------------
CREATE TABLE ARTICLE (
    article_id  INT          AUTO_INCREMENT PRIMARY KEY,
    author_id   INT          NOT NULL,
    title       VARCHAR(255) NOT NULL,
    slug        VARCHAR(255) NOT NULL UNIQUE,
    content     LONGTEXT     NOT NULL,
    category    ENUM('farming_technique','market_pricing',
                     'livestock','crops','general') NOT NULL DEFAULT 'general',
    image       VARCHAR(255) DEFAULT NULL,
    status      ENUM('draft','published') NOT NULL DEFAULT 'draft',
    views       INT          NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_article_author
        FOREIGN KEY (author_id) REFERENCES USER(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Indexes for common query patterns
-- ------------------------------------------------------------
CREATE INDEX idx_product_vendor   ON PRODUCT(vendor_id);
CREATE INDEX idx_product_category ON PRODUCT(category_id);
CREATE INDEX idx_product_active   ON PRODUCT(is_active);
CREATE INDEX idx_order_customer   ON `ORDER`(customer_id);
CREATE INDEX idx_order_status     ON `ORDER`(status);
CREATE INDEX idx_orderitem_order  ON ORDER_ITEM(order_id);
CREATE INDEX idx_orderitem_vendor ON ORDER_ITEM(vendor_id);
CREATE INDEX idx_cart_user        ON CART(user_id);
CREATE INDEX idx_review_product   ON REVIEW(product_id);
CREATE INDEX idx_review_vendor    ON REVIEW(vendor_id);
CREATE INDEX idx_review_status    ON REVIEW(status);
CREATE INDEX idx_notif_user_read  ON NOTIFICATION(user_id, is_read);
CREATE INDEX idx_task_assignee    ON STAFF_TASK(assigned_to);
CREATE INDEX idx_article_status   ON ARTICLE(status);
CREATE INDEX idx_article_category ON ARTICLE(category);
CREATE INDEX idx_vendor_approved  ON VENDOR(is_approved);

-- ------------------------------------------------------------
-- 15. USER_PREFERENCES
--     Per-user settings stored as key-value pairs.
--     Keys: notify_email, notify_sms, notify_push, theme
-- ------------------------------------------------------------
CREATE TABLE USER_PREFERENCES (
    pref_id    INT          AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    pref_key   VARCHAR(50)  NOT NULL,
    pref_value VARCHAR(255) NOT NULL DEFAULT '',
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_pref (user_id, pref_key),
    CONSTRAINT fk_pref_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 16. SEARCH_LOG
--     Logs every search query for analytics reporting.
-- ------------------------------------------------------------
CREATE TABLE SEARCH_LOG (
    search_id    INT          AUTO_INCREMENT PRIMARY KEY,
    query_term   VARCHAR(200) NOT NULL,
    user_id      INT          DEFAULT NULL,
    result_count INT          NOT NULL DEFAULT 0,
    source       ENUM('shop','api') NOT NULL DEFAULT 'shop',
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_search_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 17. PAGE_VIEW
--     Logs product page views for "most visited" reports.
-- ------------------------------------------------------------
CREATE TABLE PAGE_VIEW (
    view_id    INT      AUTO_INCREMENT PRIMARY KEY,
    product_id INT      NOT NULL,
    user_id    INT      DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_view_product
        FOREIGN KEY (product_id) REFERENCES PRODUCT(product_id) ON DELETE CASCADE,
    CONSTRAINT fk_view_user
        FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_search_term     ON SEARCH_LOG(query_term);
CREATE INDEX idx_search_created  ON SEARCH_LOG(created_at);
CREATE INDEX idx_pageview_product ON PAGE_VIEW(product_id);
CREATE INDEX idx_pageview_created ON PAGE_VIEW(created_at);

SET FOREIGN_KEY_CHECKS = 1;
