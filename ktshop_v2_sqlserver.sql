-- ============================================================================
-- FILE: ktshop_v2_sqlserver.sql
-- HỆ THỐNG CƠ SỞ DỮ LIỆU KTSHOP - THƯƠNG MẠI ĐIỆN TỬ ĐIỆN THOẠI & KHO IMEI
-- Hệ quản trị: Microsoft SQL Server 2016+ (T-SQL / SSMS)
-- Chuẩn hóa: 3NF | Gồm: 33 bảng chính + 5 View + 1 Trigger
-- Tính năng: Tài khoản & OTP Gmail, Bộ lọc điện thoại nâng cao (khoảng số,
--            đa giá trị, biến thể chuẩn hóa), So sánh 2-3 SP, Giỏ hàng,
--            Khuyến mãi, Đơn hàng & payOS, Log Email, Kho & IMEI, Dashboard
-- ============================================================================

IF DB_ID(N'ktshop_db') IS NULL
BEGIN
    CREATE DATABASE [ktshop_db];
END
GO

USE [ktshop_db];
GO

-- ============================================================================
-- XÓA CÁC VIEW VÀ BẢNG CŨ (NẾU TỒN TẠI) THEO ĐÚNG THỨ TỰ KHÓA NGOẠI
-- ============================================================================

DROP VIEW IF EXISTS [dbo].[v_product_comparison_matrix];
DROP VIEW IF EXISTS [dbo].[v_low_stock_variants];
DROP VIEW IF EXISTS [dbo].[v_top_selling_products];
DROP VIEW IF EXISTS [dbo].[v_revenue_by_day];
DROP VIEW IF EXISTS [dbo].[v_dashboard_overview];
GO

DROP TABLE IF EXISTS [dbo].[product_comparison_items];
DROP TABLE IF EXISTS [dbo].[product_comparisons];
DROP TABLE IF EXISTS [dbo].[email_notifications];
DROP TABLE IF EXISTS [dbo].[email_otp_verifications];
DROP TABLE IF EXISTS [dbo].[export_receipt_imeis];
DROP TABLE IF EXISTS [dbo].[export_receipt_items];
DROP TABLE IF EXISTS [dbo].[export_receipts];
DROP TABLE IF EXISTS [dbo].[product_imeis];
DROP TABLE IF EXISTS [dbo].[import_receipt_items];
DROP TABLE IF EXISTS [dbo].[import_receipts];
DROP TABLE IF EXISTS [dbo].[warehouses];
DROP TABLE IF EXISTS [dbo].[suppliers];
DROP TABLE IF EXISTS [dbo].[product_reviews];
DROP TABLE IF EXISTS [dbo].[order_status_history];
DROP TABLE IF EXISTS [dbo].[payments];
DROP TABLE IF EXISTS [dbo].[coupon_usages];
DROP TABLE IF EXISTS [dbo].[order_items];
DROP TABLE IF EXISTS [dbo].[orders];
DROP TABLE IF EXISTS [dbo].[coupons];
DROP TABLE IF EXISTS [dbo].[cart_items];
DROP TABLE IF EXISTS [dbo].[carts];
DROP TABLE IF EXISTS [dbo].[product_images];
DROP TABLE IF EXISTS [dbo].[product_feature_map];
DROP TABLE IF EXISTS [dbo].[product_features];
DROP TABLE IF EXISTS [dbo].[product_specifications];
DROP TABLE IF EXISTS [dbo].[spec_attributes];
DROP TABLE IF EXISTS [dbo].[product_variants];
DROP TABLE IF EXISTS [dbo].[products];
DROP TABLE IF EXISTS [dbo].[brands];
DROP TABLE IF EXISTS [dbo].[categories];
DROP TABLE IF EXISTS [dbo].[password_reset_tokens];
DROP TABLE IF EXISTS [dbo].[user_addresses];
DROP TABLE IF EXISTS [dbo].[users];
GO

-- ============================================================================
-- PHẦN 1: TÀI KHOẢN, PHÂN QUYỀN (CUSTOMER / ADMIN), OTP GMAIL & SỔ ĐỊA CHỈ
-- ============================================================================

CREATE TABLE [dbo].[users] (
    [id]                BIGINT IDENTITY(1,1) NOT NULL,
    [role]              NVARCHAR(20) NOT NULL CONSTRAINT [df_users_role] DEFAULT N'customer',
    [full_name]         NVARCHAR(150) NOT NULL,
    [email]             NVARCHAR(150) NOT NULL,
    [phone]             NVARCHAR(20) NULL,
    [password_hash]     NVARCHAR(255) NOT NULL,
    [avatar_url]        NVARCHAR(255) NULL,
    [date_of_birth]     DATE NULL,
    [gender]            NVARCHAR(10) NULL,
    [status]            NVARCHAR(20) NOT NULL CONSTRAINT [df_users_status] DEFAULT N'active',
    [email_verified_at] DATETIME2 NULL,
    [otp_login_enabled] BIT NOT NULL CONSTRAINT [df_users_otp_login] DEFAULT 1,
    [last_login_at]     DATETIME2 NULL,
    [created_at]        DATETIME2 NOT NULL CONSTRAINT [df_users_created_at] DEFAULT SYSDATETIME(),
    [updated_at]        DATETIME2 NOT NULL CONSTRAINT [df_users_updated_at] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_users] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_users_email] UNIQUE ([email]),
    CONSTRAINT [chk_users_role] CHECK ([role] IN (N'customer', N'admin')),
    CONSTRAINT [chk_users_gender] CHECK ([gender] IS NULL OR [gender] IN (N'male', N'female', N'other')),
    CONSTRAINT [chk_users_status] CHECK ([status] IN (N'active', N'inactive', N'locked'))
);
CREATE UNIQUE INDEX [uq_users_phone] ON [dbo].[users] ([phone]) WHERE [phone] IS NOT NULL;
CREATE INDEX [idx_users_role_status] ON [dbo].[users] ([role], [status]);

CREATE TABLE [dbo].[email_otp_verifications] (
    [id]            BIGINT IDENTITY(1,1) NOT NULL,
    [user_id]       BIGINT NULL,
    [email]         NVARCHAR(150) NOT NULL,
    [purpose]       NVARCHAR(20) NOT NULL,
    [otp_code]      NVARCHAR(255) NOT NULL, -- Hỗ trợ cả mã 6 số thuần lẫn mã đã hash
    [attempt_count] INT NOT NULL CONSTRAINT [df_otp_attempts] DEFAULT 0,
    [max_attempts]  INT NOT NULL CONSTRAINT [df_otp_max_attempts] DEFAULT 5,
    [expires_at]    DATETIME2 NOT NULL,
    [verified_at]   DATETIME2 NULL,
    [is_used]       BIT NOT NULL CONSTRAINT [df_otp_is_used] DEFAULT 0,
    [ip_address]    NVARCHAR(45) NULL,
    [created_at]    DATETIME2 NOT NULL CONSTRAINT [df_otp_created_at] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_email_otp_verifications] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [chk_otp_purpose] CHECK ([purpose] IN (N'register', N'login', N'reset_password')),
    CONSTRAINT [chk_otp_attempts] CHECK ([attempt_count] >= 0 AND [max_attempts] > 0),
    CONSTRAINT [fk_otp_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE SET NULL
);
CREATE INDEX [idx_otp_email_purpose_exp] ON [dbo].[email_otp_verifications] ([email], [purpose], [is_used], [expires_at]);
CREATE INDEX [idx_otp_user_id] ON [dbo].[email_otp_verifications] ([user_id]);

