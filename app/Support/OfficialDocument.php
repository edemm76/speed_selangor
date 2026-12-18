<?php

namespace App\Support;

use App\Enums\ApplicationStatus;
use App\Models\Administrator;
use App\Models\Application;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Documents that the officers used to type by hand, now filled in by the system:
 *  - Kertas Permohonan KM: the paper for the committee meeting (officer only)
 *  - Surat Keputusan: the decision letter to the applicant (officer and applicant)
 * Both are generated from the application data each time they are opened.
 */
class OfficialDocument
{
    /** Kertas Permohonan Kebenaran Merancang, available once the meeting is scheduled */
    public static function kertasPermohonan(Application $application, Administrator $admin): Response
    {
        abort_unless($application->meeting !== null, 404);
        self::load($application);

        return self::stream('documents.kertas-permohonan', [
            'application' => $application,
            'admin' => $admin,
        ], 'Kertas-Permohonan-KM-' . self::fileNo($application) . '.pdf');
    }

    /** Surat Keputusan, available once the meeting decision has been recorded */
    public static function decisionLetter(Application $application): Response
    {
        abort_unless($application->meeting?->isDecided() && $application->current_status->isFinal(), 404);
        self::load($application);

        return self::stream('documents.surat-keputusan', [
            'application' => $application,
        ], 'Surat-Keputusan-' . self::fileNo($application) . '.pdf');
    }

    private static function load(Application $application): void
    {
        abort_if($application->current_status === ApplicationStatus::Draft, 404);
        $application->load(['vendor', 'documents', 'statusHistories.admin', 'verifications.admin', 'meeting.scheduledBy', 'meeting.recordedBy']);
    }

    /** "MPKS/0001" -> "MPKS-0001" (a "/" cannot be used in a file name) */
    private static function fileNo(Application $application): string
    {
        return str_replace('/', '-', $application->reference_no);
    }

    private static function stream(string $view, array $data, string $filename): Response
    {
        $data['logo'] = extension_loaded('gd') && file_exists(public_path('images/logo.png')) ? public_path('images/logo.png') : null;
        $data['generatedAt'] = now();

        $pdf = Pdf::loadView($view, $data)->setPaper('a4');
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text($canvas->get_width() - 95, $canvas->get_height() - 34, 'Halaman {PAGE_NUM} / {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.4, 0.44, 0.54]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
}
