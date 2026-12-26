<?php

namespace App\Http\Requests\Admin;

use App\Models\EventBanner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class SaveEventBannerRequest extends FormRequest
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
        $format = 'Y-m-d\TH:i';

        $image = fn (string $limit): array => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config("home_content.{$limit}")];

        return [
            // The background image (up to 10 MB, it is a big full-screen picture) and the image in the middle of the screen (up to 5 MB)
            'image' => $image('max_banner_background_kb'),
            'remove_image' => ['nullable', 'boolean'],
            'center_image' => $image('max_image_kb'),
            'remove_center_image' => ['nullable', 'boolean'],
            'show_from' => ['nullable', "date_format:{$format}"],
            'show_until' => ['nullable', "date_format:{$format}", 'after:show_from'],
        ];
    }

    /**
     * The end must be after the start, in Thai time; the rule above compares the typed values.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['show_until.after' => __('admin/event_banner.until_after')];
    }

    public function showFrom(): ?Carbon
    {
        return EventBanner::fromInput($this->validated('show_from'));
    }

    public function showUntil(): ?Carbon
    {
        return EventBanner::fromInput($this->validated('show_until'));
    }
}