CREATE TABLE [dbo].[user_addresses] (
    [id]              BIGINT IDENTITY(1,1) NOT NULL,
    [user_id]         BIGINT NOT NULL,
    [recipient_name]  NVARCHAR(150) NOT NULL,
    [recipient_phone] NVARCHAR(20) NOT NULL,
    [province]        NVARCHAR(100) NOT NULL,
    [district]        NVARCHAR(100) NOT NULL,
    [ward]            NVARCHAR(100) NOT NULL,
    [street_address]  NVARCHAR(255) NOT NULL,
    [is_default]      BIT NOT NULL CONSTRAINT [df_user_addresses_default] DEFAULT 0,
    [created_at]      DATETIME2 NOT NULL CONSTRAINT [df_user_addresses_created] DEFAULT SYSDATETIME(),
    [updated_at]      DATETIME2 NOT NULL CONSTRAINT [df_user_addresses_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_user_addresses] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [fk_user_addresses_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE CASCADE
);
CREATE INDEX [idx_user_addresses_user] ON [dbo].[user_addresses] ([user_id], [is_default]);

CREATE TABLE [dbo].[password_reset_tokens] (
    [id]         BIGINT IDENTITY(1,1) NOT NULL,
    [user_id]    BIGINT NOT NULL,
    [token]      NVARCHAR(255) NOT NULL,
    [expires_at] DATETIME2 NOT NULL,
    [used_at]    DATETIME2 NULL,
    [created_at] DATETIME2 NOT NULL CONSTRAINT [df_pwd_reset_created] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_password_reset_tokens] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_password_reset_token] UNIQUE ([token]),
    CONSTRAINT [fk_password_reset_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE CASCADE
);
CREATE INDEX [idx_password_reset_user] ON [dbo].[password_reset_tokens] ([user_id]);

-- ============================================================================
-- PHẦN 2: DANH MỤC, THƯƠNG HIỆU, SẢN PHẨM, BIẾN THỂ, THÔNG SỐ, TÍNH NĂNG,
--         HÌNH ẢNH & SO SÁNH (2-3 SẢN PHẨM)
-- ============================================================================

CREATE TABLE [dbo].[categories] (
    [id]          INT IDENTITY(1,1) NOT NULL,
    [parent_id]   INT NULL,
    [name]        NVARCHAR(120) NOT NULL,
    [slug]        NVARCHAR(150) NOT NULL,
    [description] NVARCHAR(MAX) NULL,
    [image_url]   NVARCHAR(255) NULL,
    [sort_order]  INT NOT NULL CONSTRAINT [df_categories_sort] DEFAULT 0,
    [is_active]   BIT NOT NULL CONSTRAINT [df_categories_active] DEFAULT 1,
    [created_at]  DATETIME2 NOT NULL CONSTRAINT [df_categories_created] DEFAULT SYSDATETIME(),
    [updated_at]  DATETIME2 NOT NULL CONSTRAINT [df_categories_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_categories] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_categories_slug] UNIQUE ([slug]),
    CONSTRAINT [fk_categories_parent] FOREIGN KEY ([parent_id]) REFERENCES [dbo].[categories] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_categories_parent] ON [dbo].[categories] ([parent_id]);
CREATE INDEX [idx_categories_active_sort] ON [dbo].[categories] ([is_active], [sort_order]);

CREATE TABLE [dbo].[brands] (
    [id]          INT IDENTITY(1,1) NOT NULL,
    [name]        NVARCHAR(120) NOT NULL,
    [slug]        NVARCHAR(150) NOT NULL,
    [logo_url]    NVARCHAR(255) NULL,
    [country]     NVARCHAR(100) NULL,
    [description] NVARCHAR(MAX) NULL,
    [is_active]   BIT NOT NULL CONSTRAINT [df_brands_active] DEFAULT 1,
    [created_at]  DATETIME2 NOT NULL CONSTRAINT [df_brands_created] DEFAULT SYSDATETIME(),
    [updated_at]  DATETIME2 NOT NULL CONSTRAINT [df_brands_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_brands] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_brands_name] UNIQUE ([name]),
    CONSTRAINT [uq_brands_slug] UNIQUE ([slug])
);
CREATE INDEX [idx_brands_active] ON [dbo].[brands] ([is_active]);

CREATE TABLE [dbo].[products] (
    [id]                BIGINT IDENTITY(1,1) NOT NULL,
    [category_id]       INT NOT NULL,
    [brand_id]          INT NOT NULL,
    [name]              NVARCHAR(200) NOT NULL,
    [slug]              NVARCHAR(220) NOT NULL,
    [short_description] NVARCHAR(500) NULL,
    [description]       NVARCHAR(MAX) NULL,
    [warranty_months]   SMALLINT NOT NULL CONSTRAINT [df_products_warranty] DEFAULT 12,
    [is_featured]       BIT NOT NULL CONSTRAINT [df_products_featured] DEFAULT 0,
    [status]            NVARCHAR(20) NOT NULL CONSTRAINT [df_products_status] DEFAULT N'active',
    [avg_rating]        DECIMAL(3,2) NOT NULL CONSTRAINT [df_products_avg_rating] DEFAULT 0.00,
    [review_count]      INT NOT NULL CONSTRAINT [df_products_review_cnt] DEFAULT 0,
    [sold_count]        INT NOT NULL CONSTRAINT [df_products_sold_cnt] DEFAULT 0,
    [created_at]        DATETIME2 NOT NULL CONSTRAINT [df_products_created] DEFAULT SYSDATETIME(),
    [updated_at]        DATETIME2 NOT NULL CONSTRAINT [df_products_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_products] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_products_slug] UNIQUE ([slug]),
    CONSTRAINT [chk_products_status] CHECK ([status] IN (N'draft', N'active', N'discontinued')),
    CONSTRAINT [chk_products_counts] CHECK ([warranty_months] >= 0 AND [review_count] >= 0 AND [sold_count] >= 0 AND [avg_rating] BETWEEN 0.00 AND 5.00),
    CONSTRAINT [fk_products_category] FOREIGN KEY ([category_id]) REFERENCES [dbo].[categories] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_products_brand] FOREIGN KEY ([brand_id]) REFERENCES [dbo].[brands] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_products_cat_brand_status] ON [dbo].[products] ([category_id], [brand_id], [status]);
CREATE INDEX [idx_products_featured] ON [dbo].[products] ([is_featured], [status]);
CREATE INDEX [idx_products_name] ON [dbo].[products] ([name]);
CREATE INDEX [idx_products_sort_metrics] ON [dbo].[products] ([status], [sold_count], [avg_rating], [created_at]);

CREATE TABLE [dbo].[product_variants] (
    [id]             BIGINT IDENTITY(1,1) NOT NULL,
    [product_id]     BIGINT NOT NULL,
    [sku]            NVARCHAR(64) NOT NULL,
    [variant_name]   NVARCHAR(200) NOT NULL,
    [color]          NVARCHAR(60) NULL,   -- Tên màu chi tiết hiển thị (VD: Titan Sa Mạc)
    [color_group]    NVARCHAR(30) NULL,   -- Nhóm màu cơ bản để lọc (VD: Đen, Trắng, Vàng, Xanh, Tím, Xám, Hồng)
    [storage]        NVARCHAR(60) NULL,   -- Nhãn hiển thị ROM (VD: 128GB, 256GB, 1TB)
    [storage_gb]     SMALLINT NULL,       -- ROM quy đổi ra GB để lọc & sắp xếp chuẩn (128, 256, 512, 1024)
    [ram]            NVARCHAR(60) NULL,   -- Nhãn hiển thị RAM (VD: 6GB, 8GB, 12GB)
    [ram_gb]         SMALLINT NULL,       -- RAM quy đổi ra GB để lọc & sắp xếp chuẩn (6, 8, 12, 16)
    [original_price] DECIMAL(15,2) NOT NULL,
    [sale_price]     DECIMAL(15,2) NOT NULL,
    [cost_price]     DECIMAL(15,2) NOT NULL CONSTRAINT [df_variants_cost] DEFAULT 0.00,
    [stock_quantity] INT NOT NULL CONSTRAINT [df_variants_stock] DEFAULT 0,
    [is_default]     BIT NOT NULL CONSTRAINT [df_variants_default] DEFAULT 0,
    [status]         NVARCHAR(20) NOT NULL CONSTRAINT [df_variants_status] DEFAULT N'active',
    [created_at]     DATETIME2 NOT NULL CONSTRAINT [df_variants_created] DEFAULT SYSDATETIME(),
    [updated_at]     DATETIME2 NOT NULL CONSTRAINT [df_variants_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_product_variants] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_variants_sku] UNIQUE ([sku]),
    CONSTRAINT [chk_variants_status] CHECK ([status] IN (N'active', N'inactive', N'out_of_stock')),
    CONSTRAINT [chk_variants_values] CHECK (
        [original_price] >= 0
        AND [sale_price] >= 0
        AND [cost_price] >= 0
        AND [stock_quantity] >= 0
        AND ([ram_gb] IS NULL OR [ram_gb] > 0)
        AND ([storage_gb] IS NULL OR [storage_gb] > 0)
    ),
    CONSTRAINT [fk_variants_product] FOREIGN KEY ([product_id]) REFERENCES [dbo].[products] ([id]) ON DELETE CASCADE
);
CREATE INDEX [idx_variants_product_status] ON [dbo].[product_variants] ([product_id], [status]);
CREATE INDEX [idx_variants_price] ON [dbo].[product_variants] ([sale_price]);
CREATE INDEX [idx_variants_filter_specs] ON [dbo].[product_variants] ([status], [ram_gb], [storage_gb], [color_group]);
CREATE INDEX [idx_variants_filter_price_stock] ON [dbo].[product_variants] ([status], [stock_quantity], [sale_price], [original_price]);

