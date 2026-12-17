<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DiaChiRequest extends FormRequest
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
            'province' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'street_address' => ['required', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'recipient_phone.required' => 'Vui lòng nhập số điện thoại.',
            'recipient_phone.regex' => 'Số điện thoại không hợp lệ.',
            'province.required' => 'Vui lòng nhập Tỉnh / Thành phố.',
            'district.required' => 'Vui lòng nhập Quận / Huyện.',
            'ward.required' => 'Vui lòng nhập Phường / Xã.',
            'street_address.required' => 'Vui lòng nhập số nhà, tên đường.',
        ];
    }
}
