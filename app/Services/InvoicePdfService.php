<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;

class InvoicePdfService
{
    public function generate(Invoice $invoice): string
    {
        $invoice->loadMissing('team');

        if (! $invoice->team) {
            throw new RuntimeException('Invoice team not found.');
        }

        $tempDir = storage_path('app/mpdf-temp');

        File::ensureDirectoryExists($tempDir);

        $defaultConfig = (new ConfigVariables)->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables)->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'tempDir' => $tempDir,
            'fontDir' => array_merge($fontDirs, [
                resource_path('fonts'),
            ]),
            'fontdata' => $fontData + [
                'xbriyaz' => [
                    'R' => 'XB Riyaz.ttf',
                    'B' => 'XB RiyazBd.ttf',
                ],
            ],
            'default_font' => 'xbriyaz',
            'directionality' => 'rtl',

        ]);

        $html = view('pdf.invoice', [
            'invoice' => $invoice,
        ])->render();

        $mpdf->WriteHTML($html);

        $filename = 'invoices/'
            .$invoice->team_id
            .'/'
            .$invoice->invoice_number
            .'.pdf';

        $pdfContent = $mpdf->Output('', Destination::STRING_RETURN);

        $stored = Storage::disk('local')->put(
            $filename,
            $pdfContent
        );

        if (! $stored) {
            throw new RuntimeException('Failed to store invoice PDF.');
        }

        $invoice->forceFill([
            'pdf_path' => $filename,
        ])->save();

        return $filename;

    }
}
