<?php

namespace App\Helpers;

use RuntimeException;
use ZipArchive;

/**
 * A small writer for .xlsx files (the project has no spreadsheet package, and the reports need only text, numbers,
 * merged cells, borders and column widths). Cells are addressed by row and column number, both starting at 1.
 *
 * Style keys: bold, italic, size, align (left|center|right), valign (top|center), wrap, border, fill (RRGGBB), format (Excel number format).
 */
class SimpleXlsx
{
    /** @var list<array{name: string, cells: array<int, array<int, array{0: mixed, 1: int}>>, merges: list<string>, widths: array<int, float>, heights: array<int, float>, landscape: bool}> */
    private array $sheets = [];

    /** @var list<array<string, mixed>> */
    private array $styles = [[]];

    private string $font = 'TH SarabunPSK';

    private int $fontSize = 14;

    /**
     * Start a sheet and return its index.
     */
    public function addSheet(string $name, bool $landscape = false): int
    {
        $name = trim(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $name) ?? '');
        $this->sheets[] = ['name' => mb_substr($name === '' ? 'Sheet' : $name, 0, 31), 'cells' => [], 'merges' => [], 'widths' => [], 'heights' => [], 'landscape' => $landscape];

        return array_key_last($this->sheets);
    }

    /**
     * @param  array<string, mixed>  $style
     */
    public function set(int $sheet, int $row, int $col, mixed $value, array $style = []): void
    {
        $this->sheets[$sheet]['cells'][$row][$col] = [$value, $this->styleId($style)];
    }

    /**
     * Merge a block and give every cell of it the same style, so borders and fills cover the whole block.
     *
     * @param  array<string, mixed>  $style
     */
    public function merge(int $sheet, int $row1, int $col1, int $row2, int $col2, mixed $value, array $style = []): void
    {
        for ($r = $row1; $r <= $row2; $r++) {
            for ($c = $col1; $c <= $col2; $c++) {
                $this->set($sheet, $r, $c, ($r === $row1 && $c === $col1) ? $value : null, $style);
            }
        }
        if ($row1 !== $row2 || $col1 !== $col2) {
            $this->sheets[$sheet]['merges'][] = self::cell($row1, $col1).':'.self::cell($row2, $col2);
        }
    }

    public function width(int $sheet, int $col, float $width): void
    {
        $this->sheets[$sheet]['widths'][$col] = $width;
    }

    public function height(int $sheet, int $row, float $height): void
    {
        $this->sheets[$sheet]['heights'][$row] = $height;
    }

    /**
     * Write the workbook to a file.
     */
    public function save(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create the spreadsheet file.');
        }
        $count = count($this->sheets);

        $sheetTypes = '';
        $sheetRefs = '';
        $sheetRels = '';
        foreach ($this->sheets as $i => $sheet) {
            $n = $i + 1;
            $sheetTypes .= '<Override PartName="/xl/worksheets/sheet'.$n.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $sheetRefs .= '<sheet name="'.$this->esc($sheet['name']).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $sheetRels .= '<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$n.'.xml', $this->sheetXml($sheet));
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$sheetTypes.'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$sheetRefs.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$sheetRels.'<Relationship Id="rId'.($count + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->close();
    }

    /**
     * Column letters and row number, for example (1, 1) is "A1".
     */
    public static function cell(int $row, int $col): string
    {
        $letters = '';
        for ($n = $col; $n > 0; $n = intdiv($n - 1, 26)) {
            $letters = chr(65 + (($n - 1) % 26)).$letters;
        }

        return $letters.$row;
    }

    /**
     * @param  array<string, mixed>  $style
     */
    private function styleId(array $style): int
    {
        if ($style === []) {
            return 0;
        }
        ksort($style);
        $found = array_search($style, $this->styles, true);
        if ($found !== false) {
            return (int) $found;
        }
        $this->styles[] = $style;

        return array_key_last($this->styles);
    }

    /**
     * @param  array{name: string, cells: array<int, array<int, array{0: mixed, 1: int}>>, merges: list<string>, widths: array<int, float>, heights: array<int, float>, landscape: bool}  $sheet
     */
    private function sheetXml(array $sheet): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView workbookViewId="0" showGridLines="0"/></sheetViews><sheetFormatPr defaultRowHeight="21"/>';

        if ($sheet['widths'] !== []) {
            ksort($sheet['widths']);
            $xml .= '<cols>';
            foreach ($sheet['widths'] as $col => $width) {
                $xml .= '<col min="'.$col.'" max="'.$col.'" width="'.$width.'" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        $rows = array_unique(array_merge(array_keys($sheet['cells']), array_keys($sheet['heights'])));
        sort($rows);
        foreach ($rows as $row) {
            $height = isset($sheet['heights'][$row]) ? ' ht="'.$sheet['heights'][$row].'" customHeight="1"' : '';
            $xml .= '<row r="'.$row.'"'.$height.'>';
            $cells = $sheet['cells'][$row] ?? [];
            ksort($cells);
            foreach ($cells as $col => [$value, $style]) {
                $ref = self::cell($row, $col);
                $s = $style ? ' s="'.$style.'"' : '';
                if ($value === null || $value === '') {
                    $xml .= '<c r="'.$ref.'"'.$s.'/>';
                } elseif (is_int($value) || is_float($value)) {
                    $xml .= '<c r="'.$ref.'"'.$s.'><v>'.$value.'</v></c>';
                } else {
                    $xml .= '<c r="'.$ref.'"'.$s.' t="inlineStr"><is><t xml:space="preserve">'.$this->esc((string) $value).'</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        if ($sheet['merges'] !== []) {
            $xml .= '<mergeCells count="'.count($sheet['merges']).'">';
            foreach ($sheet['merges'] as $range) {
                $xml .= '<mergeCell ref="'.$range.'"/>';
            }
            $xml .= '</mergeCells>';
        }

        return $xml.'<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/><pageSetup paperSize="9" orientation="'.($sheet['landscape'] ? 'landscape' : 'portrait').'" fitToWidth="1" fitToHeight="0"/></worksheet>';
    }

    private function stylesXml(): string
    {
        $fonts = [];
        $fills = ['<fill><patternFill patternType="none"/></fill>', '<fill><patternFill patternType="gray125"/></fill>'];
        $formats = [];
        $xfs = [];

        foreach ($this->styles as $style) {
            $font = '<font>'.(! empty($style['bold']) ? '<b/>' : '').(! empty($style['italic']) ? '<i/>' : '').'<sz val="'.($style['size'] ?? $this->fontSize).'"/><name val="'.$this->font.'"/></font>';
            $fontId = array_search($font, $fonts, true);
            if ($fontId === false) {
                $fonts[] = $font;
                $fontId = array_key_last($fonts);
            }

            $fillId = 0;
            if (! empty($style['fill'])) {
                $fill = '<fill><patternFill patternType="solid"><fgColor rgb="FF'.$style['fill'].'"/><bgColor indexed="64"/></patternFill></fill>';
                $fillId = array_search($fill, $fills, true);
                if ($fillId === false) {
                    $fills[] = $fill;
                    $fillId = array_key_last($fills);
                }
            }

            $numFmtId = 0;
            if (! empty($style['format'])) {
                $numFmtId = array_search($style['format'], $formats, true);
                if ($numFmtId === false) {
                    $formats[164 + count($formats)] = $style['format'];
                    $numFmtId = array_key_last($formats);
                }
            }

            $align = '<alignment horizontal="'.($style['align'] ?? 'left').'" vertical="'.($style['valign'] ?? 'center').'"'.(! empty($style['wrap']) ? ' wrapText="1"' : '').'/>';
            $xfs[] = '<xf numFmtId="'.$numFmtId.'" fontId="'.$fontId.'" fillId="'.$fillId.'" borderId="'.(! empty($style['border']) ? 1 : 0).'" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"'.($numFmtId ? ' applyNumberFormat="1"' : '').'>'.$align.'</xf>';
        }

        $numFmts = '';
        foreach ($formats as $id => $code) {
            $numFmts .= '<numFmt numFmtId="'.$id.'" formatCode="'.$this->esc($code).'"/>';
        }
        $side = fn (string $name) => '<'.$name.' style="thin"><color auto="1"/></'.$name.'>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .($numFmts !== '' ? '<numFmts count="'.count($formats).'">'.$numFmts.'</numFmts>' : '')
            .'<fonts count="'.count($fonts).'">'.implode('', $fonts).'</fonts>'
            .'<fills count="'.count($fills).'">'.implode('', $fills).'</fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border>'.$side('left').$side('right').$side('top').$side('bottom').'<diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.count($xfs).'">'.implode('', $xfs).'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function esc(string $text): string
    {
        // Control characters are not allowed in XML
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? '';

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