CREATE TABLE [dbo].[spec_attributes] (
    [id]            INT IDENTITY(1,1) NOT NULL,
    [group_name]    NVARCHAR(100) NOT NULL,
    [name]          NVARCHAR(120) NOT NULL,
    [unit]          NVARCHAR(30) NULL,
    [data_type]     NVARCHAR(20) NOT NULL CONSTRAINT [df_spec_attr_data_type] DEFAULT N'text',
    [is_filterable] BIT NOT NULL CONSTRAINT [df_spec_attr_filterable] DEFAULT 0,
    [sort_order]    INT NOT NULL CONSTRAINT [df_spec_attr_sort] DEFAULT 0,
    CONSTRAINT [pk_spec_attributes] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_spec_attr_group_name] UNIQUE ([group_name], [name]),
    CONSTRAINT [chk_spec_attr_data_type] CHECK ([data_type] IN (N'text', N'number', N'select'))
);
CREATE INDEX [idx_spec_attr_filterable] ON [dbo].[spec_attributes] ([is_filterable], [sort_order]);

CREATE TABLE [dbo].[product_specifications] (
    [id]            BIGINT IDENTITY(1,1) NOT NULL,
    [product_id]    BIGINT NOT NULL,
    [attribute_id]  INT NOT NULL,
    [spec_value]    NVARCHAR(255) NOT NULL,   -- Giá trị hiển thị (VD: 6.7 inch OLED, 5000 mAh)
    [numeric_value] DECIMAL(12,2) NULL,       -- Giá trị số chuẩn hóa để lọc khoảng (>=, <=, BETWEEN)
    CONSTRAINT [pk_product_specifications] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_product_spec] UNIQUE ([product_id], [attribute_id]),
    CONSTRAINT [fk_product_specs_product] FOREIGN KEY ([product_id]) REFERENCES [dbo].[products] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_product_specs_attribute] FOREIGN KEY ([attribute_id]) REFERENCES [dbo].[spec_attributes] ([id]) ON DELETE CASCADE
);
CREATE INDEX [idx_product_spec_filter] ON [dbo].[product_specifications] ([attribute_id], [spec_value]);
CREATE INDEX [idx_product_spec_numeric] ON [dbo].[product_specifications] ([attribute_id], [numeric_value]);

CREATE TABLE [dbo].[product_features] (
    [id]            INT IDENTITY(1,1) NOT NULL,
    [name]          NVARCHAR(100) NOT NULL,
    [slug]          NVARCHAR(120) NOT NULL,
    [feature_group] NVARCHAR(20) NOT NULL CONSTRAINT [df_product_features_group] DEFAULT N'special',
    [sort_order]    INT NOT NULL CONSTRAINT [df_product_features_sort] DEFAULT 0,
    [is_active]     BIT NOT NULL CONSTRAINT [df_product_features_active] DEFAULT 1,
    [created_at]    DATETIME2 NOT NULL CONSTRAINT [df_product_features_created] DEFAULT SYSDATETIME(),
    [updated_at]    DATETIME2 NOT NULL CONSTRAINT [df_product_features_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_product_features] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_product_features_slug] UNIQUE ([slug]),
    CONSTRAINT [chk_product_features_group] CHECK ([feature_group] IN (N'usage', N'special'))
);
CREATE INDEX [idx_product_features_group_active] ON [dbo].[product_features] ([feature_group], [is_active], [sort_order]);

CREATE TABLE [dbo].[product_feature_map] (
    [product_id] BIGINT NOT NULL,
    [feature_id] INT NOT NULL,
    CONSTRAINT [pk_product_feature_map] PRIMARY KEY CLUSTERED ([product_id], [feature_id]),
    CONSTRAINT [fk_pfm_product] FOREIGN KEY ([product_id]) REFERENCES [dbo].[products] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_pfm_feature] FOREIGN KEY ([feature_id]) REFERENCES [dbo].[product_features] ([id]) ON DELETE CASCADE
);
CREATE INDEX [idx_pfm_feature_product] ON [dbo].[product_feature_map] ([feature_id], [product_id]);

CREATE TABLE [dbo].[product_images] (
    [id]         BIGINT IDENTITY(1,1) NOT NULL,
    [product_id] BIGINT NOT NULL,
    [variant_id] BIGINT NULL,
    [image_url]  NVARCHAR(255) NOT NULL,
    [alt_text]   NVARCHAR(200) NULL,
    [is_primary] BIT NOT NULL CONSTRAINT [df_product_images_primary] DEFAULT 0,
    [sort_order] INT NOT NULL CONSTRAINT [df_product_images_sort] DEFAULT 0,
    [created_at] DATETIME2 NOT NULL CONSTRAINT [df_product_images_created] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_product_images] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [fk_product_images_product] FOREIGN KEY ([product_id]) REFERENCES [dbo].[products] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_product_images_variant] FOREIGN KEY ([variant_id]) REFERENCES [dbo].[product_variants] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_product_images_product] ON [dbo].[product_images] ([product_id], [is_primary], [sort_order]);
CREATE INDEX [idx_product_images_variant] ON [dbo].[product_images] ([variant_id]);

CREATE TABLE [dbo].[product_comparisons] (
    [id]          BIGINT IDENTITY(1,1) NOT NULL,
    [user_id]     BIGINT NULL,
    [session_key] NVARCHAR(128) NULL,
    [created_at]  DATETIME2 NOT NULL CONSTRAINT [df_comparisons_created] DEFAULT SYSDATETIME(),
    [updated_at]  DATETIME2 NOT NULL CONSTRAINT [df_comparisons_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_product_comparisons] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [chk_comparisons_owner] CHECK ([user_id] IS NOT NULL OR [session_key] IS NOT NULL),
    CONSTRAINT [fk_comparisons_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE CASCADE
);
CREATE UNIQUE INDEX [uq_comparisons_user] ON [dbo].[product_comparisons] ([user_id]) WHERE [user_id] IS NOT NULL;
CREATE UNIQUE INDEX [uq_comparisons_session] ON [dbo].[product_comparisons] ([session_key]) WHERE [session_key] IS NOT NULL;

CREATE TABLE [dbo].[product_comparison_items] (
    [id]            BIGINT IDENTITY(1,1) NOT NULL,
    [comparison_id] BIGINT NOT NULL,
    [product_id]    BIGINT NOT NULL,
    [variant_id]    BIGINT NULL,
    [sort_order]    TINYINT NOT NULL CONSTRAINT [df_comp_items_sort] DEFAULT 1,
    [added_at]      DATETIME2 NOT NULL CONSTRAINT [df_comp_items_added] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_product_comparison_items] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_comp_item_product] UNIQUE ([comparison_id], [product_id]),
    CONSTRAINT [chk_comp_items_sort] CHECK ([sort_order] BETWEEN 1 AND 3),
    CONSTRAINT [fk_comp_items_comparison] FOREIGN KEY ([comparison_id]) REFERENCES [dbo].[product_comparisons] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_comp_items_product] FOREIGN KEY ([product_id]) REFERENCES [dbo].[products] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_comp_items_variant] FOREIGN KEY ([variant_id]) REFERENCES [dbo].[product_variants] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_comp_items_comparison] ON [dbo].[product_comparison_items] ([comparison_id], [sort_order]);
