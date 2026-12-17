<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class XuatKhoImeiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->laQuanTri() ?? false;
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'export_type' => ['required', 'in:sale,warranty,return_supplier,transfer,damaged'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.order_item_id' => ['nullable', 'integer', 'exists:order_items,id'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.imei_ids' => ['required', 'array', 'min:1'],
            'items.*.imei_ids.*' => ['integer', 'exists:product_imeis,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'warehouse_id.required' => 'Vui lòng chọn kho xuất hàng.',
            'export_type.required' => 'Vui lòng chọn loại phiếu xuất kho.',
            'items.required' => 'Vui lòng chọn ít nhất 1 dòng biến thể cần xuất.',
            'items.*.imei_ids.required' => 'Vui lòng chọn mã IMEI xuất kho cho từng sản phẩm.',
        ];
    }
}
