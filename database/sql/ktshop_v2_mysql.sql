-- ============================================================================
-- FILE: database/sql/ktshop_v2_mysql.sql
-- HỆ THỐNG CƠ SỞ DỮ LIỆU KTSHOP — BẢN MYSQL 8.0+ (TiDB Cloud / Aiven / Railway / Wamp64)
-- Chuyển đổi chuẩn 1:1 từ ktshop_v2_sqlserver.sql + bo_sung_csdl.sql + migrations
-- Gồm: 37 bảng (33 gốc + 4 phụ trợ) + 5 Views + 2 Triggers (INSERT & UPDATE)
-- Thiết kế idempotent: chạy lại nhiều lần không làm mất dữ liệu hiện có.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- PHẦN 1: TÀI KHOẢN, GOOGLE OAUTH, OTP GMAIL & SỔ ĐỊA CHỈ
-- ============================================================================

CREATE TABLE IF NOT EXISTS `users` (
    `id`                BIGINT NOT NULL AUTO_INCREMENT,
    `role`              VARCHAR(20) NOT NULL DEFAULT 'customer',
    `full_name`         VARCHAR(150) NOT NULL,
    `email`             VARCHAR(150) NOT NULL,
    `phone`             VARCHAR(20) NULL,
    `password_hash`     VARCHAR(255) NOT NULL,
    `google_id`         VARCHAR(100) NULL,
    `avatar_url`        VARCHAR(255) NULL,
    `date_of_birth`     DATE NULL,
    `gender`            VARCHAR(10) NULL,
    `status`            VARCHAR(20) NOT NULL DEFAULT 'active',
    `email_verified_at` DATETIME NULL,
    `otp_login_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `last_login_at`     DATETIME NULL,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_phone` (`phone`),
    UNIQUE KEY `uq_users_google_id` (`google_id`),
    KEY `idx_users_role_status` (`role`, `status`),
    CONSTRAINT `chk_users_role` CHECK (`role` IN ('customer', 'admin')),
    CONSTRAINT `chk_users_gender` CHECK (`gender` IS NULL OR `gender` IN ('male', 'female', 'other')),
    CONSTRAINT `chk_users_status` CHECK (`status` IN ('active', 'inactive', 'locked'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_otp_verifications` (
    `id`            BIGINT NOT NULL AUTO_INCREMENT,
    `user_id`       BIGINT NULL,
    `email`         VARCHAR(150) NOT NULL,
    `purpose`       VARCHAR(20) NOT NULL,
    `otp_code`      VARCHAR(255) NOT NULL,
    `attempt_count` INT NOT NULL DEFAULT 0,
    `max_attempts`  INT NOT NULL DEFAULT 5,
    `expires_at`    DATETIME NOT NULL,
    `verified_at`   DATETIME NULL,
    `is_used`       TINYINT(1) NOT NULL DEFAULT 0,
    `ip_address`    VARCHAR(45) NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_otp_email_purpose_exp` (`email`, `purpose`, `is_used`, `expires_at`),
    KEY `idx_otp_user_id` (`user_id`),
    CONSTRAINT `chk_otp_purpose` CHECK (`purpose` IN ('register', 'login', 'reset_password', 'checkout', 'change_email')),
    CONSTRAINT `chk_otp_attempts` CHECK (`attempt_count` >= 0 AND `max_attempts` > 0),
    CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_addresses` (
    `id`              BIGINT NOT NULL AUTO_INCREMENT,
    `user_id`         BIGINT NOT NULL,
    `recipient_name`  VARCHAR(150) NOT NULL,
    `recipient_phone` VARCHAR(20) NOT NULL,
    `province`        VARCHAR(100) NOT NULL,
    `district`        VARCHAR(100) NOT NULL,
    `ward`            VARCHAR(100) NOT NULL,
    `street_address`  VARCHAR(255) NOT NULL,
    `is_default`      TINYINT(1) NOT NULL DEFAULT 0,
    `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_addresses_user` (`user_id`, `is_default`),
    CONSTRAINT `fk_user_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `id`         BIGINT NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT NOT NULL,
    `token`      VARCHAR(255) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at`    DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_password_reset_token` (`token`),
    KEY `idx_password_reset_user` (`user_id`),
    CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- PHẦN 2: DANH MỤC, THƯƠNG HIỆU, SẢN PHẨM, BIẾN THỂ, THÔNG SỐ, HÌNH ẢNH & SO SÁNH
-- ============================================================================

CREATE TABLE IF NOT EXISTS `categories` (
    `id`          INT NOT NULL AUTO_INCREMENT,
    `parent_id`   INT NULL,
    `name`        VARCHAR(120) NOT NULL,
    `slug`        VARCHAR(150) NOT NULL,
    `description` LONGTEXT NULL,
    `image_url`   VARCHAR(255) NULL,
    `sort_order`  INT NOT NULL DEFAULT 0,
    `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    KEY `idx_categories_parent` (`parent_id`),
    KEY `idx_categories_active_sort` (`is_active`, `sort_order`),
    CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brands` (
    `id`          INT NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(120) NOT NULL,
    `slug`        VARCHAR(150) NOT NULL,
    `logo_url`    VARCHAR(255) NULL,
    `country`     VARCHAR(100) NULL,
    `description` LONGTEXT NULL,
    `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_brands_name` (`name`),
    UNIQUE KEY `uq_brands_slug` (`slug`),
    KEY `idx_brands_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
    `id`                BIGINT NOT NULL AUTO_INCREMENT,
    `category_id`       INT NOT NULL,
    `brand_id`          INT NOT NULL,
    `name`              VARCHAR(200) NOT NULL,
    `slug`              VARCHAR(220) NOT NULL,
    `short_description` VARCHAR(500) NULL,
    `description`       LONGTEXT NULL,
    `warranty_months`   SMALLINT NOT NULL DEFAULT 12,
    `is_featured`       TINYINT(1) NOT NULL DEFAULT 0,
    `status`            VARCHAR(20) NOT NULL DEFAULT 'active',
    `avg_rating`        DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    `review_count`      INT NOT NULL DEFAULT 0,
    `sold_count`        INT NOT NULL DEFAULT 0,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_slug` (`slug`),
    KEY `idx_products_cat_brand_status` (`category_id`, `brand_id`, `status`),
    KEY `idx_products_featured` (`is_featured`, `status`),
    KEY `idx_products_name` (`name`),
    KEY `idx_products_sort_metrics` (`status`, `sold_count`, `avg_rating`, `created_at`),
    CONSTRAINT `chk_products_status` CHECK (`status` IN ('draft', 'active', 'discontinued')),
    CONSTRAINT `chk_products_counts` CHECK (`warranty_months` >= 0 AND `review_count` >= 0 AND `sold_count` >= 0 AND `avg_rating` BETWEEN 0.00 AND 5.00),
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_products_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_variants` (
    `id`             BIGINT NOT NULL AUTO_INCREMENT,
    `product_id`     BIGINT NOT NULL,
    `sku`            VARCHAR(64) NOT NULL,
    `variant_name`   VARCHAR(200) NOT NULL,
    `color`          VARCHAR(60) NULL,
    `color_group`    VARCHAR(30) NULL,
    `storage`        VARCHAR(60) NULL,
    `storage_gb`     SMALLINT NULL,
    `ram`            VARCHAR(60) NULL,
    `ram_gb`         SMALLINT NULL,
    `original_price` DECIMAL(15,2) NOT NULL,
    `sale_price`     DECIMAL(15,2) NOT NULL,
    `cost_price`     DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `stock_quantity` INT NOT NULL DEFAULT 0,
    `is_default`     TINYINT(1) NOT NULL DEFAULT 0,
    `status`         VARCHAR(20) NOT NULL DEFAULT 'active',
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_variants_sku` (`sku`),
    KEY `idx_variants_product_status` (`product_id`, `status`),
    KEY `idx_variants_price` (`sale_price`),
    KEY `idx_variants_filter_specs` (`status`, `ram_gb`, `storage_gb`, `color_group`),
    KEY `idx_variants_filter_price_stock` (`status`, `stock_quantity`, `sale_price`, `original_price`),
    CONSTRAINT `chk_variants_status` CHECK (`status` IN ('active', 'inactive', 'out_of_stock')),
    CONSTRAINT `chk_variants_values` CHECK (
        `original_price` >= 0
        AND `sale_price` >= 0
        AND `cost_price` >= 0
        AND `stock_quantity` >= 0
        AND (`ram_gb` IS NULL OR `ram_gb` > 0)
        AND (`storage_gb` IS NULL OR `storage_gb` > 0)
    ),
    CONSTRAINT `fk_variants_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spec_attributes` (
    `id`            INT NOT NULL AUTO_INCREMENT,
    `group_name`    VARCHAR(100) NOT NULL,
    `name`          VARCHAR(120) NOT NULL,
    `unit`          VARCHAR(30) NULL,
    `data_type`     VARCHAR(20) NOT NULL DEFAULT 'text',
    `is_filterable` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order`    INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_spec_attr_group_name` (`group_name`, `name`),
    KEY `idx_spec_attr_filterable` (`is_filterable`, `sort_order`),
    CONSTRAINT `chk_spec_attr_data_type` CHECK (`data_type` IN ('text', 'number', 'select'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_specifications` (
    `id`            BIGINT NOT NULL AUTO_INCREMENT,
    `product_id`    BIGINT NOT NULL,
    `attribute_id`  INT NOT NULL,
    `spec_value`    VARCHAR(255) NOT NULL,
    `numeric_value` DECIMAL(12,2) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_product_spec` (`product_id`, `attribute_id`),
    KEY `idx_product_spec_filter` (`attribute_id`, `spec_value`(100)),
    KEY `idx_product_spec_numeric` (`attribute_id`, `numeric_value`),
    CONSTRAINT `fk_product_specs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_product_specs_attribute` FOREIGN KEY (`attribute_id`) REFERENCES `spec_attributes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_features` (
    `id`            INT NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(100) NOT NULL,
    `slug`          VARCHAR(120) NOT NULL,
    `feature_group` VARCHAR(20) NOT NULL DEFAULT 'special',
    `sort_order`    INT NOT NULL DEFAULT 0,
    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_product_features_slug` (`slug`),
    KEY `idx_product_features_group_active` (`feature_group`, `is_active`, `sort_order`),
    CONSTRAINT `chk_product_features_group` CHECK (`feature_group` IN ('usage', 'special'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_feature_map` (
    `product_id` BIGINT NOT NULL,
    `feature_id` INT NOT NULL,
    PRIMARY KEY (`product_id`, `feature_id`),
    KEY `idx_pfm_feature_product` (`feature_id`, `product_id`),
    CONSTRAINT `fk_pfm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pfm_feature` FOREIGN KEY (`feature_id`) REFERENCES `product_features` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_images` (
    `id`         BIGINT NOT NULL AUTO_INCREMENT,
    `product_id` BIGINT NOT NULL,
    `variant_id` BIGINT NULL,
    `image_url`  VARCHAR(255) NOT NULL,
    `alt_text`   VARCHAR(200) NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_product_images_product` (`product_id`, `is_primary`, `sort_order`),
    KEY `idx_product_images_variant` (`variant_id`),
    CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_product_images_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_comparisons` (
    `id`          BIGINT NOT NULL AUTO_INCREMENT,
    `user_id`     BIGINT NULL,
    `session_key` VARCHAR(128) NULL,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_comparisons_user` (`user_id`),
    UNIQUE KEY `uq_comparisons_session` (`session_key`),
    CONSTRAINT `chk_comparisons_owner` CHECK (`user_id` IS NOT NULL OR `session_key` IS NOT NULL),
    CONSTRAINT `fk_comparisons_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_comparison_items` (
    `id`            BIGINT NOT NULL AUTO_INCREMENT,
    `comparison_id` BIGINT NOT NULL,
    `product_id`    BIGINT NOT NULL,
    `variant_id`    BIGINT NULL,
    `sort_order`    TINYINT NOT NULL DEFAULT 1,
    `added_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_comp_item_product` (`comparison_id`, `product_id`),
    KEY `idx_comp_items_comparison` (`comparison_id`, `sort_order`),
    CONSTRAINT `chk_comp_items_sort` CHECK (`sort_order` BETWEEN 1 AND 3),
    CONSTRAINT `fk_comp_items_comparison` FOREIGN KEY (`comparison_id`) REFERENCES `product_comparisons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comp_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comp_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- PHẦN 3: GIỎ HÀNG (CART)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `carts` (
    `id`         BIGINT NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_carts_user` (`user_id`),
    CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cart_items` (
    `id`         BIGINT NOT NULL AUTO_INCREMENT,
    `cart_id`    BIGINT NOT NULL,
    `variant_id` BIGINT NOT NULL,
    `quantity`   INT NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cart_items_cart_variant` (`cart_id`, `variant_id`),
    CONSTRAINT `chk_cart_items_qty` CHECK (`quantity` > 0),
    CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cart_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- PHẦN 4: MÃ KHUYẾN MÃI (COUPONS)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `coupons` (
    `id`                   INT NOT NULL AUTO_INCREMENT,
    `code`                 VARCHAR(50) NOT NULL,
    `name`                 VARCHAR(150) NOT NULL,
    `description`          LONGTEXT NULL,
    `discount_type`        VARCHAR(20) NOT NULL,
    `discount_value`       DECIMAL(15,2) NOT NULL,
    `min_order_amount`     DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `max_discount_amount`  DECIMAL(15,2) NULL,
    `usage_limit`          INT NULL,
    `used_count`           INT NOT NULL DEFAULT 0,
    `usage_limit_per_user` INT NOT NULL DEFAULT 1,
    `start_at`             DATETIME NOT NULL,
    `end_at`               DATETIME NOT NULL,
    `is_active`            TINYINT(1) NOT NULL DEFAULT 1,
    `created_by`           BIGINT NULL,
    `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_coupons_code` (`code`),
    KEY `idx_coupons_active_time` (`is_active`, `start_at`, `end_at`),
    CONSTRAINT `chk_coupons_type` CHECK (`discount_type` IN ('percentage', 'fixed_amount')),
    CONSTRAINT `chk_coupons_values` CHECK (
        `discount_value` > 0
        AND `min_order_amount` >= 0
        AND `used_count` >= 0
        AND `end_at` >= `start_at`
    ),
    CONSTRAINT `fk_coupons_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- PHẦN 5: ĐƠN HÀNG, THANH TOÁN PAYOS, LỊCH SỬ TRẠNG THÁI, EMAIL & ĐÁNH GIÁ
-- ============================================================================

CREATE TABLE IF NOT EXISTS `orders` (
    `id`               BIGINT NOT NULL AUTO_INCREMENT,
    `order_code`       VARCHAR(30) NOT NULL,
    `user_id`          BIGINT NOT NULL,
    `coupon_id`        INT NULL,
    `recipient_name`   VARCHAR(150) NOT NULL,
    `recipient_phone`  VARCHAR(20) NOT NULL,
    `shipping_address` VARCHAR(500) NOT NULL,
    `note`             LONGTEXT NULL,
    `subtotal`         DECIMAL(15,2) NOT NULL,
    `discount_amount`  DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `shipping_fee`     DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `total_amount`     DECIMAL(15,2) NOT NULL,
    `order_status`     VARCHAR(20) NOT NULL DEFAULT 'pending',
    `payment_method`   VARCHAR(20) NOT NULL,
    `payment_status`   VARCHAR(20) NOT NULL DEFAULT 'unpaid',
    `ordered_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `confirmed_at`     DATETIME NULL,
    `shipped_at`       DATETIME NULL,
    `delivered_at`     DATETIME NULL,
    `cancelled_at`     DATETIME NULL,
    `cancel_reason`    VARCHAR(255) NULL,
    `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_code` (`order_code`),
    KEY `idx_orders_user_time` (`user_id`, `ordered_at`),
    KEY `idx_orders_status_time` (`order_status`, `ordered_at`),
    KEY `idx_orders_payment_status` (`payment_status`),
    CONSTRAINT `chk_orders_status` CHECK (`order_status` IN ('pending', 'confirmed', 'packing', 'shipping', 'delivered', 'cancelled', 'returned')),
    CONSTRAINT `chk_orders_pay_method` CHECK (`payment_method` IN ('cod', 'payos', 'bank_transfer', 'vnpay', 'momo', 'zalopay', 'credit_card')),
    CONSTRAINT `chk_orders_pay_status` CHECK (`payment_status` IN ('unpaid', 'pending', 'paid', 'failed', 'cancelled', 'refunded')),
    CONSTRAINT `chk_orders_amounts` CHECK (`subtotal` >= 0 AND `discount_amount` >= 0 AND `shipping_fee` >= 0 AND `total_amount` >= 0),
    CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_orders_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
    `id`           BIGINT NOT NULL AUTO_INCREMENT,
    `order_id`     BIGINT NOT NULL,
    `variant_id`   BIGINT NOT NULL,
    `product_name` VARCHAR(200) NOT NULL,
    `variant_name` VARCHAR(200) NOT NULL,
    `sku`          VARCHAR(64) NOT NULL,
    `quantity`     INT NOT NULL,
    `unit_price`   DECIMAL(15,2) NOT NULL,
    `unit_cost`    DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `line_total`   DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order` (`order_id`),
    KEY `idx_order_items_variant` (`variant_id`),
    CONSTRAINT `chk_order_items_qty` CHECK (`quantity` > 0),
    CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coupon_usages` (
    `id`              BIGINT NOT NULL AUTO_INCREMENT,
    `coupon_id`       INT NOT NULL,
    `user_id`         BIGINT NOT NULL,
    `order_id`        BIGINT NOT NULL,
    `discount_amount` DECIMAL(15,2) NOT NULL,
    `used_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_coupon_usages_order` (`order_id`, `coupon_id`),
    KEY `idx_coupon_usages_coupon_user` (`coupon_id`, `user_id`),
    CONSTRAINT `fk_coupon_usages_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_coupon_usages_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_coupon_usages_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
    `id`                    BIGINT NOT NULL AUTO_INCREMENT,
    `order_id`              BIGINT NOT NULL,
    `transaction_code`      VARCHAR(100) NULL,
    `payos_order_code`      BIGINT NULL,
    `payos_payment_link_id` VARCHAR(100) NULL,
    `checkout_url`          VARCHAR(500) NULL,
    `qr_code`               LONGTEXT NULL,
    `payment_method`        VARCHAR(20) NOT NULL,
    `amount`                DECIMAL(15,2) NOT NULL,
    `status`                VARCHAR(20) NOT NULL DEFAULT 'pending',
    `webhook_verified`      TINYINT(1) NOT NULL DEFAULT 0,
    `expires_at`            DATETIME NULL,
    `paid_at`               DATETIME NULL,
    `gateway_response`      LONGTEXT NULL,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_transaction_code` (`transaction_code`),
    UNIQUE KEY `uq_payments_payos_order_code` (`payos_order_code`),
    KEY `idx_payments_payos_link_id` (`payos_payment_link_id`),
    KEY `idx_payments_order_status` (`order_id`, `status`),
    CONSTRAINT `chk_payments_method` CHECK (`payment_method` IN ('cod', 'payos', 'bank_transfer', 'vnpay', 'momo', 'zalopay', 'credit_card')),
    CONSTRAINT `chk_payments_status` CHECK (`status` IN ('pending', 'success', 'failed', 'cancelled', 'refunded')),
    CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_notifications` (
    `id`              BIGINT NOT NULL AUTO_INCREMENT,
    `user_id`         BIGINT NULL,
    `order_id`        BIGINT NULL,
    `otp_id`          BIGINT NULL,
    `recipient_email` VARCHAR(150) NOT NULL,
    `template_type`   VARCHAR(30) NOT NULL,
    `subject`         VARCHAR(255) NOT NULL,
    `body_preview`    VARCHAR(500) NULL,
    `status`          VARCHAR(20) NOT NULL DEFAULT 'pending',
    `error_message`   LONGTEXT NULL,
    `sent_at`         DATETIME NULL,
    `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_email_notif_order` (`order_id`, `template_type`),
    KEY `idx_email_notif_status` (`status`, `created_at`),
    CONSTRAINT `chk_email_notif_type` CHECK (`template_type` IN (
        'otp_register', 'otp_login', 'otp_reset_password', 'otp_checkout', 'otp_change_email',
        'order_confirmed', 'order_paid', 'order_status', 'order_warranty'
    )),
    CONSTRAINT `chk_email_notif_status` CHECK (`status` IN ('pending', 'sent', 'failed')),
    CONSTRAINT `fk_email_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_email_notif_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_email_notif_otp` FOREIGN KEY (`otp_id`) REFERENCES `email_otp_verifications` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_status_history` (
    `id`         BIGINT NOT NULL AUTO_INCREMENT,
    `order_id`   BIGINT NOT NULL,
    `old_status` VARCHAR(30) NULL,
    `new_status` VARCHAR(30) NOT NULL,
    `note`       VARCHAR(255) NULL,
    `changed_by` BIGINT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_history_order_time` (`order_id`, `created_at`),
    CONSTRAINT `fk_order_history_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_reviews` (
    `id`                   BIGINT NOT NULL AUTO_INCREMENT,
    `product_id`           BIGINT NOT NULL,
    `variant_id`           BIGINT NULL,
    `user_id`              BIGINT NOT NULL,
    `order_item_id`        BIGINT NULL,
    `rating`               TINYINT NOT NULL,
    `title`                VARCHAR(150) NULL,
    `comment`              LONGTEXT NULL,
    `images_json`          LONGTEXT NULL,
    `is_verified_purchase` TINYINT(1) NOT NULL DEFAULT 1,
    `status`               VARCHAR(20) NOT NULL DEFAULT 'approved',
    `admin_reply`          LONGTEXT NULL,
    `replied_at`           DATETIME NULL,
    `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_reviews_order_item` (`order_item_id`),
    KEY `idx_reviews_product_status` (`product_id`, `status`, `rating`),
    KEY `idx_reviews_user` (`user_id`),
    CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5),
    CONSTRAINT `chk_reviews_status` CHECK (`status` IN ('pending', 'approved', 'hidden')),
    CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_reviews_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_reviews_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- PHẦN 6: NHÀ CUNG CẤP, KHO HÀNG, PHIẾU NHẬP, PHIẾU XUẤT & QUẢN LÝ IMEI
-- ============================================================================

CREATE TABLE IF NOT EXISTS `suppliers` (
    `id`             INT NOT NULL AUTO_INCREMENT,
    `code`           VARCHAR(30) NOT NULL,
    `name`           VARCHAR(200) NOT NULL,
    `contact_person` VARCHAR(150) NULL,
    `phone`          VARCHAR(20) NULL,
    `email`          VARCHAR(150) NULL,
    `tax_code`       VARCHAR(50) NULL,
    `address`        VARCHAR(255) NULL,
    `status`         VARCHAR(20) NOT NULL DEFAULT 'active',
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_suppliers_code` (`code`),
    KEY `idx_suppliers_status` (`status`),
    CONSTRAINT `chk_suppliers_status` CHECK (`status` IN ('active', 'inactive'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `warehouses` (
    `id`         INT NOT NULL AUTO_INCREMENT,
    `code`       VARCHAR(30) NOT NULL,
    `name`       VARCHAR(150) NOT NULL,
    `address`    VARCHAR(255) NULL,
    `phone`      VARCHAR(20) NULL,
    `manager_id` BIGINT NULL,
    `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_warehouses_code` (`code`),
    CONSTRAINT `fk_warehouses_manager` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `import_receipts` (
    `id`             BIGINT NOT NULL AUTO_INCREMENT,
    `receipt_code`   VARCHAR(30) NOT NULL,
    `supplier_id`    INT NOT NULL,
    `warehouse_id`   INT NOT NULL,
    `created_by`     BIGINT NOT NULL,
    `import_date`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `total_quantity` INT NOT NULL DEFAULT 0,
    `total_amount`   DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status`         VARCHAR(20) NOT NULL DEFAULT 'draft',
    `note`           LONGTEXT NULL,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_import_receipts_code` (`receipt_code`),
    KEY `idx_import_receipts_date_status` (`import_date`, `status`),
    KEY `idx_import_receipts_supplier` (`supplier_id`),
    CONSTRAINT `chk_import_status` CHECK (`status` IN ('draft', 'completed', 'cancelled')),
    CONSTRAINT `fk_import_receipts_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_import_receipts_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_import_receipts_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `import_receipt_items` (
    `id`                BIGINT NOT NULL AUTO_INCREMENT,
    `import_receipt_id` BIGINT NOT NULL,
    `variant_id`        BIGINT NOT NULL,
    `quantity`          INT NOT NULL,
    `unit_cost`         DECIMAL(15,2) NOT NULL,
    `line_total`        DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_import_items_receipt` (`import_receipt_id`),
    KEY `idx_import_items_variant` (`variant_id`),
    CONSTRAINT `chk_import_items_qty` CHECK (`quantity` > 0 AND `unit_cost` >= 0),
    CONSTRAINT `fk_import_items_receipt` FOREIGN KEY (`import_receipt_id`) REFERENCES `import_receipts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_import_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_imeis` (
    `id`                     BIGINT NOT NULL AUTO_INCREMENT,
    `variant_id`             BIGINT NOT NULL,
    `warehouse_id`           INT NOT NULL,
    `imei`                   VARCHAR(50) NOT NULL,
    `serial_number`          VARCHAR(100) NULL,
    `import_receipt_item_id` BIGINT NULL,
    `cost_price`             DECIMAL(15,2) NOT NULL,
    `status`                 VARCHAR(30) NOT NULL DEFAULT 'in_stock',
    `warranty_start_date`    DATE NULL,
    `warranty_end_date`      DATE NULL,
    `note`                   VARCHAR(255) NULL,
    `created_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_product_imeis_imei` (`imei`),
    UNIQUE KEY `uq_product_imeis_serial` (`serial_number`),
    KEY `idx_imeis_variant_wh_status` (`variant_id`, `warehouse_id`, `status`),
    CONSTRAINT `chk_imeis_status` CHECK (`status` IN ('in_stock', 'reserved', 'sold', 'warranty', 'defective', 'returned_to_supplier')),
    CONSTRAINT `chk_imeis_warranty_dates` CHECK (`warranty_end_date` IS NULL OR `warranty_start_date` IS NULL OR `warranty_end_date` >= `warranty_start_date`),
    CONSTRAINT `fk_imeis_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_imeis_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_imeis_import_item` FOREIGN KEY (`import_receipt_item_id`) REFERENCES `import_receipt_items` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `export_receipts` (
    `id`             BIGINT NOT NULL AUTO_INCREMENT,
    `receipt_code`   VARCHAR(30) NOT NULL,
    `warehouse_id`   INT NOT NULL,
    `order_id`       BIGINT NULL,
    `export_type`    VARCHAR(20) NOT NULL DEFAULT 'sale',
    `created_by`     BIGINT NOT NULL,
    `export_date`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `total_quantity` INT NOT NULL DEFAULT 0,
    `total_amount`   DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status`         VARCHAR(20) NOT NULL DEFAULT 'draft',
    `note`           LONGTEXT NULL,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_export_receipts_code` (`receipt_code`),
    KEY `idx_export_receipts_date_status` (`export_date`, `status`),
    KEY `idx_export_receipts_order` (`order_id`),
    CONSTRAINT `chk_export_type` CHECK (`export_type` IN ('sale', 'warranty', 'return_supplier', 'transfer', 'damaged')),
    CONSTRAINT `chk_export_status` CHECK (`status` IN ('draft', 'completed', 'cancelled')),
    CONSTRAINT `fk_export_receipts_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_export_receipts_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_export_receipts_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `export_receipt_items` (
    `id`                BIGINT NOT NULL AUTO_INCREMENT,
    `export_receipt_id` BIGINT NOT NULL,
    `variant_id`        BIGINT NOT NULL,
    `order_item_id`     BIGINT NULL,
    `quantity`          INT NOT NULL,
    `unit_price`        DECIMAL(15,2) NOT NULL,
    `line_total`        DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_export_items_receipt` (`export_receipt_id`),
    KEY `idx_export_items_variant` (`variant_id`),
    CONSTRAINT `chk_export_items_qty` CHECK (`quantity` > 0),
    CONSTRAINT `fk_export_items_receipt` FOREIGN KEY (`export_receipt_id`) REFERENCES `export_receipts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_export_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE NO ACTION,
    CONSTRAINT `fk_export_items_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `export_receipt_imeis` (
    `id`                     BIGINT NOT NULL AUTO_INCREMENT,
    `export_receipt_item_id` BIGINT NOT NULL,
    `imei_id`                BIGINT NOT NULL,
    `created_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_export_item_imei` (`export_receipt_item_id`, `imei_id`),
    KEY `idx_export_imeis_imei` (`imei_id`),
    CONSTRAINT `fk_export_imeis_item` FOREIGN KEY (`export_receipt_item_id`) REFERENCES `export_receipt_items` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_export_imeis_imei` FOREIGN KEY (`imei_id`) REFERENCES `product_imeis` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- PHẦN 7: 4 BẢNG PHỤ TRỢ (BANNERS, YÊU THÍCH, LỊCH SỬ XEM & ĐẾM LƯỢT XEM)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `banners` (
    `id`         BIGINT NOT NULL AUTO_INCREMENT,
    `title`      VARCHAR(200) NOT NULL,
    `subtitle`   VARCHAR(300) NULL,
    `image_url`  VARCHAR(255) NOT NULL,
    `link_url`   VARCHAR(255) NULL,
    `position`   VARCHAR(30) NOT NULL DEFAULT 'hero_slider',
    `badge_text` VARCHAR(60) NULL,
    `bg_color`   VARCHAR(20) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
    `start_at`   DATETIME NULL,
    `end_at`     DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_banners_pos_active_sort` (`position`, `is_active`, `sort_order`),
    CONSTRAINT `chk_banners_position` CHECK (`position` IN ('hero_slider', 'hero_side', 'promo_strip', 'category_banner'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_wishlists` (
    `id`         BIGINT NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT NOT NULL,
    `product_id` BIGINT NOT NULL,
    `variant_id` BIGINT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_wishlists_user_product` (`user_id`, `product_id`),
    KEY `idx_user_wishlists_user_created` (`user_id`, `created_at`),
    CONSTRAINT `fk_user_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_user_wishlists_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_user_wishlists_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_view_logs` (
    `id`          BIGINT NOT NULL AUTO_INCREMENT,
    `product_id`  BIGINT NOT NULL,
    `user_id`     BIGINT NULL,
    `session_key` VARCHAR(128) NULL,
    `viewed_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_product_view_logs_user_time` (`user_id`, `viewed_at`),
    KEY `idx_product_view_logs_session_time` (`session_key`, `viewed_at`),
    KEY `idx_product_view_logs_product_time` (`product_id`, `viewed_at`),
    CONSTRAINT `fk_product_view_logs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_product_view_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_view_counters` (
    `product_id` BIGINT NOT NULL,
    `view_count` BIGINT NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`product_id`),
    KEY `idx_product_view_counters_count` (`view_count`),
    CONSTRAINT `fk_product_view_counters_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- PHẦN 8: 5 VIEWS THỐNG KÊ TỔNG QUAN & SO SÁNH SẢN PHẨM
-- ============================================================================

CREATE OR REPLACE VIEW `v_dashboard_overview` AS
SELECT
    (SELECT COUNT(*) FROM `users` WHERE `role` = 'customer') AS `total_customers`,
    (SELECT COUNT(*) FROM `products` WHERE `status` = 'active') AS `total_active_products`,
    (SELECT COUNT(*) FROM `orders`) AS `total_orders`,
    (SELECT COUNT(*) FROM `orders` WHERE `order_status` = 'pending') AS `pending_orders`,
    (SELECT COALESCE(SUM(`total_amount`), 0) FROM `orders` WHERE `order_status` = 'delivered') AS `total_revenue`,
    (SELECT COALESCE(SUM((`oi`.`unit_price` - `oi`.`unit_cost`) * `oi`.`quantity`), 0)
     FROM `order_items` `oi`
     INNER JOIN `orders` `o` ON `o`.`id` = `oi`.`order_id`
     WHERE `o`.`order_status` = 'delivered') AS `gross_profit`,
    (SELECT COUNT(*) FROM `product_imeis` WHERE `status` = 'in_stock') AS `total_imeis_in_stock`;

CREATE OR REPLACE VIEW `v_revenue_by_day` AS
SELECT
    CAST(`o`.`ordered_at` AS DATE) AS `order_date`,
    COUNT(DISTINCT `o`.`id`) AS `total_orders`,
    COALESCE(SUM(`o`.`total_amount`), 0) AS `revenue`,
    COALESCE(SUM(`o`.`discount_amount`), 0) AS `total_discount`
FROM `orders` `o`
WHERE `o`.`order_status` = 'delivered'
GROUP BY CAST(`o`.`ordered_at` AS DATE);

CREATE OR REPLACE VIEW `v_top_selling_products` AS
SELECT
    `p`.`id` AS `product_id`,
    `p`.`name` AS `product_name`,
    `b`.`name` AS `brand_name`,
    `c`.`name` AS `category_name`,
    SUM(`oi`.`quantity`) AS `total_quantity_sold`,
    SUM(`oi`.`line_total`) AS `total_revenue`
FROM `order_items` `oi`
INNER JOIN `orders` `o` ON `o`.`id` = `oi`.`order_id`
INNER JOIN `product_variants` `pv` ON `pv`.`id` = `oi`.`variant_id`
INNER JOIN `products` `p` ON `p`.`id` = `pv`.`product_id`
INNER JOIN `brands` `b` ON `b`.`id` = `p`.`brand_id`
INNER JOIN `categories` `c` ON `c`.`id` = `p`.`category_id`
WHERE `o`.`order_status` = 'delivered'
GROUP BY `p`.`id`, `p`.`name`, `b`.`name`, `c`.`name`;

CREATE OR REPLACE VIEW `v_low_stock_variants` AS
SELECT
    `pv`.`id` AS `variant_id`,
    `pv`.`sku`,
    `p`.`name` AS `product_name`,
    `pv`.`variant_name`,
    `pv`.`stock_quantity`,
    `pv`.`status`
FROM `product_variants` `pv`
INNER JOIN `products` `p` ON `p`.`id` = `pv`.`product_id`
WHERE `pv`.`stock_quantity` <= 5
  AND `pv`.`status` <> 'inactive';

CREATE OR REPLACE VIEW `v_product_comparison_matrix` AS
SELECT
    `pci`.`comparison_id`,
    `pci`.`sort_order`,
    `p`.`id` AS `product_id`,
    `p`.`name` AS `product_name`,
    `p`.`slug` AS `product_slug`,
    `b`.`name` AS `brand_name`,
    `c`.`name` AS `category_name`,
    `p`.`warranty_months`,
    `p`.`avg_rating`,
    `p`.`review_count`,
    COALESCE(`pv`.`id`, `pv_def`.`id`) AS `selected_variant_id`,
    COALESCE(`pv`.`variant_name`, `pv_def`.`variant_name`) AS `selected_variant_name`,
    COALESCE(`pv`.`color`, `pv_def`.`color`) AS `color`,
    COALESCE(`pv`.`color_group`, `pv_def`.`color_group`) AS `color_group`,
    COALESCE(`pv`.`ram`, `pv_def`.`ram`) AS `ram`,
    COALESCE(`pv`.`ram_gb`, `pv_def`.`ram_gb`) AS `ram_gb`,
    COALESCE(`pv`.`storage`, `pv_def`.`storage`) AS `storage`,
    COALESCE(`pv`.`storage_gb`, `pv_def`.`storage_gb`) AS `storage_gb`,
    COALESCE(`pv`.`original_price`, `pv_def`.`original_price`) AS `original_price`,
    COALESCE(`pv`.`sale_price`, `pv_def`.`sale_price`) AS `sale_price`,
    `sa`.`id` AS `attribute_id`,
    `sa`.`group_name` AS `spec_group`,
    `sa`.`name` AS `spec_name`,
    `sa`.`unit` AS `spec_unit`,
    `sa`.`data_type` AS `spec_data_type`,
    `ps`.`spec_value`,
    `ps`.`numeric_value`
FROM `product_comparison_items` `pci`
INNER JOIN `products` `p` ON `p`.`id` = `pci`.`product_id`
INNER JOIN `brands` `b` ON `b`.`id` = `p`.`brand_id`
INNER JOIN `categories` `c` ON `c`.`id` = `p`.`category_id`
LEFT JOIN `product_variants` `pv` ON `pv`.`id` = `pci`.`variant_id`
LEFT JOIN (
    SELECT
        `v`.*,
        ROW_NUMBER() OVER (
            PARTITION BY `v`.`product_id`
            ORDER BY `v`.`is_default` DESC, `v`.`sale_price` ASC, `v`.`id` ASC
        ) AS `rn`
    FROM `product_variants` `v`
    WHERE `v`.`status` = 'active'
) `pv_def` ON `pv_def`.`product_id` = `p`.`id` AND `pv_def`.`rn` = 1
LEFT JOIN `product_specifications` `ps` ON `ps`.`product_id` = `p`.`id`
LEFT JOIN `spec_attributes` `sa` ON `sa`.`id` = `ps`.`attribute_id`;

-- ============================================================================
-- PHẦN 9: TRIGGER KIỂM TRA SO SÁNH TỐI ĐA 3 MÁY & ĐÚNG BIẾN THỂ (INSERT/UPDATE)
-- (Lưu ý: một số MySQL managed có thể giới hạn quyền CREATE TRIGGER; tầng PHP
--  SoSanhRepository đã có sẵn kiểm tra tương đương nên vẫn an toàn 100%.)
-- ============================================================================

DROP TRIGGER IF EXISTS `trg_product_comparison_items_ins`;
DROP TRIGGER IF EXISTS `trg_product_comparison_items_upd`;

DELIMITER $$
CREATE TRIGGER `trg_product_comparison_items_ins`
BEFORE INSERT ON `product_comparison_items`
FOR EACH ROW
BEGIN
    DECLARE v_count INT DEFAULT 0;
    DECLARE v_var_product_id BIGINT DEFAULT NULL;

    SELECT COUNT(*) INTO v_count
    FROM `product_comparison_items`
    WHERE `comparison_id` = NEW.`comparison_id`;

    IF v_count >= 3 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = '50001: Chỉ được phép so sánh tối đa 3 sản phẩm cùng lúc.';
    END IF;

    IF NEW.`variant_id` IS NOT NULL THEN
        SELECT `product_id` INTO v_var_product_id
        FROM `product_variants`
        WHERE `id` = NEW.`variant_id`
        LIMIT 1;

        IF v_var_product_id IS NULL OR v_var_product_id <> NEW.`product_id` THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = '50002: Biến thể được chọn không thuộc sản phẩm đang so sánh.';
        END IF;
    END IF;
END$$

CREATE TRIGGER `trg_product_comparison_items_upd`
BEFORE UPDATE ON `product_comparison_items`
FOR EACH ROW
BEGIN
    DECLARE v_var_product_id BIGINT DEFAULT NULL;

    IF NEW.`variant_id` IS NOT NULL THEN
        SELECT `product_id` INTO v_var_product_id
        FROM `product_variants`
        WHERE `id` = NEW.`variant_id`
        LIMIT 1;

        IF v_var_product_id IS NULL OR v_var_product_id <> NEW.`product_id` THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = '50002: Biến thể được chọn không thuộc sản phẩm đang so sánh.';
        END IF;
    END IF;
END$$
DELIMITER ;