GO

CREATE TRIGGER [dbo].[trg_product_comparison_items_validate]
ON [dbo].[product_comparison_items]
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    -- 1. Giới hạn tối đa 3 sản phẩm trong cùng 1 phiên so sánh
    IF EXISTS (
        SELECT 1
        FROM [dbo].[product_comparison_items] [pci]
        INNER JOIN (SELECT DISTINCT [comparison_id] FROM inserted) [ins]
            ON [pci].[comparison_id] = [ins].[comparison_id]
        GROUP BY [pci].[comparison_id]
        HAVING COUNT(*) > 3
    )
    BEGIN
        THROW 50001, N'Chỉ được phép so sánh tối đa 3 sản phẩm cùng lúc.', 1;
    END

    -- 2. Đảm bảo biến thể (nếu được chọn) thuộc đúng sản phẩm đó
    IF EXISTS (
        SELECT 1
        FROM inserted [ins]
        INNER JOIN [dbo].[product_variants] [pv] ON [pv].[id] = [ins].[variant_id]
        WHERE [ins].[variant_id] IS NOT NULL
          AND [pv].[product_id] <> [ins].[product_id]
    )
    BEGIN
        THROW 50002, N'Biến thể được chọn không thuộc sản phẩm đang so sánh.', 1;
    END
END;
GO

-- ============================================================================
-- PHẦN 3: GIỎ HÀNG (CART)
-- ============================================================================

CREATE TABLE [dbo].[carts] (
    [id]         BIGINT IDENTITY(1,1) NOT NULL,
    [user_id]    BIGINT NOT NULL,
    [created_at] DATETIME2 NOT NULL CONSTRAINT [df_carts_created] DEFAULT SYSDATETIME(),
    [updated_at] DATETIME2 NOT NULL CONSTRAINT [df_carts_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_carts] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_carts_user] UNIQUE ([user_id]),
    CONSTRAINT [fk_carts_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE CASCADE
);

CREATE TABLE [dbo].[cart_items] (
    [id]         BIGINT IDENTITY(1,1) NOT NULL,
    [cart_id]    BIGINT NOT NULL,
    [variant_id] BIGINT NOT NULL,
    [quantity]   INT NOT NULL CONSTRAINT [df_cart_items_qty] DEFAULT 1,
    [created_at] DATETIME2 NOT NULL CONSTRAINT [df_cart_items_created] DEFAULT SYSDATETIME(),
    [updated_at] DATETIME2 NOT NULL CONSTRAINT [df_cart_items_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_cart_items] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_cart_items_cart_variant] UNIQUE ([cart_id], [variant_id]),
    CONSTRAINT [chk_cart_items_qty] CHECK ([quantity] > 0),
    CONSTRAINT [fk_cart_items_cart] FOREIGN KEY ([cart_id]) REFERENCES [dbo].[carts] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_cart_items_variant] FOREIGN KEY ([variant_id]) REFERENCES [dbo].[product_variants] ([id]) ON DELETE CASCADE
);

-- ============================================================================
-- PHẦN 4: MÃ KHUYẾN MÃI (COUPONS)
-- ============================================================================

CREATE TABLE [dbo].[coupons] (
    [id]                   INT IDENTITY(1,1) NOT NULL,
    [code]                 NVARCHAR(50) NOT NULL,
    [name]                 NVARCHAR(150) NOT NULL,
    [description]          NVARCHAR(MAX) NULL,
    [discount_type]        NVARCHAR(20) NOT NULL,
    [discount_value]       DECIMAL(15,2) NOT NULL,
    [min_order_amount]     DECIMAL(15,2) NOT NULL CONSTRAINT [df_coupons_min_order] DEFAULT 0.00,
    [max_discount_amount]  DECIMAL(15,2) NULL,
    [usage_limit]          INT NULL,
    [used_count]           INT NOT NULL CONSTRAINT [df_coupons_used] DEFAULT 0,
    [usage_limit_per_user] INT NOT NULL CONSTRAINT [df_coupons_limit_user] DEFAULT 1,
    [start_at]             DATETIME2 NOT NULL,
    [end_at]               DATETIME2 NOT NULL,
    [is_active]            BIT NOT NULL CONSTRAINT [df_coupons_active] DEFAULT 1,
    [created_by]           BIGINT NULL,
    [created_at]           DATETIME2 NOT NULL CONSTRAINT [df_coupons_created] DEFAULT SYSDATETIME(),
    [updated_at]           DATETIME2 NOT NULL CONSTRAINT [df_coupons_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_coupons] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_coupons_code] UNIQUE ([code]),
    CONSTRAINT [chk_coupons_type] CHECK ([discount_type] IN (N'percentage', N'fixed_amount')),
    CONSTRAINT [chk_coupons_values] CHECK (
        [discount_value] > 0
        AND [min_order_amount] >= 0
        AND [used_count] >= 0
        AND [end_at] >= [start_at]
    ),
    CONSTRAINT [fk_coupons_created_by] FOREIGN KEY ([created_by]) REFERENCES [dbo].[users] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_coupons_active_time] ON [dbo].[coupons] ([is_active], [start_at], [end_at]);

-- ============================================================================
-- PHẦN 5: ĐƠN HÀNG, THANH TOÁN PAYOS, LỊCH SỬ TRẠNG THÁI, EMAIL & ĐÁNH GIÁ
-- ============================================================================

CREATE TABLE [dbo].[orders] (
    [id]               BIGINT IDENTITY(1,1) NOT NULL,
    [order_code]       NVARCHAR(30) NOT NULL,
    [user_id]          BIGINT NOT NULL,
    [coupon_id]        INT NULL,
    [recipient_name]   NVARCHAR(150) NOT NULL,
    [recipient_phone]  NVARCHAR(20) NOT NULL,
    [shipping_address] NVARCHAR(500) NOT NULL,
    [note]             NVARCHAR(MAX) NULL,
    [subtotal]         DECIMAL(15,2) NOT NULL,
    [discount_amount]  DECIMAL(15,2) NOT NULL CONSTRAINT [df_orders_discount] DEFAULT 0.00,
    [shipping_fee]     DECIMAL(15,2) NOT NULL CONSTRAINT [df_orders_ship_fee] DEFAULT 0.00,
    [total_amount]     DECIMAL(15,2) NOT NULL,
    [order_status]     NVARCHAR(20) NOT NULL CONSTRAINT [df_orders_status] DEFAULT N'pending',
    [payment_method]   NVARCHAR(20) NOT NULL,
    [payment_status]   NVARCHAR(20) NOT NULL CONSTRAINT [df_orders_pay_status] DEFAULT N'unpaid',
    [ordered_at]       DATETIME2 NOT NULL CONSTRAINT [df_orders_ordered_at] DEFAULT SYSDATETIME(),
    [confirmed_at]     DATETIME2 NULL,
    [shipped_at]       DATETIME2 NULL,
    [delivered_at]     DATETIME2 NULL,
    [cancelled_at]     DATETIME2 NULL,
    [cancel_reason]    NVARCHAR(255) NULL,
    [updated_at]       DATETIME2 NOT NULL CONSTRAINT [df_orders_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_orders] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_orders_code] UNIQUE ([order_code]),
    CONSTRAINT [chk_orders_status] CHECK ([order_status] IN (N'pending', N'confirmed', N'packing', N'shipping', N'delivered', N'cancelled', N'returned')),
    CONSTRAINT [chk_orders_pay_method] CHECK ([payment_method] IN (N'cod', N'payos', N'bank_transfer', N'vnpay', N'momo', N'zalopay', N'credit_card')),
    CONSTRAINT [chk_orders_pay_status] CHECK ([payment_status] IN (N'unpaid', N'pending', N'paid', N'failed', N'cancelled', N'refunded')),
    CONSTRAINT [chk_orders_amounts] CHECK ([subtotal] >= 0 AND [discount_amount] >= 0 AND [shipping_fee] >= 0 AND [total_amount] >= 0),
    CONSTRAINT [fk_orders_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_orders_coupon] FOREIGN KEY ([coupon_id]) REFERENCES [dbo].[coupons] ([id]) ON DELETE SET NULL
);
CREATE INDEX [idx_orders_user_time] ON [dbo].[orders] ([user_id], [ordered_at]);
CREATE INDEX [idx_orders_status_time] ON [dbo].[orders] ([order_status], [ordered_at]);
CREATE INDEX [idx_orders_payment_status] ON [dbo].[orders] ([payment_status]);

