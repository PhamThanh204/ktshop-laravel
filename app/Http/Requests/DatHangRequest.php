<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DatHangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:150'],
            'recipient_phone' => ['required', 'string', 'regex:/^(0|\+84)[0-9]{8,11}$/'],
            'shipping_address' => ['required', 'string', 'min:10', 'max:500'],
            'payment_method' => ['required', 'in:cod,payos,bank_transfer'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_name.required' => 'Vui lòng nhập họ tên người nhận hàng.',
            'recipient_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'recipient_phone.regex' => 'Số điện thoại không đúng định dạng Việt Nam (VD: 0901234567).',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng đầy đủ.',
            'shipping_address.min' => 'Địa chỉ giao hàng quá ngắn, vui lòng ghi rõ số nhà/đường/phường/quận.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        ];
    }
}
