<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Audit;
use App\Helpers\ProcurementReport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Excel report of a procurement menu (plan, price, winner_in / winner_out) for a year or one quarter.
 * The award notices of the Procurement Division and of the requesting units are reported together.
 * The type comes from the route default "type"; announcements under the Procurement Act have no report.
 */
class ProcurementExportController extends Controller
{
    public function __invoke(Request $request, string $type): BinaryFileResponse
    {
        $kind = ProcurementReport::kindOf($type) ?? abort(404);
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2200'],
            'quarter' => ['nullable', 'in:1,2,3,4'],
        ]);
        $year = (int) $data['year'];
        $quarter = ($data['quarter'] ?? '') === '' ? null : (int) $data['quarter'];

        Audit::log('export', 'procurement', ProcurementReport::filename($kind, $year, $quarter));
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        ProcurementReport::build($kind, $year, $quarter, $request->user())->save($path);

        return response()->download($path, ProcurementReport::filename($kind, $year, $quarter), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
