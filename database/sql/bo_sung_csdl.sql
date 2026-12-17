-- ============================================================================
-- FILE: database/sql/bo_sung_csdl.sql
-- BỔ SUNG BẢNG PHỤ TRỢ GIAO DIỆN QUẢNG CÁO CHUẨN THẾ GIỚI DI ĐỘNG
-- Chạy an toàn sau ktshop_v2_sqlserver.sql (không sửa đổi 33 bảng, 5 Views, 1 Trigger gốc)
-- ============================================================================

USE [ktshop_db];
GO

IF OBJECT_ID(N'[dbo].[banners]', N'U') IS NULL
BEGIN
    CREATE TABLE [dbo].[banners] (
        [id]         BIGINT IDENTITY(1,1) NOT NULL,
        [title]      NVARCHAR(200) NOT NULL,
        [subtitle]   NVARCHAR(300) NULL,
        [image_url]  NVARCHAR(255) NOT NULL,
        [link_url]   NVARCHAR(255) NULL,
        [position]   NVARCHAR(30) NOT NULL CONSTRAINT [df_banners_position] DEFAULT N'hero_slider',
        [badge_text] NVARCHAR(60) NULL,
        [bg_color]   NVARCHAR(20) NULL,
        [sort_order] INT NOT NULL CONSTRAINT [df_banners_sort] DEFAULT 0,
        [is_active]  BIT NOT NULL CONSTRAINT [df_banners_active] DEFAULT 1,
        [start_at]   DATETIME2 NULL,
        [end_at]     DATETIME2 NULL,
        [created_at] DATETIME2 NOT NULL CONSTRAINT [df_banners_created] DEFAULT SYSDATETIME(),
        [updated_at] DATETIME2 NOT NULL CONSTRAINT [df_banners_updated] DEFAULT SYSDATETIME(),
        CONSTRAINT [pk_banners] PRIMARY KEY CLUSTERED ([id]),
        CONSTRAINT [chk_banners_position] CHECK ([position] IN (N'hero_slider', N'hero_side', N'promo_strip', N'category_banner'))
    );

    CREATE INDEX [idx_banners_pos_active_sort]
        ON [dbo].[banners] ([position], [is_active], [sort_order]);
END
GO

-- ============================================================================
-- BỔ SUNG ĐĂNG NHẬP GOOGLE OAUTH, OTP XÁC THỰC MUA SẮM & EMAIL BẢO HÀNH IMEI
-- Idempotent 100% — chạy lại nhiều lần không lỗi, giữ nguyên 33 bảng gốc
-- ============================================================================

-- 1. Cột google_id trên bảng users (giữ nguyên password_hash NOT NULL)
IF COL_LENGTH(N'dbo.users', N'google_id') IS NULL
BEGIN
    ALTER TABLE [dbo].[users]
        ADD [google_id] NVARCHAR(100) NULL;
END
GO

IF NOT EXISTS (
    SELECT 1
    FROM sys.indexes
    WHERE name = N'uq_users_google_id'
      AND object_id = OBJECT_ID(N'[dbo].[users]')
)
BEGIN
    CREATE UNIQUE NONCLUSTERED INDEX [uq_users_google_id]
        ON [dbo].[users]([google_id])
        WHERE [google_id] IS NOT NULL;
END
GO

-- 2. Mở rộng ràng buộc chk_otp_purpose trên email_otp_verifications
IF EXISTS (
    SELECT 1
    FROM sys.check_constraints
    WHERE name = N'chk_otp_purpose'
      AND parent_object_id = OBJECT_ID(N'[dbo].[email_otp_verifications]')
)
BEGIN
    ALTER TABLE [dbo].[email_otp_verifications]
        DROP CONSTRAINT [chk_otp_purpose];
END
GO

ALTER TABLE [dbo].[email_otp_verifications]
    ADD CONSTRAINT [chk_otp_purpose]
    CHECK ([purpose] IN (N'register', N'login', N'reset_password', N'checkout', N'change_email'));
GO

-- 3. Mở rộng ràng buộc chk_email_notif_type trên email_notifications
IF EXISTS (
    SELECT 1
    FROM sys.check_constraints
    WHERE name = N'chk_email_notif_type'
      AND parent_object_id = OBJECT_ID(N'[dbo].[email_notifications]')
)
BEGIN
    ALTER TABLE [dbo].[email_notifications]
        DROP CONSTRAINT [chk_email_notif_type];
END
GO

ALTER TABLE [dbo].[email_notifications]
    ADD CONSTRAINT [chk_email_notif_type]
    CHECK ([template_type] IN (
        N'otp_register',
        N'otp_login',
        N'otp_reset_password',
        N'otp_checkout',
        N'otp_change_email',
        N'order_confirmed',
        N'order_paid',
        N'order_status',
        N'order_warranty'
    ));
GO
