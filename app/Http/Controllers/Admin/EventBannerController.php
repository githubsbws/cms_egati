<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\UploadHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveEventBannerRequest;
use App\Models\EventBanner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Event banner (admin menu id 2, Homepage): the announcement of the home page (a background image and a centered
 * image) and when it is shown.
 */
class EventBannerController extends Controller
{
    public function edit(): View
    {
        return view('admin.content.event-banner', ['banner' => EventBanner::query()->latest('id')->first() ?? new EventBanner]);
    }

    public function update(SaveEventBannerRequest $request): RedirectResponse
    {
        $banner = EventBanner::query()->latest('id')->first() ?? new EventBanner;

        // Two images: the background (image_path) and the one in the middle of the screen. Each is replaced or removed on its own.
        foreach (['image' => 'image_path', 'center_image' => 'center_image_path'] as $input => $column) {
            if ($request->hasFile($input) || $request->boolean("remove_{$input}")) {
                UploadHelper::delete($banner->{$column});
                $banner->{$column} = $request->hasFile($input) ? UploadHelper::store($request->file($input), 'event-banner') : null;
            }
        }
        $banner->show_from = $request->showFrom();
        $banner->show_until = $request->showUntil();
        $banner->updated_by = $request->user()->id;
        $banner->save();

        return redirect()->route('admin.content.event_banner.edit')->with('success', __('admin/event_banner.saved'));
    }
}
