<?php

namespace App\Helpers;

use App\Models\ProcurementRecord;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Excel reports of procurement for a year or one quarter (calendar quarters: Jan-Mar, Apr-Jun, Jul-Sep, Oct-Dec).
 *   plan   : the plans of a fiscal year, with their changes and cancellations
 *   price  : commercial reference prices, by announcement date
 *   winner : award notices of the Procurement Division and the requesting units together (the official form)
 * Texts come from lang/th/admin/procurement_export.php (Thai, because the reports are official forms).
 */
class ProcurementReport
{
    public const KINDS = ['plan', 'price', 'winner'];

    public static function kindOf(string $type): ?string
    {
        return match ($type) {
            'plan' => 'plan',
            'price' => 'price',
            'winner_in', 'winner_out' => 'winner',
            default => null,
        };
    }

    public static function build(string $kind, int $year, ?int $quarter, ?Authenticatable $user = null): SimpleXlsx
    {
        $xlsx = new SimpleXlsx;
        match ($kind) {
            'plan' => self::plans($xlsx, $year, $quarter),
            'price' => self::prices($xlsx, $year, $quarter),
            'winner' => self::winners($xlsx, $year, $quarter, $user),
        };

        return $xlsx;
    }

    public static function filename(string $kind, int $year, ?int $quarter): string
    {
        return "procurement-{$kind}-{$year}-".($quarter ? "q{$quarter}" : 'year').'.xlsx';
    }

    /**
     * Years that have records to report, newest first.
     *
     * @return Collection<int, int>
     */
    public static function years(string $kind, ?Authenticatable $user = null): Collection
    {
        $types = match ($kind) {
            'plan' => ['plan'],
            'price' => ['price'],
            default => ['winner_in', 'winner_out'],
        };

        return ProcurementRecord::published()->visibleTo($user)->whereIn('type', $types)->distinct()->orderByDesc('fiscal_year')->pluck('fiscal_year')->map(fn ($y) => (int) $y);
    }

    // ---------------------------------------------------------------- winners (the official form)

