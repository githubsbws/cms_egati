<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\RatingAgency;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Credit rating companies offered in the credit rating documents (M10-04).
 * A company that has documents cannot be deleted, and renaming it renames it on its documents too.
 */
class RatingAgencyController extends Controller
{
    public function index(): View
    {
        return view('admin.documents.agencies', [
            'items' => RatingAgency::query()->ordered()->get()
                ->each(fn (RatingAgency $agency) => $agency->setAttribute('documents_count', Publication::withTrashed()->where('type', 'credit')->where('agency', $agency->name)->count())),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        RatingAgency::create([
            'name' => $data['name'],
            'is_international' => $request->boolean('is_international'),
            'sort_order' => (int) RatingAgency::max('sort_order') + 1,
        ]);

        return redirect()->route('admin.documents.agencies.index')->with('success', __('admin/documents.saved'));
    }

    public function update(Request $request, RatingAgency $agency): RedirectResponse
    {
        $data = $this->validated($request, $agency);

        DB::transaction(function () use ($agency, $data, $request): void {
            $oldName = $agency->name;
            $agency->update(['name' => $data['name'], 'is_international' => $request->boolean('is_international')]);
            if ($oldName !== $data['name']) {
                Publication::withTrashed()->where('type', 'credit')->where('agency', $oldName)->update(['agency' => $data['name']]);
            }
        });

        return redirect()->route('admin.documents.agencies.index')->with('success', __('admin/documents.saved'));
    }

    public function destroy(RatingAgency $agency): RedirectResponse
    {
        if (Publication::withTrashed()->where('type', 'credit')->where('agency', $agency->name)->exists()) {
            return redirect()->route('admin.documents.agencies.index')->withErrors(__('admin/documents.agency_in_use'));
        }
        $agency->delete();

        return redirect()->route('admin.documents.agencies.index')->with('success', __('admin/documents.deleted'));
    }

    /**
     * @return array{name: string}
     */
    private function validated(Request $request, ?RatingAgency $agency = null): array
    {
        $request->merge(['name' => trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $request->input('name'))))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('rating_agencies', 'name')->ignore($agency?->id)],
        ]);
    }
}
