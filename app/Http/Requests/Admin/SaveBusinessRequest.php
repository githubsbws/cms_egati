<?php

namespace App\Http\Requests\Admin;

use App\Models\Business;
use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBusinessRequest extends FormRequest
{
    public const MAX_FACTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $default = Language::active()->where('is_default', 'y')->value('code');
        $business = $this->route('business');

        return [
            // The slug is the page address: set once, when the business is created
            'slug' => $business ? ['prohibited'] : ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('businesses', 'slug')->withoutTrashed()],
            'theme' => ['required', Rule::in(Business::THEMES)],
            'code' => ['required', 'string', 'regex:/^[A-Za-z]{2,3}$/'],
            'short' => ['required', 'string', 'max:60'],
            'value' => ['required', 'string', 'max:20'],
            'source_url' => ['nullable', 'url:http,https', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('home_content.max_image_kb')],
            'is_active' => ['nullable', 'boolean'],
            "translations.{$default}.name" => ['required', 'string', 'max:255'],
            'translations.*.country' => ['nullable', 'string', 'max:255'],
            'translations.*.type' => ['nullable', 'string', 'max:255'],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
            'translations.*.unit' => ['nullable', 'string', 'max:255'],
            'translations.*.copy' => ['nullable', 'string', 'max:3000'],
            'translations.*.facts' => ['nullable', 'array', 'max:'.self::MAX_FACTS],
            'translations.*.facts.*.label' => ['nullable', 'string', 'max:120'],
            'translations.*.facts.*.value' => ['nullable', 'string', 'max:255'],
        ];
    }
}