    private static function winners(SimpleXlsx $x, int $year, ?int $quarter, ?Authenticatable $user): void
    {
        $all = ProcurementRecord::published()->visibleTo($user)->whereIn('type', ['winner_in', 'winner_out'])
            ->where('fiscal_year', $year)
            ->with('vendor')->orderBy('published_on')->orderBy('id')->get();
        $rows = $all->filter(fn ($r) => self::inPeriod($r->published_on, $quarter))->values();

        $s = $x->addSheet(self::t('sheet_list'), true);
        foreach ([8, 34, 48, 20, 14, 22, 16] as $i => $w) {
            $x->width($s, $i + 1, $w);
        }
        $title = ['bold' => true, 'size' => 16, 'align' => 'center', 'wrap' => true];
        $x->merge($s, 1, 1, 1, 7, self::t('winner_title'), $title);
        $x->merge($s, 2, 1, 2, 7, self::periodText($year, $quarter), $title);
        $x->merge($s, 3, 1, 3, 7, self::t('unit'), $title);
        $x->height($s, 1, 48);
        $x->height($s, 2, 26);
        $x->height($s, 3, 26);

        $head = ['bold' => true, 'align' => 'center', 'border' => true, 'fill' => 'F2F2F2', 'wrap' => true];
        $x->merge($s, 5, 1, 5, 1, self::t('no'), $head);
        $x->merge($s, 5, 2, 5, 2, self::t('winner_vendor'), $head);
        $x->merge($s, 5, 3, 5, 3, self::t('winner_item'), $head);
        $x->merge($s, 5, 4, 5, 4, self::t('winner_amount'), $head);
        $x->merge($s, 5, 5, 5, 6, self::t('winner_refs'), $head);
        $x->merge($s, 5, 7, 5, 7, self::t('winner_reason'), $head);
        foreach ([1 => '(1)', 2 => '(2)', 3 => '(3)', 4 => '(4)', 5 => self::t('winner_date'), 6 => self::t('winner_number'), 7 => '(6)'] as $col => $text) {
            $x->set($s, 6, $col, $text, $head);
        }
        $x->height($s, 5, 48);

        $text = ['border' => true, 'wrap' => true, 'valign' => 'top'];
        $center = ['border' => true, 'align' => 'center', 'valign' => 'top'];
        $money = ['border' => true, 'align' => 'right', 'valign' => 'top', 'format' => '#,##0.00'];
        $row = 7;
        $sum = 0.0;
        foreach ($rows as $i => $r) {
            $amount = (float) $r->amount;
            $sum += $amount;
            $x->set($s, $row, 1, $i + 1, $center);
            $x->set($s, $row, 2, (string) $r->vendor?->name, $text);
            $x->set($s, $row, 3, (string) $r->title, $text);
            $x->set($s, $row, 4, $amount, $money);
            $x->set($s, $row, 5, self::thaiDate($r->published_on), $center);
            $x->set($s, $row, 6, (string) $r->reference_no, $text);
            $x->set($s, $row, 7, (string) $r->reason, $center);
            $x->height($s, $row, 21 * max(1, (int) ceil(mb_strlen((string) $r->title) / 44), (int) ceil(mb_strlen((string) $r->vendor?->name) / 30), (int) ceil(mb_strlen((string) $r->reference_no) / 20)));
            $row++;
        }
        if ($rows->isEmpty()) {
            $x->merge($s, $row, 1, $row, 7, self::t('no_data'), ['border' => true, 'align' => 'center']);
            $row++;
        }

        $x->merge($s, $row, 1, $row, 3, self::t('total'), ['bold' => true, 'align' => 'right', 'border' => true]);
        $x->set($s, $row, 4, $sum, ['bold' => true, 'align' => 'right', 'border' => true, 'format' => '#,##0.00']);
        $x->merge($s, $row, 5, $row, 7, '', ['border' => true]);
        $row++;
        $x->merge($s, $row, 1, $row, 7, ThaiBahtText::make($sum), ['bold' => true, 'align' => 'center']);
        $row += 2;

        // The notes of the form
        $note = ['size' => 13, 'wrap' => true, 'valign' => 'top'];
        foreach (range(1, 6) as $n) {
            $x->merge($s, $row, 1, $row, 7, "({$n}) ".self::t("winner_note_{$n}"), $note);
            $x->height($s, $row, 20 * max(1, (int) ceil(mb_strlen(self::t("winner_note_{$n}")) / 140)));
            $row++;
        }
        foreach (range(1, 5) as $n) {
            $x->merge($s, $row, 1, $row, 7, self::t("reason_{$n}"), $note);
            $x->height($s, $row, 20 * max(1, (int) ceil(mb_strlen(self::t("reason_{$n}")) / 140)));
            $row++;
        }

        // Summary by quarter and for the year: Procurement Division, requesting units, together
        $s2 = $x->addSheet(self::t('sheet_summary'));
        foreach ([22, 14, 20, 14, 20, 14, 20] as $i => $w) {
            $x->width($s2, $i + 1, $w);
        }
        $x->merge($s2, 1, 1, 1, 7, self::t('winner_title'), $title);
        $x->merge($s2, 2, 1, 2, 7, self::t('period_year', ['year' => $year + 543, 'from' => self::t('month_1'), 'to' => self::t('month_12')]), $title);
        $x->merge($s2, 3, 1, 3, 7, self::t('unit'), $title);
        $x->height($s2, 1, 48);
        $x->merge($s2, 5, 1, 6, 1, self::t('quarter_n', ['q' => '']), $head);
        $x->merge($s2, 5, 2, 5, 3, self::t('sum_in'), $head);
        $x->merge($s2, 5, 4, 5, 5, self::t('sum_out'), $head);
        $x->merge($s2, 5, 6, 5, 7, self::t('sum_all'), $head);
        foreach ([2, 4, 6] as $col) {
            $x->set($s2, 6, $col, self::t('sum_count'), $head);
            $x->set($s2, 6, $col + 1, self::t('sum_amount'), $head);
        }
        $x->height($s2, 5, 26);
        $x->height($s2, 6, 26);

        $line = 7;
        $totals = [0, 0.0, 0, 0.0];
        foreach ([1, 2, 3, 4] as $q) {
            $in = $all->filter(fn ($r) => $r->type === 'winner_in' && self::quarterOf($r->published_on) === $q);
            $out = $all->filter(fn ($r) => $r->type === 'winner_out' && self::quarterOf($r->published_on) === $q);
            $values = [$in->count(), (float) $in->sum('amount'), $out->count(), (float) $out->sum('amount')];
            self::summaryRow($x, $s2, $line++, self::t('quarter_n', ['q' => $q]), $values, false);
            $totals = [$totals[0] + $values[0], $totals[1] + $values[1], $totals[2] + $values[2], $totals[3] + $values[3]];
        }
        self::summaryRow($x, $s2, $line, self::t('year_total'), $totals, true);
    }

