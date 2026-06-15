<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 列表查询参数校验(过滤/排序/分页)。Scramble 据此生成文档。
     * Query param validation for filtering/sorting/pagination. Scramble uses this for docs.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'price_min' => ['sometimes', 'numeric', 'min:0'],
            // 仅当同时传了 price_min 才校验大小关系 / only enforce when price_min is present
            'price_max' => ['sometimes', 'numeric', 'min:0', Rule::when($this->filled('price_min'), ['gte:price_min'])],
            'in_stock' => ['sometimes', 'boolean'],
            'low_stock' => ['sometimes', 'integer', 'min:0'],
            'active' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:255'],
            'sort_by' => ['sometimes', 'string', Rule::in(['name', 'price', 'stock_quantity', 'created_at'])],
            'sort_dir' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
