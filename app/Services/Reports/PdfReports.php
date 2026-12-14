<?php

namespace App\Services\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PdfReports
{
    public function download(string $report, array $data): Response
    {
        $view = match ($report) {
            'calendar' => 'reports.calendar', 'squad' => 'reports.squad',
            'season' => 'reports.season',
        };
        $filename = match ($report) {
            'calendar' => 'calendario-temporada-'.$data['season']->id.'.pdf',
            'squad' => 'plantilla-equipo-'.$data['team']->id.'-temporada-'.$data['season']->id.'.pdf',
            'season' => 'informe-general-temporada-'.$data['season']->id.'.pdf',
        };
        $pdf = Pdf::loadView($view, $data)->setPaper('a4')->setOptions([
            'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
            'chroot' => public_path(), 'defaultFont' => 'DejaVu Sans', 'isFontSubsettingEnabled' => true,
        ]);
        $pdf->render();
        $font = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $pdf->getDomPDF()->getCanvas()->page_text(440, 810, __('Página {PAGE_NUM} / {PAGE_COUNT}'), $font, 8);

        return $pdf->download($filename)->withHeaders(['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
