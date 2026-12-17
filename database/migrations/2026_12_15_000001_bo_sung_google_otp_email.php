<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Bổ sung google_id (filtered unique index), mở rộng chk_otp_purpose & chk_email_notif_type trên SQL Server.
     * Thiết kế idempotent: chạy lại nhiều lần không gây lỗi.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            // Schema MySQL (ktshop_v2_mysql.sql) đã bao gồm sẵn google_id, chk_otp_purpose và chk_email_notif_type
            return;
        }
        // 1. Thêm cột google_id cho bảng users (giữ nguyên password_hash NOT NULL)
        DB::statement(<<<'SQL'
IF COL_LENGTH(N'dbo.users', N'google_id') IS NULL
BEGIN
    ALTER TABLE [dbo].[users]
        ADD [google_id] NVARCHAR(100) NULL;
END
SQL);

        // 2. Tạo filtered unique index uq_users_google_id ở batch riêng để SQL Server nhận diện cột mới
        DB::statement(<<<'SQL'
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
SQL);

        // 3. Cập nhật chk_otp_purpose trên bảng email_otp_verifications
        DB::statement(<<<'SQL'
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
SQL);

        DB::statement(<<<'SQL'
ALTER TABLE [dbo].[email_otp_verifications]
    ADD CONSTRAINT [chk_otp_purpose]
    CHECK ([purpose] IN (N'register', N'login', N'reset_password', N'checkout', N'change_email'));
SQL);

        // 4. Cập nhật chk_email_notif_type trên bảng email_notifications
        DB::statement(<<<'SQL'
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
SQL);

        DB::statement(<<<'SQL'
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
SQL);
    }

    /**
     * Hoàn tác an toàn migration bổ sung Google OAuth, OTP checkout & Email bảo hành.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            return;
        }
        DB::statement(<<<'SQL'
IF EXISTS (
    SELECT 1
    FROM sys.indexes
    WHERE name = N'uq_users_google_id'
      AND object_id = OBJECT_ID(N'[dbo].[users]')
)
BEGIN
    DROP INDEX [uq_users_google_id] ON [dbo].[users];
END
SQL);

        DB::statement(<<<'SQL'
IF COL_LENGTH(N'dbo.users', N'google_id') IS NOT NULL
BEGIN
    ALTER TABLE [dbo].[users]
        DROP COLUMN [google_id];
END
SQL);
    }
};
