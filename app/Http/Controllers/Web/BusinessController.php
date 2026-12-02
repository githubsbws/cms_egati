<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Language;
use Illuminate\Contracts\View\View;

/**
 * Our business: the list of EGATi's international businesses and one page for each (managed in the back office, menu 12).
 */
class BusinessController extends Controller
{
    public function index(): View
    {
        $businesses = Business::active()->ordered()->with('translations')->get();

        return view('web.business.index', [
            'businesses' => $businesses,
            'themes' => $businesses->pluck('theme')->unique()->values(),
            'defaultLocale' => $this->defaultLocale(),
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $business = Business::active()->with('translations')->where('slug', $slug)->firstOrFail();

        return view('web.business.show', [
            'business' => $business,
            'others' => Business::active()->ordered()->with('translations')->whereKeyNot($business->id)->get(),
            'defaultLocale' => $this->defaultLocale(),
        ]);
    }

    private function defaultLocale(): ?string
    {
        return Language::active()->where('is_default', 'y')->value('code');
    }
}