CREATE TABLE [dbo].[order_items] (
    [id]           BIGINT IDENTITY(1,1) NOT NULL,
    [order_id]     BIGINT NOT NULL,
    [variant_id]   BIGINT NOT NULL,
    [product_name] NVARCHAR(200) NOT NULL,
    [variant_name] NVARCHAR(200) NOT NULL,
    [sku]          NVARCHAR(64) NOT NULL,
    [quantity]     INT NOT NULL,
    [unit_price]   DECIMAL(15,2) NOT NULL,
    [unit_cost]    DECIMAL(15,2) NOT NULL CONSTRAINT [df_order_items_cost] DEFAULT 0.00,
    [line_total]   DECIMAL(15,2) NOT NULL,
    CONSTRAINT [pk_order_items] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [chk_order_items_qty] CHECK ([quantity] > 0),
    CONSTRAINT [fk_order_items_order] FOREIGN KEY ([order_id]) REFERENCES [dbo].[orders] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_order_items_variant] FOREIGN KEY ([variant_id]) REFERENCES [dbo].[product_variants] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_order_items_order] ON [dbo].[order_items] ([order_id]);
CREATE INDEX [idx_order_items_variant] ON [dbo].[order_items] ([variant_id]);

CREATE TABLE [dbo].[coupon_usages] (
    [id]              BIGINT IDENTITY(1,1) NOT NULL,
    [coupon_id]       INT NOT NULL,
    [user_id]         BIGINT NOT NULL,
    [order_id]        BIGINT NOT NULL,
    [discount_amount] DECIMAL(15,2) NOT NULL,
    [used_at]         DATETIME2 NOT NULL CONSTRAINT [df_coupon_usages_used] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_coupon_usages] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_coupon_usages_order] UNIQUE ([order_id], [coupon_id]),
    CONSTRAINT [fk_coupon_usages_coupon] FOREIGN KEY ([coupon_id]) REFERENCES [dbo].[coupons] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_coupon_usages_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_coupon_usages_order] FOREIGN KEY ([order_id]) REFERENCES [dbo].[orders] ([id]) ON DELETE CASCADE
);
CREATE INDEX [idx_coupon_usages_coupon_user] ON [dbo].[coupon_usages] ([coupon_id], [user_id]);

CREATE TABLE [dbo].[payments] (
    [id]                    BIGINT IDENTITY(1,1) NOT NULL,
    [order_id]              BIGINT NOT NULL,
    [transaction_code]      NVARCHAR(100) NULL,
    [payos_order_code]      BIGINT NULL,
    [payos_payment_link_id] NVARCHAR(100) NULL,
    [checkout_url]          NVARCHAR(500) NULL,
    [qr_code]               NVARCHAR(MAX) NULL,
    [payment_method]        NVARCHAR(20) NOT NULL,
    [amount]                DECIMAL(15,2) NOT NULL,
    [status]                NVARCHAR(20) NOT NULL CONSTRAINT [df_payments_status] DEFAULT N'pending',
    [webhook_verified]      BIT NOT NULL CONSTRAINT [df_payments_webhook_verified] DEFAULT 0,
    [expires_at]            DATETIME2 NULL,
    [paid_at]               DATETIME2 NULL,
    [gateway_response]      NVARCHAR(MAX) NULL,
    [created_at]            DATETIME2 NOT NULL CONSTRAINT [df_payments_created] DEFAULT SYSDATETIME(),
    [updated_at]            DATETIME2 NOT NULL CONSTRAINT [df_payments_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_payments] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [chk_payments_method] CHECK ([payment_method] IN (N'cod', N'payos', N'bank_transfer', N'vnpay', N'momo', N'zalopay', N'credit_card')),
    CONSTRAINT [chk_payments_status] CHECK ([status] IN (N'pending', N'success', N'failed', N'cancelled', N'refunded')),
    CONSTRAINT [fk_payments_order] FOREIGN KEY ([order_id]) REFERENCES [dbo].[orders] ([id]) ON DELETE CASCADE
);
CREATE UNIQUE INDEX [uq_payments_transaction_code] ON [dbo].[payments] ([transaction_code]) WHERE [transaction_code] IS NOT NULL;
CREATE UNIQUE INDEX [uq_payments_payos_order_code] ON [dbo].[payments] ([payos_order_code]) WHERE [payos_order_code] IS NOT NULL;
CREATE INDEX [idx_payments_payos_link_id] ON [dbo].[payments] ([payos_payment_link_id]) WHERE [payos_payment_link_id] IS NOT NULL;
CREATE INDEX [idx_payments_order_status] ON [dbo].[payments] ([order_id], [status]);

CREATE TABLE [dbo].[email_notifications] (
    [id]              BIGINT IDENTITY(1,1) NOT NULL,
    [user_id]         BIGINT NULL,
    [order_id]        BIGINT NULL,
    [otp_id]          BIGINT NULL,
    [recipient_email] NVARCHAR(150) NOT NULL,
    [template_type]   NVARCHAR(30) NOT NULL,
    [subject]         NVARCHAR(255) NOT NULL,
    [body_preview]    NVARCHAR(500) NULL,
    [status]          NVARCHAR(20) NOT NULL CONSTRAINT [df_email_notif_status] DEFAULT N'pending',
    [error_message]   NVARCHAR(MAX) NULL,
    [sent_at]         DATETIME2 NULL,
    [created_at]      DATETIME2 NOT NULL CONSTRAINT [df_email_notif_created] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_email_notifications] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [chk_email_notif_type] CHECK ([template_type] IN (N'otp_register', N'otp_login', N'otp_reset_password', N'order_confirmed', N'order_paid', N'order_status')),
    CONSTRAINT [chk_email_notif_status] CHECK ([status] IN (N'pending', N'sent', N'failed')),
    CONSTRAINT [fk_email_notif_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_email_notif_order] FOREIGN KEY ([order_id]) REFERENCES [dbo].[orders] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_email_notif_otp] FOREIGN KEY ([otp_id]) REFERENCES [dbo].[email_otp_verifications] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_email_notif_order] ON [dbo].[email_notifications] ([order_id], [template_type]);
CREATE INDEX [idx_email_notif_status] ON [dbo].[email_notifications] ([status], [created_at]);

