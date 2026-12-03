<?php

namespace App\Http\Requests\Admin;

use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;

class SaveHomeAgencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Logos are raster images only. SVG is not accepted: it is served from the site's own domain and can carry
     * script, and a pattern check cannot catch every way to hide it.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $default = Language::active()->where('is_default', 'y')->value('code');

        return [
            "translations.{$default}.name" => ['required', 'string', 'max:255'],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
            'url' => ['required', 'url:http,https', 'max:500'],
            'logo' => [
                $this->route('agency') ? 'nullable' : 'required',
                'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('home_content.max_logo_kb'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
