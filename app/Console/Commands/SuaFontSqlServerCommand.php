<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CacheService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SuaFontSqlServerCommand extends Command
{
    protected $signature = 'ktshop:sua-font-sqlserver';

    protected $description = 'Quét và sửa triệt để lỗi font UTF-8/Mojibake Tiếng Việt trong cơ sở dữ liệu SQL Server (đặc biệt bảng spec_attributes).';

    public function handle(CacheService $cacheService): int
    {
        $banDoSua = [
            'MÃ n hÃ¬nh' => 'Màn hình',
            'KÃ­ch thÆ°á»›c mÃ n hÃ¬nh' => 'Kích thước màn hình',
            'Táº§n sá»‘ quÃ©t' => 'Tần số quét',
            'CÃ´ng nghá»‡ mÃ n hÃ¬nh' => 'Công nghệ màn hình',
            'Hiá»‡u nÄƒng' => 'Hiệu năng',
            'Há»‡ Ä‘iá» u hÃ nh' => 'Hệ điều hành',
            'Pin & Sáº¡c' => 'Pin & Sạc',
            'Dung lÆ°á»£ng pin' => 'Dung lượng pin',
            'CÃ´ng suáº¥t sáº¡c nhanh' => 'Công suất sạc nhanh',
        ];

        $daXoaTrung = 0;
        $daSuaTrucTiep = 0;

        DB::transaction(function () use ($banDoSua, &$daXoaTrung, &$daSuaTrucTiep): void {
            $allAttrs = DB::table('spec_attributes')->orderBy('id')->get();
            foreach ($allAttrs as $attr) {
                $group = (string) $attr->group_name;
                $name = (string) $attr->name;
                $laMojibake = preg_match('/Ã[\x80-\xBF]|Â[\x80-\xBF]|Ä[\x80-\xBF]|á»|áº|Æ°|Æ¡|Ä‘/u', $group.' '.$name) === 1;

                if (! $laMojibake) {
                    continue;
                }

                // Khôi phục chuỗi UTF-8 sạch (chuyển từ Windows-1252/Latin1 mojibake hoặc dùng bảng ánh xạ chuẩn)
                $groupClean = $banDoSua[$group] ?? $this->khoiPhucUtf8($group);
                $nameClean = $banDoSua[$name] ?? $this->khoiPhucUtf8($name);

                // Kiểm tra xem đã có bản ghi chuẩn Tiếng Việt trùng (group_name, name) chưa
                $banChuan = DB::table('spec_attributes')
                    ->where('id', '!=', $attr->id)
                    ->where('group_name', $groupClean)
                    ->where('name', $nameClean)
                    ->first();

                if ($banChuan !== null) {
                    // Chuyển mọi product_specifications còn trỏ sang bản ghi lỗi về bản chuẩn trước khi xóa
                    $specs = DB::table('product_specifications')->where('attribute_id', $attr->id)->get();
                    foreach ($specs as $sp) {
                        $daTonTai = DB::table('product_specifications')
                            ->where('product_id', $sp->product_id)
                            ->where('attribute_id', $banChuan->id)
                            ->exists();
                        if ($daTonTai) {
                            DB::table('product_specifications')->where('id', $sp->id)->delete();
                        } else {
                            DB::table('product_specifications')->where('id', $sp->id)->update(['attribute_id' => $banChuan->id]);
                        }
                    }
                    DB::table('spec_attributes')->where('id', $attr->id)->delete();
                    $daXoaTrung++;
                } else {
                    DB::table('spec_attributes')
                        ->where('id', $attr->id)
                        ->update([
                            'group_name' => $groupClean,
                            'name' => $nameClean,
                        ]);
                    $daSuaTrucTiep++;
                }
            }
        });

        $cacheService->xoaTatCaCache();

        $this->info("Hoàn tất sửa lỗi font SQL Server: đã gộp/xóa {$daXoaTrung} bản ghi mojibake trùng, cập nhật trực tiếp {$daSuaTrucTiep} bản ghi.");

        return self::SUCCESS;
    }

    private function khoiPhucUtf8(string $chuoi): string
    {
        $converted = @mb_convert_encoding($chuoi, 'Windows-1252', 'UTF-8');
        if (is_string($converted) && mb_check_encoding($converted, 'UTF-8')) {
            return $converted;
        }

        return $chuoi;
    }
}