CREATE TABLE [dbo].[order_status_history] (
    [id]         BIGINT IDENTITY(1,1) NOT NULL,
    [order_id]   BIGINT NOT NULL,
    [old_status] NVARCHAR(30) NULL,
    [new_status] NVARCHAR(30) NOT NULL,
    [note]       NVARCHAR(255) NULL,
    [changed_by] BIGINT NULL,
    [created_at] DATETIME2 NOT NULL CONSTRAINT [df_order_history_created] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_order_status_history] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [fk_order_history_order] FOREIGN KEY ([order_id]) REFERENCES [dbo].[orders] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_order_history_user] FOREIGN KEY ([changed_by]) REFERENCES [dbo].[users] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_order_history_order_time] ON [dbo].[order_status_history] ([order_id], [created_at]);

CREATE TABLE [dbo].[product_reviews] (
    [id]                   BIGINT IDENTITY(1,1) NOT NULL,
    [product_id]           BIGINT NOT NULL,
    [variant_id]           BIGINT NULL,
    [user_id]              BIGINT NOT NULL,
    [order_item_id]        BIGINT NULL,
    [rating]               TINYINT NOT NULL,
    [title]                NVARCHAR(150) NULL,
    [comment]              NVARCHAR(MAX) NULL,
    [images_json]          NVARCHAR(MAX) NULL,
    [is_verified_purchase] BIT NOT NULL CONSTRAINT [df_reviews_verified] DEFAULT 1,
    [status]               NVARCHAR(20) NOT NULL CONSTRAINT [df_reviews_status] DEFAULT N'approved',
    [admin_reply]          NVARCHAR(MAX) NULL,
    [replied_at]           DATETIME2 NULL,
    [created_at]           DATETIME2 NOT NULL CONSTRAINT [df_reviews_created] DEFAULT SYSDATETIME(),
    [updated_at]           DATETIME2 NOT NULL CONSTRAINT [df_reviews_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_product_reviews] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [chk_reviews_rating] CHECK ([rating] BETWEEN 1 AND 5),
    CONSTRAINT [chk_reviews_status] CHECK ([status] IN (N'pending', N'approved', N'hidden')),
    CONSTRAINT [chk_reviews_images_json] CHECK ([images_json] IS NULL OR ISJSON([images_json]) = 1),
    CONSTRAINT [fk_reviews_product] FOREIGN KEY ([product_id]) REFERENCES [dbo].[products] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_reviews_variant] FOREIGN KEY ([variant_id]) REFERENCES [dbo].[product_variants] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_reviews_user] FOREIGN KEY ([user_id]) REFERENCES [dbo].[users] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_reviews_order_item] FOREIGN KEY ([order_item_id]) REFERENCES [dbo].[order_items] ([id]) ON DELETE NO ACTION
);
CREATE UNIQUE INDEX [uq_reviews_order_item] ON [dbo].[product_reviews] ([order_item_id]) WHERE [order_item_id] IS NOT NULL;
CREATE INDEX [idx_reviews_product_status] ON [dbo].[product_reviews] ([product_id], [status], [rating]);
CREATE INDEX [idx_reviews_user] ON [dbo].[product_reviews] ([user_id]);

-- ============================================================================
-- PHẦN 6: NHÀ CUNG CẤP, KHO HÀNG, PHIẾU NHẬP, PHIẾU XUẤT & QUẢN LÝ IMEI
-- ============================================================================

CREATE TABLE [dbo].[suppliers] (
    [id]             INT IDENTITY(1,1) NOT NULL,
    [code]           NVARCHAR(30) NOT NULL,
    [name]           NVARCHAR(200) NOT NULL,
    [contact_person] NVARCHAR(150) NULL,
    [phone]          NVARCHAR(20) NULL,
    [email]          NVARCHAR(150) NULL,
    [tax_code]       NVARCHAR(50) NULL,
    [address]        NVARCHAR(255) NULL,
    [status]         NVARCHAR(20) NOT NULL CONSTRAINT [df_suppliers_status] DEFAULT N'active',
    [created_at]     DATETIME2 NOT NULL CONSTRAINT [df_suppliers_created] DEFAULT SYSDATETIME(),
    [updated_at]     DATETIME2 NOT NULL CONSTRAINT [df_suppliers_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_suppliers] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_suppliers_code] UNIQUE ([code]),
    CONSTRAINT [chk_suppliers_status] CHECK ([status] IN (N'active', N'inactive'))
);
CREATE INDEX [idx_suppliers_status] ON [dbo].[suppliers] ([status]);

CREATE TABLE [dbo].[warehouses] (
    [id]         INT IDENTITY(1,1) NOT NULL,
    [code]       NVARCHAR(30) NOT NULL,
    [name]       NVARCHAR(150) NOT NULL,
    [address]    NVARCHAR(255) NULL,
    [phone]      NVARCHAR(20) NULL,
    [manager_id] BIGINT NULL,
    [is_active]  BIT NOT NULL CONSTRAINT [df_warehouses_active] DEFAULT 1,
    [created_at] DATETIME2 NOT NULL CONSTRAINT [df_warehouses_created] DEFAULT SYSDATETIME(),
    [updated_at] DATETIME2 NOT NULL CONSTRAINT [df_warehouses_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_warehouses] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_warehouses_code] UNIQUE ([code]),
    CONSTRAINT [fk_warehouses_manager] FOREIGN KEY ([manager_id]) REFERENCES [dbo].[users] ([id]) ON DELETE SET NULL
);

CREATE TABLE [dbo].[import_receipts] (
    [id]             BIGINT IDENTITY(1,1) NOT NULL,
    [receipt_code]   NVARCHAR(30) NOT NULL,
    [supplier_id]    INT NOT NULL,
    [warehouse_id]   INT NOT NULL,
    [created_by]     BIGINT NOT NULL,
    [import_date]    DATETIME2 NOT NULL CONSTRAINT [df_import_date] DEFAULT SYSDATETIME(),
    [total_quantity] INT NOT NULL CONSTRAINT [df_import_total_qty] DEFAULT 0,
    [total_amount]   DECIMAL(15,2) NOT NULL CONSTRAINT [df_import_total_amt] DEFAULT 0.00,
    [status]         NVARCHAR(20) NOT NULL CONSTRAINT [df_import_status] DEFAULT N'draft',
    [note]           NVARCHAR(MAX) NULL,
    [created_at]     DATETIME2 NOT NULL CONSTRAINT [df_import_created] DEFAULT SYSDATETIME(),
    [updated_at]     DATETIME2 NOT NULL CONSTRAINT [df_import_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_import_receipts] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_import_receipts_code] UNIQUE ([receipt_code]),
    CONSTRAINT [chk_import_status] CHECK ([status] IN (N'draft', N'completed', N'cancelled')),
    CONSTRAINT [fk_import_receipts_supplier] FOREIGN KEY ([supplier_id]) REFERENCES [dbo].[suppliers] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_import_receipts_warehouse] FOREIGN KEY ([warehouse_id]) REFERENCES [dbo].[warehouses] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_import_receipts_creator] FOREIGN KEY ([created_by]) REFERENCES [dbo].[users] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_import_receipts_date_status] ON [dbo].[import_receipts] ([import_date], [status]);
CREATE INDEX [idx_import_receipts_supplier] ON [dbo].[import_receipts] ([supplier_id]);

CREATE TABLE [dbo].[import_receipt_items] (
    [id]                BIGINT IDENTITY(1,1) NOT NULL,
    [import_receipt_id] BIGINT NOT NULL,
    [variant_id]        BIGINT NOT NULL,
    [quantity]          INT NOT NULL,
    [unit_cost]         DECIMAL(15,2) NOT NULL,
    [line_total]        DECIMAL(15,2) NOT NULL,
    CONSTRAINT [pk_import_receipt_items] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [chk_import_items_qty] CHECK ([quantity] > 0 AND [unit_cost] >= 0),
    CONSTRAINT [fk_import_items_receipt] FOREIGN KEY ([import_receipt_id]) REFERENCES [dbo].[import_receipts] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_import_items_variant] FOREIGN KEY ([variant_id]) REFERENCES [dbo].[product_variants] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_import_items_receipt] ON [dbo].[import_receipt_items] ([import_receipt_id]);