    /**
     * @param  list<int|float>  $v  [count in, amount in, count out, amount out]
     */
    private static function summaryRow(SimpleXlsx $x, int $s, int $row, string $label, array $v, bool $bold): void
    {
        $base = ['border' => true, 'bold' => $bold];
        $x->set($s, $row, 1, $label, $base + ['align' => 'left']);
        $x->set($s, $row, 2, (int) $v[0], $base + ['align' => 'center']);
        $x->set($s, $row, 3, (float) $v[1], $base + ['align' => 'right', 'format' => '#,##0.00']);
        $x->set($s, $row, 4, (int) $v[2], $base + ['align' => 'center']);
        $x->set($s, $row, 5, (float) $v[3], $base + ['align' => 'right', 'format' => '#,##0.00']);
        $x->set($s, $row, 6, (int) $v[0] + (int) $v[2], $base + ['align' => 'center']);
        $x->set($s, $row, 7, (float) $v[1] + (float) $v[3], $base + ['align' => 'right', 'format' => '#,##0.00']);
    }

    // ---------------------------------------------------------------- plans

    private static function plans(SimpleXlsx $x, int $year, ?int $quarter): void
    {
        $all = ProcurementRecord::published()->where('type', 'plan')->where('fiscal_year', $year)->with('attachments')->orderBy('created_at')->orderBy('id')->get();
        $rows = $all->filter(fn ($r) => self::inPeriod($r->created_at, $quarter))->values();

        $s = $x->addSheet(self::t('sheet_list'), true);
        foreach ([8, 56, 20, 18, 22, 14, 24] as $i => $w) {
            $x->width($s, $i + 1, $w);
        }
        $title = ['bold' => true, 'size' => 16, 'align' => 'center', 'wrap' => true];
        $x->merge($s, 1, 1, 1, 7, self::t('plan_title'), $title);
        $x->merge($s, 2, 1, 2, 7, self::periodText($year, $quarter), $title);
        $x->merge($s, 3, 1, 3, 7, self::t('unit'), $title);
        $x->height($s, 1, 30);

        $head = ['bold' => true, 'align' => 'center', 'border' => true, 'fill' => 'F2F2F2', 'wrap' => true];
        foreach ([self::t('no'), self::t('plan_name'), self::t('plan_budget'), self::t('plan_date'), self::t('plan_amendments'), self::t('plan_cancelled'), self::t('plan_status')] as $i => $label) {
            $x->set($s, 5, $i + 1, $label, $head);
        }
        $x->height($s, 5, 48);

        $text = ['border' => true, 'wrap' => true, 'valign' => 'top'];
        $center = ['border' => true, 'align' => 'center', 'valign' => 'top'];
        $money = ['border' => true, 'align' => 'right', 'valign' => 'top', 'format' => '#,##0.00'];
        $row = 6;
        $budget = 0.0;
        foreach ($rows as $i => $r) {
            [$amended, $cancelled] = self::planChanges($r);
            if (! $cancelled) {
                $budget += (float) $r->amount;
            }
            $status = $cancelled ? 'plan_status_cancelled' : ($amended > 0 ? 'plan_status_amended' : 'plan_status_normal');
            $x->set($s, $row, 1, $i + 1, $center);
            $x->set($s, $row, 2, (string) $r->title, $text);
            $x->set($s, $row, 3, $r->amount === null ? null : (float) $r->amount, $money);
            $x->set($s, $row, 4, self::thaiDate($r->created_at), $center);
            $x->set($s, $row, 5, $amended, $center);
            $x->set($s, $row, 6, $cancelled ? self::t('yes') : '', $center);
            $x->set($s, $row, 7, self::t($status), $text);
            $x->height($s, $row, 21 * max(1, (int) ceil(mb_strlen((string) $r->title) / 52)));
            $row++;
        }
        if ($rows->isEmpty()) {
            $x->merge($s, $row, 1, $row, 7, self::t('no_data'), ['border' => true, 'align' => 'center']);
            $row++;
        }
        $x->merge($s, $row, 1, $row, 2, self::t('plan_total_budget'), ['bold' => true, 'align' => 'right', 'border' => true]);
        $x->set($s, $row, 3, $budget, ['bold' => true, 'align' => 'right', 'border' => true, 'format' => '#,##0.00']);
        $x->merge($s, $row, 4, $row, 7, '', ['border' => true]);

        // Summary by quarter and for the year
        $s2 = $x->addSheet(self::t('sheet_summary'));
        foreach ([22, 14, 28, 24, 18] as $i => $w) {
            $x->width($s2, $i + 1, $w);
        }
        $x->merge($s2, 1, 1, 1, 5, self::t('plan_title'), $title);
        $x->merge($s2, 2, 1, 2, 5, self::t('period_year', ['year' => $year + 543, 'from' => self::t('month_1'), 'to' => self::t('month_12')]), $title);
        $x->merge($s2, 3, 1, 3, 5, self::t('unit'), $title);
        foreach (['', self::t('plan_sum_plans'), self::t('plan_total_budget'), self::t('plan_sum_amended'), self::t('plan_sum_cancelled')] as $i => $label) {
            $x->set($s2, 5, $i + 1, $i === 0 ? self::t('quarter_n', ['q' => '']) : $label, $head);
        }
        $x->height($s2, 5, 48);

        $line = 6;
        $totals = [0, 0.0, 0, 0];
        foreach ([1, 2, 3, 4] as $q) {
            $in = $all->filter(fn ($r) => self::quarterOf($r->created_at) === $q);
            $values = self::planTotals($in);
            self::planSummaryRow($x, $s2, $line++, self::t('quarter_n', ['q' => $q]), $values, false);
            $totals = [$totals[0] + $values[0], $totals[1] + $values[1], $totals[2] + $values[2], $totals[3] + $values[3]];
        }
        self::planSummaryRow($x, $s2, $line, self::t('year_total'), $totals, true);
    }

