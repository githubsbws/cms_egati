<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\UploadHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBusinessRequest;
use App\Models\Business;
use App\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "Our business" (admin menu id 12): the businesses shown on /business, each with its own page.
 */
class BusinessController extends Controller
{
    public function index(): View
    {
        return view('admin.business.index', [
            'businesses' => Business::query()->ordered()->with('translations')->get(),
            'defaultLocale' => $this->defaultLocale(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Business(['is_active' => true, 'theme' => 'water']));
    }

    public function store(SaveBusinessRequest $request): RedirectResponse
    {
        DB::transaction(fn () => $this->save($request, new Business(['slug' => $request->validated('slug'), 'sort_order' => (int) Business::max('sort_order') + 1])));

        return redirect()->route('admin.business.index')->with('success', __('admin/business.saved'));
    }

    public function edit(Business $business): View
    {
        return $this->form($business->load('translations'));
    }

    public function update(SaveBusinessRequest $request, Business $business): RedirectResponse
    {
        DB::transaction(fn () => $this->save($request, $business));

        return redirect()->route('admin.business.index')->with('success', __('admin/business.saved'));
    }

    /**
     * Soft delete: removed from the website, the row and its image stay.
     */
    public function destroy(Business $business): RedirectResponse
    {
        $business->delete();
        $this->renumber();

        return redirect()->route('admin.business.index')->with('success', __('admin/business.deleted'));
    }

    public function toggle(Business $business): RedirectResponse
    {
        $business->update(['is_active' => ! $business->is_active]);

        return redirect()->route('admin.business.index')->with('success', __('admin/business.saved'));
    }

    /**
     * Swap with the neighbour above or below, then keep the order as 1..n.
     */
    public function move(Request $request, Business $business): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        $ids = Business::query()->ordered()->pluck('id')->all();
        $position = array_search($business->id, $ids, true);
        $target = $direction === 'up' ? $position - 1 : $position + 1;

        if ($position !== false && isset($ids[$target])) {
            [$ids[$position], $ids[$target]] = [$ids[$target], $ids[$position]];
            foreach ($ids as $index => $id) {
                Business::whereKey($id)->update(['sort_order' => $index + 1]);
            }
        }

        return redirect()->route('admin.business.index');
    }

    protected function defaultLocale(): ?string
    {
        return Language::active()->where('is_default', 'y')->value('code');
    }

    protected function form(Business $business): View
    {
        return view('admin.business.form', [
            'business' => $business,
            'languages' => Language::active()->orderBy('sort_order')->get(),
            'defaultLocale' => $this->defaultLocale(),
            'maxFacts' => SaveBusinessRequest::MAX_FACTS,
        ]);
    }

    protected function save(SaveBusinessRequest $request, Business $business): void
    {
        $data = $request->validated();
        $business->fill([
            'theme' => $data['theme'],
            'code' => strtoupper($data['code']),
            'short' => $this->text($data['short']),
            'value' => $this->text($data['value']),
            'source_url' => $data['source_url'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'updated_by' => $request->user()->id,
        ]);
        if ($request->hasFile('image')) {
            UploadHelper::delete($business->image_path);
            $business->image_path = UploadHelper::store($request->file('image'), 'business');
        }
        $business->save();

        foreach (Language::active()->pluck('code') as $locale) {
            $row = $data['translations'][$locale] ?? [];
            $name = $this->text($row['name'] ?? '');
            if ($name === '') {
                $business->translations()->where('locale', $locale)->delete();

                continue;
            }
            $facts = collect($row['facts'] ?? [])
                ->map(fn (array $fact): array => ['label' => $this->text($fact['label'] ?? ''), 'value' => $this->text($fact['value'] ?? '')])
                ->filter(fn (array $fact): bool => $fact['label'] !== '' && $fact['value'] !== '')
                ->values()->all();

            $business->translations()->updateOrCreate(['locale' => $locale], [
                'country' => $this->text($row['country'] ?? ''),
                'type' => $this->text($row['type'] ?? ''),
                'name' => $name,
                'unit' => $this->text($row['unit'] ?? ''),
                'copy' => trim(strip_tags((string) ($row['copy'] ?? ''))),
                'facts' => $facts,
            ]);
        }
    }

    protected function renumber(): void
    {
        foreach (Business::query()->ordered()->pluck('id') as $index => $id) {
            Business::whereKey($id)->update(['sort_order' => $index + 1]);
        }
    }

    private function text(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $value)));
    }
}
