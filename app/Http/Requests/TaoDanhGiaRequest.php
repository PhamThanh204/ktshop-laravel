<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaoDanhGiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:150'],
            'comment' => ['required', 'string', 'min:5', 'max:2000'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Thiếu thông tin sản phẩm cần đánh giá.',
            'rating.required' => 'Vui lòng chọn số sao đánh giá (1 đến 5 sao).',
            'rating.min' => 'Số sao tối thiểu là 1.',
            'rating.max' => 'Số sao tối đa là 5.',
            'comment.required' => 'Vui lòng nhập nội dung cảm nhận của bạn.',
            'comment.min' => 'Nội dung đánh giá tối thiểu 5 ký tự.',
        ];
    }
}