CREATE INDEX [idx_import_items_variant] ON [dbo].[import_receipt_items] ([variant_id]);

CREATE TABLE [dbo].[product_imeis] (
    [id]                     BIGINT IDENTITY(1,1) NOT NULL,
    [variant_id]             BIGINT NOT NULL,
    [warehouse_id]           INT NOT NULL,
    [imei]                   NVARCHAR(50) NOT NULL,
    [serial_number]          NVARCHAR(100) NULL,
    [import_receipt_item_id] BIGINT NULL,
    [cost_price]             DECIMAL(15,2) NOT NULL,
    [status]                 NVARCHAR(30) NOT NULL CONSTRAINT [df_imeis_status] DEFAULT N'in_stock',
    [warranty_start_date]    DATE NULL,
    [warranty_end_date]      DATE NULL,
    [note]                   NVARCHAR(255) NULL,
    [created_at]             DATETIME2 NOT NULL CONSTRAINT [df_imeis_created] DEFAULT SYSDATETIME(),
    [updated_at]             DATETIME2 NOT NULL CONSTRAINT [df_imeis_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_product_imeis] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_product_imeis_imei] UNIQUE ([imei]),
    CONSTRAINT [chk_imeis_status] CHECK ([status] IN (N'in_stock', N'reserved', N'sold', N'warranty', N'defective', N'returned_to_supplier')),
    CONSTRAINT [chk_imeis_warranty_dates] CHECK ([warranty_end_date] IS NULL OR [warranty_start_date] IS NULL OR [warranty_end_date] >= [warranty_start_date]),
    CONSTRAINT [fk_imeis_variant] FOREIGN KEY ([variant_id]) REFERENCES [dbo].[product_variants] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_imeis_warehouse] FOREIGN KEY ([warehouse_id]) REFERENCES [dbo].[warehouses] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_imeis_import_item] FOREIGN KEY ([import_receipt_item_id]) REFERENCES [dbo].[import_receipt_items] ([id]) ON DELETE NO ACTION
);
CREATE UNIQUE INDEX [uq_product_imeis_serial] ON [dbo].[product_imeis] ([serial_number]) WHERE [serial_number] IS NOT NULL;
CREATE INDEX [idx_imeis_variant_wh_status] ON [dbo].[product_imeis] ([variant_id], [warehouse_id], [status]);

CREATE TABLE [dbo].[export_receipts] (
    [id]             BIGINT IDENTITY(1,1) NOT NULL,
    [receipt_code]   NVARCHAR(30) NOT NULL,
    [warehouse_id]   INT NOT NULL,
    [order_id]       BIGINT NULL,
    [export_type]    NVARCHAR(20) NOT NULL CONSTRAINT [df_export_type] DEFAULT N'sale',
    [created_by]     BIGINT NOT NULL,
    [export_date]    DATETIME2 NOT NULL CONSTRAINT [df_export_date] DEFAULT SYSDATETIME(),
    [total_quantity] INT NOT NULL CONSTRAINT [df_export_total_qty] DEFAULT 0,
    [total_amount]   DECIMAL(15,2) NOT NULL CONSTRAINT [df_export_total_amt] DEFAULT 0.00,
    [status]         NVARCHAR(20) NOT NULL CONSTRAINT [df_export_status] DEFAULT N'draft',
    [note]           NVARCHAR(MAX) NULL,
    [created_at]     DATETIME2 NOT NULL CONSTRAINT [df_export_created] DEFAULT SYSDATETIME(),
    [updated_at]     DATETIME2 NOT NULL CONSTRAINT [df_export_updated] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_export_receipts] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_export_receipts_code] UNIQUE ([receipt_code]),
    CONSTRAINT [chk_export_type] CHECK ([export_type] IN (N'sale', N'warranty', N'return_supplier', N'transfer', N'damaged')),
    CONSTRAINT [chk_export_status] CHECK ([status] IN (N'draft', N'completed', N'cancelled')),
    CONSTRAINT [fk_export_receipts_warehouse] FOREIGN KEY ([warehouse_id]) REFERENCES [dbo].[warehouses] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_export_receipts_order] FOREIGN KEY ([order_id]) REFERENCES [dbo].[orders] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_export_receipts_creator] FOREIGN KEY ([created_by]) REFERENCES [dbo].[users] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_export_receipts_date_status] ON [dbo].[export_receipts] ([export_date], [status]);
CREATE INDEX [idx_export_receipts_order] ON [dbo].[export_receipts] ([order_id]);

CREATE TABLE [dbo].[export_receipt_items] (
    [id]                BIGINT IDENTITY(1,1) NOT NULL,
    [export_receipt_id] BIGINT NOT NULL,
    [variant_id]        BIGINT NOT NULL,
    [order_item_id]     BIGINT NULL,
    [quantity]          INT NOT NULL,
    [unit_price]        DECIMAL(15,2) NOT NULL,
    [line_total]        DECIMAL(15,2) NOT NULL,
    CONSTRAINT [pk_export_receipt_items] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [chk_export_items_qty] CHECK ([quantity] > 0),
    CONSTRAINT [fk_export_items_receipt] FOREIGN KEY ([export_receipt_id]) REFERENCES [dbo].[export_receipts] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_export_items_variant] FOREIGN KEY ([variant_id]) REFERENCES [dbo].[product_variants] ([id]) ON DELETE NO ACTION,
    CONSTRAINT [fk_export_items_order_item] FOREIGN KEY ([order_item_id]) REFERENCES [dbo].[order_items] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_export_items_receipt] ON [dbo].[export_receipt_items] ([export_receipt_id]);
CREATE INDEX [idx_export_items_variant] ON [dbo].[export_receipt_items] ([variant_id]);

CREATE TABLE [dbo].[export_receipt_imeis] (
    [id]                     BIGINT IDENTITY(1,1) NOT NULL,
    [export_receipt_item_id] BIGINT NOT NULL,
    [imei_id]                BIGINT NOT NULL,
    [created_at]             DATETIME2 NOT NULL CONSTRAINT [df_export_imeis_created] DEFAULT SYSDATETIME(),
    CONSTRAINT [pk_export_receipt_imeis] PRIMARY KEY CLUSTERED ([id]),
    CONSTRAINT [uq_export_item_imei] UNIQUE ([export_receipt_item_id], [imei_id]),
    CONSTRAINT [fk_export_imeis_item] FOREIGN KEY ([export_receipt_item_id]) REFERENCES [dbo].[export_receipt_items] ([id]) ON DELETE CASCADE,
    CONSTRAINT [fk_export_imeis_imei] FOREIGN KEY ([imei_id]) REFERENCES [dbo].[product_imeis] ([id]) ON DELETE NO ACTION
);
CREATE INDEX [idx_export_imeis_imei] ON [dbo].[export_receipt_imeis] ([imei_id]);
GO

-- ============================================================================
-- PHẦN 7: VIEWS THỐNG KÊ TỔNG QUAN (DASHBOARD ADMIN) & SO SÁNH SẢN PHẨM
-- ============================================================================

CREATE VIEW [dbo].[v_dashboard_overview] AS
SELECT
    (SELECT COUNT(*) FROM [dbo].[users] WHERE [role] = N'customer') AS [total_customers],
    (SELECT COUNT(*) FROM [dbo].[products] WHERE [status] = N'active') AS [total_active_products],
    (SELECT COUNT(*) FROM [dbo].[orders]) AS [total_orders],
    (SELECT COUNT(*) FROM [dbo].[orders] WHERE [order_status] = N'pending') AS [pending_orders],
    (SELECT COALESCE(SUM([total_amount]), 0) FROM [dbo].[orders] WHERE [order_status] = N'delivered') AS [total_revenue],
    (SELECT COALESCE(SUM(([oi].[unit_price] - [oi].[unit_cost]) * [oi].[quantity]), 0)
     FROM [dbo].[order_items] [oi]
     INNER JOIN [dbo].[orders] [o] ON [o].[id] = [oi].[order_id]
     WHERE [o].[order_status] = N'delivered') AS [gross_profit],
    (SELECT COUNT(*) FROM [dbo].[product_imeis] WHERE [status] = N'in_stock') AS [total_imeis_in_stock];
