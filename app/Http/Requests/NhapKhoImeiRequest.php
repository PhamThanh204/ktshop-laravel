<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NhapKhoImeiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->laQuanTri() ?? false;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.imeis' => ['required'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Vui lòng chọn nhà cung cấp.',
            'warehouse_id.required' => 'Vui lòng chọn kho nhập hàng.',
            'items.required' => 'Vui lòng thêm ít nhất 1 dòng sản phẩm nhập kho.',
            'items.*.variant_id.required' => 'Vui lòng chọn biến thể sản phẩm.',
            'items.*.unit_cost.required' => 'Vui lòng nhập giá vốn đơn vị.',
            'items.*.imeis.required' => 'Vui lòng dán hoặc nhập danh sách mã IMEI.',
        ];
    }
}
