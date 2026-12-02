<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\UploadHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveEventBannerRequest;
use App\Models\EventBanner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Event banner (admin menu id 5, Settings): the announcement image of the home page and when it is shown.
 */
class EventBannerController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.event-banner', ['banner' => EventBanner::query()->latest('id')->first() ?? new EventBanner]);
    }

    public function update(SaveEventBannerRequest $request): RedirectResponse
    {
        $banner = EventBanner::query()->latest('id')->first() ?? new EventBanner;

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            UploadHelper::delete($banner->image_path);
            $banner->image_path = $request->hasFile('image') ? UploadHelper::store($request->file('image'), 'event-banner') : null;
        }
        $banner->show_from = $request->showFrom();
        $banner->show_until = $request->showUntil();
        $banner->updated_by = $request->user()->id;
        $banner->save();

        return redirect()->route('admin.settings.event_banner.edit')->with('success', __('admin/event_banner.saved'));
    }
}
