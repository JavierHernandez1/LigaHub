<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\DownloadReportRequest;
use App\Services\Reports\PdfReports;
use App\Services\Reports\ReportData;
use Illuminate\Http\Response;

class DownloadReportController extends Controller
{
    public function __invoke(DownloadReportRequest $request, string $report, ReportData $data, PdfReports $pdf): Response
    {
        return $pdf->download($report, $data->build($request->user(), $report, $request->validated()));
    }
}
