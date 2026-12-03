<?php

namespace App\Services;

use App\Models\Quotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuotationPdfService
{
    public function download(Quotation $quotation): StreamedResponse
    {
        $disk = Storage::disk('commercial');
        abort_unless($disk->exists($quotation->pdf_path), 404, 'PDF no disponible.');
        abort_if($quotation->pdf_hash && ! hash_equals($quotation->pdf_hash, hash_file('sha256', $disk->path($quotation->pdf_path))), 409, 'El documento no está disponible para descarga. Contacta al estudio.');

        return $disk->download($quotation->pdf_path, 'cotizacion-'.$quotation->id.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function render(Quotation $quotation): string
    {
        $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('img/LOGO1.png')));

        return Pdf::loadView('commercial.quotation-pdf', compact('quotation', 'logo'))
            ->setOptions(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false, 'chroot' => resource_path(), 'defaultFont' => 'DejaVu Sans'])
            ->setPaper('a4')->output();
    }
}