    /**
     * @return array{0: int, 1: bool} amendment documents, cancelled
     */
    private static function planChanges(ProcurementRecord $record): array
    {
        return [
            $record->attachments->where('kind', 'amendment')->count(),
            $record->attachments->where('kind', 'cancellation')->isNotEmpty(),
        ];
    }

    /**
     * @param  Collection<int, ProcurementRecord>  $plans
     * @return array{0: int, 1: float, 2: int, 3: int} count, budget without cancelled plans, amended, cancelled
     */
    private static function planTotals(Collection $plans): array
    {
        $budget = 0.0;
        $amended = 0;
        $cancelled = 0;
        foreach ($plans as $plan) {
            [$changes, $isCancelled] = self::planChanges($plan);
            $isCancelled ? $cancelled++ : $budget += (float) $plan->amount;
            $amended += $changes > 0 ? 1 : 0;
        }

        return [$plans->count(), $budget, $amended, $cancelled];
    }

    /**
     * @param  array{0: int, 1: float, 2: int, 3: int}  $v
     */
    private static function planSummaryRow(SimpleXlsx $x, int $s, int $row, string $label, array $v, bool $bold): void
    {
        $base = ['border' => true, 'bold' => $bold];
        $x->set($s, $row, 1, $label, $base);
        $x->set($s, $row, 2, $v[0], $base + ['align' => 'center']);
        $x->set($s, $row, 3, $v[1], $base + ['align' => 'right', 'format' => '#,##0.00']);
        $x->set($s, $row, 4, $v[2], $base + ['align' => 'center']);
        $x->set($s, $row, 5, $v[3], $base + ['align' => 'center']);
    }

    // ---------------------------------------------------------------- commercial reference prices

