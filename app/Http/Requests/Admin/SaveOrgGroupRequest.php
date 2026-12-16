<?php

namespace App\Http\Requests\Admin;

use App\Models\Language;
use App\Models\OrgGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Add or edit a committee (or rename the board / management group).
 */
class SaveOrgGroupRequest extends FormRequest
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
        $default = Language::defaultCode();
        $group = $this->route('group');
        // The order is shared by the groups of one section (the board and its committees, or the management team)
        $types = $this->route('section') === 'management' ? ['management'] : ['board', 'committee'];

        return [
            "names.{$default}" => ['required', 'string', 'max:255'],
            'names.*' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999', Rule::unique('org_groups', 'sort_order')->where(fn ($query) => $query->whereIn('type', $types))->ignore($group instanceof OrgGroup ? $group->id : null)],
            'is_active' => ['nullable', 'boolean'],
            'document' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remove_document' => ['nullable', 'boolean'],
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
