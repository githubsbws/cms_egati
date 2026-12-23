<?php

namespace App\Http\Requests\Admin;

use App\Helpers\PermissionHelper;
use App\Models\Language;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create/edit news. Access is already limited by the menu.permission:8 route middleware.
 * Only the default language must have a title; other languages are optional.
 */
class SaveNewsRequest extends FormRequest
{
    /**
     * Route middleware limits this to the news menu. Here: only an approver publishes, and news that is waiting
     * for approval can be changed by an approver only.
     */
    public function authorize(): bool
    {
        $approver = PermissionHelper::canApproveNews();
        $post = $this->route('post');

        if ($this->input('action') === 'publish' && ! $approver) {
            return false;
        }

        return ! ($post instanceof Post && $post->isPending() && ! $approver);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        $defaultLocale = Language::defaultCode();

        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            // The button pressed: save as draft, send for approval, or publish (approvers only)
            'action' => ['required', Rule::in(['draft', 'submit', 'publish'])],
            'content_type' => ['nullable', Rule::in(['text', 'pdf'])],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', ...$image],
            'remove_cover' => ['nullable', 'boolean'],
            'gallery' => ['nullable', 'array', 'max:30'],
            'gallery.*' => $image,
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'translations' => ['required', 'array'],
            "translations.{$defaultLocale}.title" => ['required', 'string', 'max:500'],
            'translations.*.title' => ['nullable', 'string', 'max:500'],
            'translations.*.slug' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'translations.*.excerpt' => ['nullable', 'string', 'max:1000'],
            'translations.*.content' => ['nullable', 'string', 'max:200000'],
            'translations.*.pdf' => ['nullable', 'file', 'mimes:pdf', 'max:'.config('home_content.max_news_pdf_kb')],
            'translations.*.remove_pdf' => ['nullable', 'boolean'],
            // A PDF article has no written text for the list card, so the default language needs its short description
            "translations.{$defaultLocale}.excerpt" => [Rule::requiredIf(fn () => $this->input('content_type') === 'pdf'), 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * A PDF article needs a PDF in the default language: uploaded now, or already saved and not removed.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('content_type') !== 'pdf') {
                return;
            }
            $default = Language::defaultCode();
            $post = $this->route('post');
            $saved = $post instanceof Post ? $post->translations()->where('locale', $default)->value('pdf_path') : null;

            if (! $this->hasFile("translations.{$default}.pdf") && ! ($saved && ! $this->boolean("translations.{$default}.remove_pdf"))) {
                $validator->errors()->add("translations.{$default}.pdf", __('admin/news.pdf_required'));
            }
        });
    }
}
