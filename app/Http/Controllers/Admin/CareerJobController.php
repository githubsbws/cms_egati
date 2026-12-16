<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Audit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCareerJobRequest;
use App\Models\CareerCategory;
use App\Models\CareerDocumentDownload;
use App\Models\CareerJob;
use App\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Recruitment notices (admin menu id 14). Documents are added on the edit page.
 */
class CareerJobController extends Controller
{
    /**
     * The list can be filtered like the procurement lists: by a word in the title, department or web address of the position
     * (any language), by the year applications open, the job type, the status shown on the website and whether it is shown at all.
     * The status follows the dates and the stage (see CareerJob::status), so it is checked on the loaded rows.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:2000,2200'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:open,upcoming,closed,assessment,results'],
            'display' => ['nullable', 'in:shown,hidden'],
        ]);

        $jobs = CareerJob::query()
            ->with(['translations', 'category'])
            ->withCount(['documents', 'downloads'])
            ->when($filters['year'] ?? null, fn ($query, $year) => $query->whereYear('start_on', $year))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['display'] ?? null, fn ($query, $display) => $query->where('is_published', $display === 'shown'))
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($match) => $match
                    ->where('slug', 'ILIKE', $like)
                    ->orWhereHas('translations', fn ($translation) => $translation->where('title', 'ILIKE', $like)->orWhere('department', 'ILIKE', $like)));
            })
            ->orderByDesc('updated_on')
            ->orderByDesc('id')
            ->get()
            ->when($filters['status'] ?? null, fn ($jobs, string $status) => $jobs->filter(fn (CareerJob $job): bool => $job->status() === $status)->values());

        return view('admin.careers.jobs', [
            'jobs' => $jobs,
            'years' => CareerJob::query()->selectRaw('extract(year from start_on)::int as year')->distinct()->orderByDesc('year')->pluck('year'),
            'categories' => CareerCategory::query()->orderBy('sort_order')->orderBy('id')->get(),
            'defaultLocale' => Language::defaultCode(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new CareerJob(['vacancies' => 1, 'stage' => 'application', 'is_published' => true, 'start_on' => today(), 'deadline_on' => today()->addMonth(), 'updated_on' => today()]));
    }

    public function store(SaveCareerJobRequest $request): RedirectResponse
    {
        $job = DB::transaction(fn () => $this->save($request, new CareerJob));

        return redirect()->route('admin.careers.jobs.edit', $job)->with('success', __('admin/careers.saved'));
    }

    public function edit(CareerJob $job): View
    {
        return $this->form($job->load(['translations', 'documents' => fn ($query) => $query->withCount('downloads')]));
    }

    /**
     * Set the count of every file of the position back to 0 (the counted openings are deleted, so they also leave the report).
     */
    public function resetDownloads(CareerJob $job): RedirectResponse
    {
        $count = $job->downloads()->count();
        CareerDocumentDownload::whereIn('document_id', $job->documents()->reorder()->select('id'))->delete();
        Audit::log('reset', 'careers', (string) $job->slug.' ('.$count.')', $job);

        return redirect()->to(route('admin.careers.jobs.edit', $job).'#documents')->with('success', __('admin/careers.downloads_reset'));
    }

    public function update(SaveCareerJobRequest $request, CareerJob $job): RedirectResponse
    {
        DB::transaction(fn () => $this->save($request, $job));

        return redirect()->route('admin.careers.jobs.edit', $job)->with('success', __('admin/careers.saved'));
    }

    public function destroy(CareerJob $job): RedirectResponse
    {
        $job->delete();

        return redirect()->route('admin.careers.jobs.index')->with('success', __('admin/careers.deleted'));
    }

    protected function form(CareerJob $job): View
    {
        return view('admin.careers.job-form', [
            'job' => $job,
            'languages' => Language::active()->orderBy('sort_order')->get(),
            'defaultLocale' => Language::defaultCode(),
            'categories' => CareerCategory::query()->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $job->category_id))->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    protected function save(SaveCareerJobRequest $request, CareerJob $job): CareerJob
    {
        $data = $request->validated();
        $defaultLocale = Language::defaultCode();
        $job->fill([
            'category_id' => $data['category_id'],
            'vacancies' => $data['vacancies'],
            'start_on' => $data['start_on'],
            'deadline_on' => $data['deadline_on'],
            'updated_on' => $data['updated_on'],
            'stage' => $data['stage'],
            'is_published' => $request->boolean('is_published'),
            'updated_by' => Auth::id(),
        ]);
        if (! $job->exists) {
            $job->slug = $this->newSlug((string) ($data['translations']['en']['title'] ?? $data['translations'][$defaultLocale]['title'] ?? ''));
        }
        $job->save();

        foreach (Language::active()->pluck('code') as $locale) {
            $row = $data['translations'][$locale] ?? [];
            $title = trim(strip_tags((string) ($row['title'] ?? '')));
            if ($title === '') {
                $job->translations()->where('locale', $locale)->delete();

                continue;
            }
            $qualifications = collect(preg_split('/\R/u', (string) ($row['qualifications'] ?? '')) ?: [])
                ->map(fn ($line) => trim(strip_tags($line)))->filter()->values()->all();
            $job->translations()->updateOrCreate(['locale' => $locale], [
                'title' => $title,
                'department' => trim(strip_tags((string) ($row['department'] ?? ''))) ?: null,
                'qualifications' => $qualifications,
            ]);
        }

        return $job;
    }

    /**
     * A readable, unique address part such as "senior-legal-officer-ab12".
     */
    protected function newSlug(string $title): string
    {
        $base = Str::slug(Str::limit($title, 60, '')) ?: 'position';

        do {
            $slug = $base.'-'.Str::lower(Str::random(4));
        } while (CareerJob::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
