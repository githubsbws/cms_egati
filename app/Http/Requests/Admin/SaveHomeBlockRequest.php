<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Saves every block of one home section (hero, story, presentation). The blocks and their fields come from config/home_content.php.
 */
class SaveHomeBlockRequest extends FormRequest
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
        $section = config('home_content.sections.'.$this->route('section')) ?? abort(404);
        $rules = [];

        foreach ($section['blocks'] as $code => $block) {
            if (isset($block['video'])) {
                $rules["blocks.{$code}.video"] = ['nullable', 'file', 'mimes:mp4,webm', 'max:'.config('home_content.max_video_kb')];
            }
            if (isset($block['poster'])) {
                $rules["blocks.{$code}.poster"] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('home_content.max_image_kb')];
            }

            foreach ($block['texts'] as $field => $meta) {
                if (($meta['admin'] ?? true) === false) {
                    continue;
                }
                $rules["blocks.{$code}.texts.*.{$field}"] = ['nullable', 'string', 'max:'.($meta['max'] ?? (($meta['long'] ?? false) ? 2000 : 255))];
            }
            foreach (array_keys($block['files'] ?? []) as $field) {
                $rules["blocks.{$code}.files.*.{$field}"] = ['nullable', 'file', 'mimes:pdf', 'max:'.config('home_content.max_pdf_kb')];
                $rules["blocks.{$code}.remove_files.*.{$field}"] = ['nullable', 'boolean'];
            }
            foreach ($block['plain'] ?? [] as $field => $meta) {
                if (($meta['admin'] ?? true) === false) {
                    continue;
                }
                $rules["blocks.{$code}.plain.{$field}"] = match ($meta['type']) {
                    'duration' => ['nullable', 'regex:/^(\d{1,2}:)?[0-5]?\d:[0-5]\d$/'],
                    'phone' => ['nullable', 'regex:/^[0-9+\-\s().,#]{5,30}$/'],
                    'email' => ['nullable', 'email:rfc', 'max:200'],
                    'toggle' => ['nullable', 'in:0,1'],
                    'code' => ['nullable', 'regex:/^[A-Za-z0-9_\-]{10,100}$/'],
                    default => ['nullable', 'string', 'max:500', 'regex:#^(https?://\S+|/?[A-Za-z0-9][A-Za-z0-9/_\-.\#?=&]*)$#'],
                };
            }
        }

        return $rules;
    }
}
