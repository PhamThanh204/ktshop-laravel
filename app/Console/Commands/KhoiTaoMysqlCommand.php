<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class KhoiTaoMysqlCommand extends Command
{
    protected $signature = 'ktshop:khoi-tao-mysql {--force-seed : Chạy lại DatabaseSeeder kể cả khi đã có sản phẩm}';

    protected $description = 'Khởi tạo schema MySQL (37 bảng, 5 Views, 2 Triggers) và nạp dữ liệu mẫu KT Shop nếu CSDL trống';

    public function handle(): int
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->warn("Kết nối hiện tại là [{$driver}], không phải MySQL/MariaDB. Bỏ qua.");

            return self::SUCCESS;
        }

        $sqlPath = database_path('sql/ktshop_v2_mysql.sql');
        if (! is_file($sqlPath)) {
            $this->error("Không tìm thấy tệp schema: {$sqlPath}");

            return self::FAILURE;
        }

        $this->info('Đang áp dụng schema MySQL (idempotent)...');
        $raw = (string) file_get_contents($sqlPath);
        $statements = $this->tachCauLenhSql($raw);

        $soBangView = 0;
        $soTriggerBoQua = 0;

        foreach ($statements as $stmt) {
            $laTrigger = (bool) preg_match('/^\s*(CREATE|DROP)\s+TRIGGER\b/i', $stmt);
            try {
                DB::unprepared($stmt);
                $soBangView++;
            } catch (Throwable $e) {
                if ($laTrigger) {
                    $soTriggerBoQua++;
                    $this->warn('Bỏ qua Trigger (máy chủ MySQL giới hạn quyền TRIGGER, đã có kiểm tra tại PHP): '.$e->getMessage());

                    continue;
                }
                $this->error('Lỗi thực thi SQL: '.$e->getMessage());

                return self::FAILURE;
            }
        }

        $this->info("Đã thực thi {$soBangView} câu lệnh SQL thành công"
            .($soTriggerBoQua > 0 ? " (bỏ qua {$soTriggerBoQua} trigger do giới hạn quyền)." : '.'));

        $daCoDuLieu = Schema::hasTable('products') && DB::table('products')->count() > 0;
        if (! $daCoDuLieu || (bool) $this->option('force-seed')) {
            $this->info('Đang nạp dữ liệu mẫu KT Shop (DatabaseSeeder)...');
            Artisan::call('db:seed', ['--force' => true], $this->getOutput());
            $this->info('Hoàn tất nạp dữ liệu mẫu.');
        } else {
            $this->info('CSDL đã có dữ liệu sản phẩm, bỏ qua bước seed (dùng --force-seed để chạy lại).');
        }

        return self::SUCCESS;
    }

    /**
     * Tách tệp SQL có hỗ trợ lệnh DELIMITER (dùng cho CREATE TRIGGER MySQL).
     *
     * @return list<string>
     */
    private function tachCauLenhSql(string $sql): array
    {
        $sql = str_replace(["\r\n", "\r"], "\n", $sql);
        $lines = explode("\n", $sql);
        $delimiter = ';';
        $buffer = '';
        $statements = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }

            if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $m)) {
                $delimiter = $m[1];

                continue;
            }

            $buffer .= $line."\n";
            if (str_ends_with(rtrim($buffer), $delimiter)) {
                $stmt = trim(substr(rtrim($buffer), 0, -strlen($delimiter)));
                if ($stmt !== '') {
                    $statements[] = $stmt;
                }
                $buffer = '';
            }
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }
}
