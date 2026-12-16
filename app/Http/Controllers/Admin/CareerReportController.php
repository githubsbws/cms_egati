<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Audit;
use App\Helpers\CareerDownloadReport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Excel report of how many times visitors opened the recruitment documents (admin menu id 14), for a range of dates or all time.
 */
class CareerReportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = ($data['from'] ?? '') === '' ? null : $data['from'];
        $to = ($data['to'] ?? '') === '' ? null : $data['to'];
        $filename = CareerDownloadReport::filename($from, $to);

        Audit::log('export', 'careers', $filename);
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        CareerDownloadReport::build($from, $to)->save($path);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