    private static function prices(SimpleXlsx $x, int $year, ?int $quarter): void
    {
        $all = ProcurementRecord::published()->where('type', 'price')->where('fiscal_year', $year)
            ->with(['agency', 'method', 'attachments'])->orderBy('published_on')->orderBy('id')->get();
        $rows = $all->filter(fn ($r) => self::inPeriod($r->published_on, $quarter))->values();

        $s = $x->addSheet(self::t('sheet_list'), true);
        foreach ([8, 56, 30, 24, 20, 14] as $i => $w) {
            $x->width($s, $i + 1, $w);
        }
        $title = ['bold' => true, 'size' => 16, 'align' => 'center', 'wrap' => true];
        $x->merge($s, 1, 1, 1, 6, self::t('price_title'), $title);
        $x->merge($s, 2, 1, 2, 6, self::periodText($year, $quarter), $title);
        $x->merge($s, 3, 1, 3, 6, self::t('unit'), $title);
        $x->height($s, 1, 30);

        $head = ['bold' => true, 'align' => 'center', 'border' => true, 'fill' => 'F2F2F2', 'wrap' => true];
        foreach ([self::t('no'), self::t('price_name'), self::t('price_agency'), self::t('price_method'), self::t('price_date'), self::t('price_file')] as $i => $label) {
            $x->set($s, 5, $i + 1, $label, $head);
        }
        $x->height($s, 5, 30);

        $text = ['border' => true, 'wrap' => true, 'valign' => 'top'];
        $center = ['border' => true, 'align' => 'center', 'valign' => 'top'];
        $row = 6;
        foreach ($rows as $i => $r) {
            $x->set($s, $row, 1, $i + 1, $center);
            $x->set($s, $row, 2, (string) $r->title, $text);
            $x->set($s, $row, 3, (string) $r->agency?->name, $text);
            $x->set($s, $row, 4, (string) $r->method?->name, $text);
            $x->set($s, $row, 5, self::thaiDate($r->published_on), $center);
            $x->set($s, $row, 6, $r->attachments->isNotEmpty() ? self::t('price_has') : self::t('price_none'), $center);
            $x->height($s, $row, 21 * max(1, (int) ceil(mb_strlen((string) $r->title) / 52)));
            $row++;
        }
        if ($rows->isEmpty()) {
            $x->merge($s, $row, 1, $row, 6, self::t('no_data'), ['border' => true, 'align' => 'center']);
            $row++;
        }
        $x->merge($s, $row, 1, $row, 5, self::t('total'), ['bold' => true, 'align' => 'right', 'border' => true]);
        $x->set($s, $row, 6, $rows->count(), ['bold' => true, 'align' => 'center', 'border' => true]);

        $s2 = $x->addSheet(self::t('sheet_summary'));
        $x->width($s2, 1, 22);
        $x->width($s2, 2, 20);
        $x->merge($s2, 1, 1, 1, 2, self::t('price_title'), $title);
        $x->merge($s2, 2, 1, 2, 2, self::t('period_year', ['year' => $year + 543, 'from' => self::t('month_1'), 'to' => self::t('month_12')]), $title);
        $x->merge($s2, 3, 1, 3, 2, self::t('unit'), $title);
        $x->set($s2, 5, 1, self::t('quarter_n', ['q' => '']), $head);
        $x->set($s2, 5, 2, self::t('price_sum_count'), $head);
        $line = 6;
        foreach ([1, 2, 3, 4] as $q) {
            $x->set($s2, $line, 1, self::t('quarter_n', ['q' => $q]), ['border' => true]);
            $x->set($s2, $line, 2, $all->filter(fn ($r) => self::quarterOf($r->published_on) === $q)->count(), ['border' => true, 'align' => 'center']);
            $line++;
        }
        $x->set($s2, $line, 1, self::t('year_total'), ['border' => true, 'bold' => true]);
        $x->set($s2, $line, 2, $all->count(), ['border' => true, 'bold' => true, 'align' => 'center']);
    }

    // ---------------------------------------------------------------- helpers

    /**
     * @param  array<string, string|int>  $replace
     */
    private static function t(string $key, array $replace = []): string
    {
        return __("admin/procurement_export.{$key}", $replace, 'th');
    }

    private static function periodText(int $year, ?int $quarter): string
    {
        if ($quarter === null) {
            return self::t('period_year', ['year' => $year + 543, 'from' => self::t('month_1'), 'to' => self::t('month_12')]);
        }

        return self::t('period_quarter', ['q' => $quarter, 'year' => $year + 543, 'from' => self::t('month_'.(($quarter - 1) * 3 + 1)), 'to' => self::t('month_'.($quarter * 3))]);
    }

    private static function quarterOf(?Carbon $date): ?int
    {
        return $date ? (int) ceil($date->month / 3) : null;
    }

    private static function inPeriod(?Carbon $date, ?int $quarter): bool
    {
        return $quarter === null || ($date !== null && self::quarterOf($date) === $quarter);
    }

    private static function thaiDate(?Carbon $date): string
    {
        return $date ? $date->format('j/n/').($date->year + 543) : '';
    }
}