GO

CREATE VIEW [dbo].[v_revenue_by_day] AS
SELECT
    CAST([o].[ordered_at] AS DATE) AS [order_date],
    COUNT(DISTINCT [o].[id]) AS [total_orders],
    COALESCE(SUM([o].[total_amount]), 0) AS [revenue],
    COALESCE(SUM([o].[discount_amount]), 0) AS [total_discount]
FROM [dbo].[orders] [o]
WHERE [o].[order_status] = N'delivered'
GROUP BY CAST([o].[ordered_at] AS DATE);
GO

CREATE VIEW [dbo].[v_top_selling_products] AS
SELECT
    [p].[id] AS [product_id],
    [p].[name] AS [product_name],
    [b].[name] AS [brand_name],
    [c].[name] AS [category_name],
    SUM([oi].[quantity]) AS [total_quantity_sold],
    SUM([oi].[line_total]) AS [total_revenue]
FROM [dbo].[order_items] [oi]
INNER JOIN [dbo].[orders] [o] ON [o].[id] = [oi].[order_id]
INNER JOIN [dbo].[product_variants] [pv] ON [pv].[id] = [oi].[variant_id]
INNER JOIN [dbo].[products] [p] ON [p].[id] = [pv].[product_id]
INNER JOIN [dbo].[brands] [b] ON [b].[id] = [p].[brand_id]
INNER JOIN [dbo].[categories] [c] ON [c].[id] = [p].[category_id]
WHERE [o].[order_status] = N'delivered'
GROUP BY [p].[id], [p].[name], [b].[name], [c].[name];
GO

CREATE VIEW [dbo].[v_low_stock_variants] AS
SELECT
    [pv].[id] AS [variant_id],
    [pv].[sku],
    [p].[name] AS [product_name],
    [pv].[variant_name],
    [pv].[stock_quantity],
    [pv].[status]
FROM [dbo].[product_variants] [pv]
INNER JOIN [dbo].[products] [p] ON [p].[id] = [pv].[product_id]
WHERE [pv].[stock_quantity] <= 5
  AND [pv].[status] <> N'inactive';
GO

CREATE VIEW [dbo].[v_product_comparison_matrix] AS
SELECT
    [pci].[comparison_id],
    [pci].[sort_order],
    [p].[id] AS [product_id],
    [p].[name] AS [product_name],
    [p].[slug] AS [product_slug],
    [b].[name] AS [brand_name],
    [c].[name] AS [category_name],
    [p].[warranty_months],
    [p].[avg_rating],
    [p].[review_count],
    COALESCE([pv].[id], [pv_def].[id]) AS [selected_variant_id],
    COALESCE([pv].[variant_name], [pv_def].[variant_name]) AS [selected_variant_name],
    COALESCE([pv].[color], [pv_def].[color]) AS [color],
    COALESCE([pv].[color_group], [pv_def].[color_group]) AS [color_group],
    COALESCE([pv].[ram], [pv_def].[ram]) AS [ram],
    COALESCE([pv].[ram_gb], [pv_def].[ram_gb]) AS [ram_gb],
    COALESCE([pv].[storage], [pv_def].[storage]) AS [storage],
    COALESCE([pv].[storage_gb], [pv_def].[storage_gb]) AS [storage_gb],
    COALESCE([pv].[original_price], [pv_def].[original_price]) AS [original_price],
    COALESCE([pv].[sale_price], [pv_def].[sale_price]) AS [sale_price],
    [sa].[id] AS [attribute_id],
    [sa].[group_name] AS [spec_group],
    [sa].[name] AS [spec_name],
    [sa].[unit] AS [spec_unit],
    [sa].[data_type] AS [spec_data_type],
    [ps].[spec_value],
    [ps].[numeric_value]
FROM [dbo].[product_comparison_items] [pci]
INNER JOIN [dbo].[products] [p] ON [p].[id] = [pci].[product_id]
INNER JOIN [dbo].[brands] [b] ON [b].[id] = [p].[brand_id]
INNER JOIN [dbo].[categories] [c] ON [c].[id] = [p].[category_id]
LEFT JOIN [dbo].[product_variants] [pv] ON [pv].[id] = [pci].[variant_id]
OUTER APPLY (
    SELECT TOP (1) [v].*
    FROM [dbo].[product_variants] [v]
    WHERE [v].[product_id] = [p].[id] AND [v].[status] = N'active'
    ORDER BY [v].[is_default] DESC, [v].[sale_price] ASC, [v].[id] ASC
) [pv_def]
LEFT JOIN [dbo].[product_specifications] [ps] ON [ps].[product_id] = [p].[id]
LEFT JOIN [dbo].[spec_attributes] [sa] ON [sa].[id] = [ps].[attribute_id];
GO

-- ============================================================================
-- PHẦN 8: DỮ LIỆU KHỞI TẠO CƠ BẢN (SEED DATA)
-- ============================================================================

INSERT INTO [dbo].[users] ([role], [full_name], [email], [phone], [password_hash], [status], [email_verified_at], [otp_login_enabled]) VALUES
(N'admin', N'Quản Trị Viên KTShop', N'admin@ktshop.local', N'0900000001', N'$2y$10$examplehashreplacewithrealbcryptadminpasswordhash00000', N'active', SYSDATETIME(), 1),
(N'customer', N'Khách Hàng KTShop', N'customer@ktshop.local', N'0900000002', N'$2y$10$examplehashreplacewithrealbcryptuserpasswordhash000000', N'active', SYSDATETIME(), 1);

INSERT INTO [dbo].[warehouses] ([code], [name], [address], [phone], [manager_id], [is_active]) VALUES
(N'KHO_CHINH', N'Kho Trung Tâm KTShop TP.HCM', N'Quận 1, TP. Hồ Chí Minh', N'02838000001', 1, 1);

INSERT INTO [dbo].[spec_attributes] ([group_name], [name], [unit], [data_type], [is_filterable], [sort_order]) VALUES
(N'Màn hình', N'Kích thước màn hình', N'inch', N'number', 1, 1),
(N'Màn hình', N'Tần số quét', N'Hz', N'number', 1, 2),
(N'Màn hình', N'Công nghệ màn hình', NULL, N'select', 1, 3),
(N'Hiệu năng', N'Chipset / CPU', NULL, N'select', 1, 4),
(N'Hiệu năng', N'Hệ điều hành', NULL, N'select', 1, 5),
(N'Camera', N'Camera sau', N'MP', N'number', 0, 6),
(N'Pin & Sạc', N'Dung lượng pin', N'mAh', N'number', 1, 7),
(N'Pin & Sạc', N'Công suất sạc nhanh', N'W', N'number', 1, 8);

INSERT INTO [dbo].[product_features] ([name], [slug], [feature_group], [sort_order], [is_active]) VALUES
(N'Chơi game / Cấu hình cao', N'choi-game-cau-hinh-cao', N'usage', 1, 1),
(N'Chụp ảnh & Quay phim đẹp', N'chup-anh-quay-phim-dep', N'usage', 2, 1),
(N'Pin trâu', N'pin-trau', N'usage', 3, 1),
(N'Mỏng nhẹ', N'mong-nhe', N'usage', 4, 1),
(N'Hỗ trợ 5G', N'ho-tro-5g', N'special', 5, 1),
(N'Kháng nước & bụi IP68', N'khang-nuoc-bui-ip68', N'special', 6, 1),
(N'NFC', N'nfc', N'special', 7, 1),
(N'Sạc không dây', N'sac-khong-day', N'special', 8, 1),
(N'Hỗ trợ eSIM', N'ho-tro-esim', N'special', 9, 1),
(N'Điện thoại gập', N'dien-thoai-gap', N'special', 10, 1);
GO
