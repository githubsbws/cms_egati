<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ProcurementReport;
use App\Helpers\UploadHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProcurementRecordRequest;
use App\Models\ProcurementAgency;
use App\Models\ProcurementAttachment;
use App\Models\ProcurementMethod;
use App\Models\ProcurementRecord;
use App\Models\ProcurementVendor;
use App\Models\ProcurementWorkType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Procurement records of one type (plan, price, notice, winner_in, winner_out). The type comes from the route,
 * so one controller serves the five menu pages.
 */
class ProcurementRecordController extends Controller
{
    public function index(Request $request, string $type): View
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'agency' => ['nullable', 'integer'],
            'method' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:published,draft'],
        ]);

        $records = ProcurementRecord::query()
            ->where('type', $type)
            ->visibleTo($request->user())
            ->with(['agency', 'method', 'workType', 'vendor', 'attachments'])
            ->when($filters['year'] ?? null, fn ($query, $year) => $query->where('fiscal_year', $year))
            ->when($filters['agency'] ?? null, fn ($query, $id) => $query->where('agency_id', $id))
            ->when($filters['method'] ?? null, fn ($query, $id) => $query->where('method_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('title', 'ilike', $like)
                    ->orWhere('reference_no', 'ilike', $like)
                    ->orWhereHas('vendor', fn ($v) => $v->where('name', 'ilike', $like)));
            })
            ->orderByDesc('fiscal_year')
            ->orderByDesc('published_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.procurement.records.index', [
            'type' => $type,
            'records' => $records,
            'years' => ProcurementRecord::where('type', $type)->visibleTo($request->user())->distinct()->orderByDesc('fiscal_year')->pluck('fiscal_year'),
            'agencies' => ProcurementAgency::orderBy('name')->get(),
            'methods' => ProcurementMethod::orderBy('name')->get(),
            'fields' => ProcurementRecord::FIELDS[$type],
            'exportKind' => ProcurementReport::kindOf($type),
            'exportYears' => ProcurementReport::kindOf($type) ? ProcurementReport::years(ProcurementReport::kindOf($type), $request->user()) : collect(),
        ]);
    }

    public function create(string $type): View
    {
        $record = new ProcurementRecord(['type' => $type, 'status' => 'published', 'fiscal_year' => (int) now()->format('Y'), 'published_on' => now()]);

        return $this->form($type, $record);
    }

    public function store(SaveProcurementRecordRequest $request, string $type): RedirectResponse
    {
        DB::transaction(fn () => $this->save($request, new ProcurementRecord(['type' => $type]), $type));

        return redirect()->route("admin.procurement.{$type}.index")->with('success', __('admin/procurement.saved'));
    }

    public function edit(ProcurementRecord $record, string $type): View
    {
        abort_unless($record->type === $type && $record->isVisibleTo(Auth::user()), 404);

        return $this->form($type, $record->load(['vendor', 'attachments']));
    }

    public function update(SaveProcurementRecordRequest $request, ProcurementRecord $record, string $type): RedirectResponse
    {
        abort_unless($record->type === $type && $record->isVisibleTo(Auth::user()), 404);
        DB::transaction(fn () => $this->save($request, $record, $type));

        return redirect()->route("admin.procurement.{$type}.index")->with('success', __('admin/procurement.saved'));
    }

    /**
     * Soft delete: removed from the website, row and files kept.
     */
    public function destroy(ProcurementRecord $record, string $type): RedirectResponse
    {
        abort_unless($record->type === $type && $record->isVisibleTo(Auth::user()), 404);
        $record->delete();

        return redirect()->route("admin.procurement.{$type}.index")->with('success', __('admin/procurement.deleted'));
    }

    protected function form(string $type, ProcurementRecord $record): View
    {
        return view('admin.procurement.records.form', [
            'type' => $type,
            'record' => $record,
            'fields' => ProcurementRecord::FIELDS[$type],
            'kinds' => ProcurementRecord::ATTACHMENT_KINDS[$type],
            'agencies' => ProcurementAgency::where(fn ($q) => $q->active()->orWhere('id', $record->agency_id))->orderBy('name')->get(),
            'workTypes' => ProcurementWorkType::where(fn ($q) => $q->active()->orWhere('id', $record->work_type_id))->orderBy('name')->get(),
            // A commercial reference price is filed under the two methods the price page offers (and the one it already has)
            'methods' => ProcurementMethod::where(fn ($q) => $q->active()->when($type === 'price', fn ($q) => $q->whereIn('name', ProcurementMethod::PRICE_METHODS))->orWhere('id', $record->method_id))->orderBy('name')->get(),
            'vendorNames' => ProcurementVendor::orderBy('name')->pluck('name')->unique()->values(),
        ]);
    }

    protected function save(SaveProcurementRecordRequest $request, ProcurementRecord $record, string $type): void
    {
        $data = $request->validated();
        $record->fill([
            'fiscal_year' => $data['fiscal_year'],
            'title' => trim((string) preg_replace('/\s+/u', ' ', $data['title'])),
            'status' => $data['status'],
            'agency_id' => $data['agency_id'] ?? null,
            'work_type_id' => $data['work_type_id'] ?? null,
            'method_id' => $data['method_id'] ?? null,
            'amount' => ($data['amount'] ?? '') === '' ? null : $data['amount'],
            'published_on' => $data['published_on'] ?? null,
            'reference_no' => $this->text($data['reference_no'] ?? null),
            'reason' => $this->text($data['reason'] ?? null),
            'updated_by' => $request->user()->id,
        ]);
        if (! $record->exists) {
            $record->created_by = $request->user()->id;
        }
        $record->vendor_id = isset($data['vendor_name'])
            ? ProcurementVendor::findOrCreateByName($data['vendor_name'])->id
            : null;
        $record->save();

        $this->saveAttachments($request, $record, $type);
    }

    /**
     * Documents are grouped by kind. A group takes several files (the newest shows first); the ticked ones are removed.
     * A group in SINGLE_FILE_KINDS holds one file or link: a new one replaces the old.
     */
    protected function saveAttachments(SaveProcurementRecordRequest $request, ProcurementRecord $record, string $type): void
    {
        $kinds = ProcurementRecord::ATTACHMENT_KINDS[$type];

        foreach ($record->attachments()->whereIn('kind', $kinds)->whereIn('id', (array) $request->input('remove_attachments', []))->get() as $attachment) {
            $this->deleteAttachment($attachment);
        }

        foreach ($kinds as $order => $kind) {
            $files = array_values(array_filter(Arr::wrap($request->file("files.{$kind}"))));
            $url = $this->text($request->input("urls.{$kind}"));
            $single = in_array($kind, ProcurementRecord::SINGLE_FILE_KINDS, true);

            if ($single && ($files || $url)) {
                foreach ($record->attachments()->where('kind', $kind)->get() as $attachment) {
                    $this->deleteAttachment($attachment);
                }
                $files = array_slice($files, 0, 1);
                $url = $files ? null : $url;
            }

            foreach ($files as $file) {
                $record->attachments()->create([
                    'kind' => $kind,
                    'file_path' => UploadHelper::store($file, "procurement/{$type}"),
                    'original_name' => Str::limit(basename(strip_tags($file->getClientOriginalName())), 255, ''),
                    'sort_order' => $order,
                ]);
            }
            if ($url) {
                $record->attachments()->create(['kind' => $kind, 'external_url' => $url, 'sort_order' => $order]);
            }
        }
    }

    private function deleteAttachment(ProcurementAttachment $attachment): void
    {
        UploadHelper::delete($attachment->file_path);
        $attachment->delete();
    }

    private function text(?string $value): ?string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? null : $value;
    }
}
