<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create/edit a news category. The default language name is required, others are optional.
 */
class SaveNewsCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $defaultLocale = Language::defaultCode();
        $category = $this->route('category');

        return [
            "names.{$defaultLocale}" => ['required', 'string', 'max:255'],
            'names.*' => ['nullable', 'string', 'max:255'],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999', Rule::unique('categories', 'sort_order')->ignore($category instanceof Category ? $category->id : null)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['sort_order.unique' => __('admin/common.order_taken')];
    }
}
