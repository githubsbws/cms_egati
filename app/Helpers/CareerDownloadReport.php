<?php

namespace App\Helpers;

use App\Models\CareerDocumentDownload;
use App\Models\CareerJob;
use App\Models\CareerJobDocument;
use App\Models\Language;
use Illuminate\Support\Carbon;

/**
 * Excel report of how many times visitors opened the recruitment documents, for a range of dates (Thailand time) or all time.
 * Sheet 1 has one row per position, sheet 2 one row per document. Texts come from lang/{th,en}/admin/careers.php (the language of the signed-in user).
 */
class CareerDownloadReport
{
    private const ZONE = 'Asia/Bangkok';

    public static function build(?string $from, ?string $to): SimpleXlsx
    {
        $counts = self::counts($from, $to);
        $locale = app()->getLocale();
        $defaultLocale = (string) Language::defaultCode();
        $jobs = CareerJob::query()->with(['translations', 'category', 'documents'])->orderByDesc('updated_on')->orderByDesc('id')->get();

        $head = ['bold' => true, 'border' => true, 'fill' => 'DDEBF7', 'align' => 'center', 'wrap' => true];
        $cell = ['border' => true, 'valign' => 'top', 'wrap' => true];
        $number = ['border' => true, 'align' => 'right', 'valign' => 'top', 'format' => '#,##0'];
        $title = ['bold' => true, 'size' => 18, 'align' => 'center'];
        $note = ['italic' => true, 'align' => 'center'];

        $xlsx = new SimpleXlsx;
        $period = ($from === null && $to === null)
            ? __('admin/careers.report_all_time')
            : __('admin/careers.report_period', ['from' => $from ? Carbon::parse($from)->format('d/m/Y') : '-', 'to' => $to ? Carbon::parse($to)->format('d/m/Y') : '-']);
        $generated = __('admin/careers.report_generated', ['time' => now(self::ZONE)->format('d/m/Y H:i')]);

        // Sheet 1: one row per position
        $sheet = $xlsx->addSheet(__('admin/careers.report_sheet_jobs'), true);
        $xlsx->merge($sheet, 1, 1, 1, 7, __('admin/careers.report_heading'), $title);
        $xlsx->merge($sheet, 2, 1, 2, 7, $period, $note);
        $xlsx->merge($sheet, 3, 1, 3, 7, $generated, $note);
        foreach ([__('admin/careers.report_col_no'), __('admin/careers.col_position'), __('admin/careers.col_category'), __('admin/careers.report_col_dates'), __('admin/careers.col_status'), __('admin/careers.col_documents'), __('admin/careers.report_col_opens')] as $i => $label) {
            $xlsx->set($sheet, 5, $i + 1, $label, $head);
        }
        $row = 5;
        $grand = 0;
        foreach ($jobs as $i => $job) {
            $opens = (int) $job->documents->sum(fn (CareerJobDocument $document): int => (int) ($counts[$document->id] ?? 0));
            $grand += $opens;
            $row++;
            $xlsx->set($sheet, $row, 1, $i + 1, $number);
            $xlsx->set($sheet, $row, 2, (string) $job->translationFor($locale, $defaultLocale)?->title, $cell);
            $xlsx->set($sheet, $row, 3, (string) $job->category?->labelFor($locale), $cell);
            $xlsx->set($sheet, $row, 4, $job->start_on->format('d/m/Y').' - '.$job->deadline_on->format('d/m/Y'), $cell);
            $xlsx->set($sheet, $row, 5, self::statusLabel($job), $cell);
            $xlsx->set($sheet, $row, 6, $job->documents->count(), $number);
            $xlsx->set($sheet, $row, 7, $opens, $number);
        }
        $row++;
        $xlsx->merge($sheet, $row, 1, $row, 6, __('admin/careers.report_total'), $head);
        $xlsx->set($sheet, $row, 7, $grand, $number + ['bold' => true]);
        foreach ([1 => 8, 2 => 46, 3 => 22, 4 => 24, 5 => 24, 6 => 12, 7 => 18] as $col => $width) {
            $xlsx->width($sheet, $col, $width);
        }

        // Sheet 2: one row per document
        $sheet = $xlsx->addSheet(__('admin/careers.report_sheet_files'), true);
        $xlsx->merge($sheet, 1, 1, 1, 5, __('admin/careers.report_heading'), $title);
        $xlsx->merge($sheet, 2, 1, 2, 5, $period, $note);
        $xlsx->merge($sheet, 3, 1, 3, 5, $generated, $note);
        foreach ([__('admin/careers.report_col_no'), __('admin/careers.col_position'), __('admin/careers.report_col_file'), __('admin/careers.report_col_kind'), __('admin/careers.report_col_opens')] as $i => $label) {
            $xlsx->set($sheet, 5, $i + 1, $label, $head);
        }
        $row = 5;
        $n = 0;
        foreach ($jobs as $job) {
            foreach ($job->documents as $document) {
                $row++;
                $xlsx->set($sheet, $row, 1, ++$n, $number);
                $xlsx->set($sheet, $row, 2, (string) $job->translationFor($locale, $defaultLocale)?->title, $cell);
                $xlsx->set($sheet, $row, 3, $document->labelFor($locale, $defaultLocale), $cell);
                $xlsx->set($sheet, $row, 4, $document->file_path && ! str_starts_with($document->file_path, 'web-assets/') ? __('admin/careers.report_kind_upload') : __('admin/careers.report_kind_link'), $cell);
                $xlsx->set($sheet, $row, 5, (int) ($counts[$document->id] ?? 0), $number);
            }
        }
        $row++;
        $xlsx->merge($sheet, $row, 1, $row, 4, __('admin/careers.report_total'), $head);
        $xlsx->set($sheet, $row, 5, $grand, $number + ['bold' => true]);
        foreach ([1 => 8, 2 => 46, 3 => 46, 4 => 18, 5 => 18] as $col => $width) {
            $xlsx->width($sheet, $col, $width);
        }

        return $xlsx;
    }

    public static function filename(?string $from, ?string $to): string
    {
        $range = ($from === null && $to === null) ? 'all' : trim(str_replace('-', '', (string) $from).'-'.str_replace('-', '', (string) $to), '-');

        return "careers-document-opens-{$range}.xlsx";
    }

    /**
     * Counted openings per document in the range. The dates are days in Thailand time, both ends included.
     *
     * @return array<int, int>
     */
    protected static function counts(?string $from, ?string $to): array
    {
        return CareerDocumentDownload::query()
            ->when($from, fn ($query) => $query->where('created_at', '>=', Carbon::parse($from, self::ZONE)->startOfDay()->utc()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', Carbon::parse($to, self::ZONE)->endOfDay()->utc()))
            ->selectRaw('document_id, count(*) as opens')
            ->groupBy('document_id')
            ->pluck('opens', 'document_id')
            ->map(fn ($opens): int => (int) $opens)
            ->all();
    }

    protected static function statusLabel(CareerJob $job): string
    {
        $status = $job->status();

        return match ($status) {
            'assessment' => __('admin/careers.stage_assessment'),
            'results' => __('admin/careers.stage_results'),
            default => __("admin/careers.status_{$status}"),
        };
    }
}
