<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SupplierProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Response;
use RuntimeException;

class InvoicePdfService
{
    public function qrTargetUrl(Order $order): string
    {
        if (! empty($order->lhdn_uuid)) {
            return route('invoice.verify', ['uuid' => $order->lhdn_uuid]);
        }

        if (! empty($order->claim_token)) {
            return url('/claim/'.$order->claim_token);
        }

        return route('invoice.show', ['order' => $order->id]);
    }

    public function qrCodeDataUri(Order $order): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 5,
            'outputBase64' => true,
            'svgUseFillAttributes' => true,
        ]);

        return (string) (new QRCode($options))->render($this->qrTargetUrl($order));
    }

    public function qrCodePdfDataUri(Order $order): string
    {
        if (extension_loaded('gd') && function_exists('imagepng')) {
            $options = new QROptions([
                'outputInterface' => QRGdImagePNG::class,
                'eccLevel' => EccLevel::M,
                'scale' => 5,
                'outputBase64' => true,
                'imageTransparent' => false,
            ]);

            return (string) (new QRCode($options))->render($this->qrTargetUrl($order));
        }

        return $this->qrCodeDataUri($order);
    }

    public function renderPdfBinary(Order $order): string
    {
        $order->loadMissing(['customer', 'user', 'items.product']);
        $supplier = SupplierProfile::current();
        $qrTargetUrl = $this->qrTargetUrl($order);
        $qrDataUri = $this->qrCodePdfDataUri($order);

        $pdf = Pdf::loadView('invoices.pdf', compact('order', 'supplier', 'qrDataUri', 'qrTargetUrl'))
            ->setPaper('a4', 'portrait');

        return $pdf->output();
    }

    public function downloadResponse(Order $order): Response
    {
        $binary = $this->renderPdfBinary($order);
        $order->increment('pdf_download_count');

        $invoiceNo = str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
        $fileName = "E-Invoice_{$invoiceNo}.pdf";

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function writeTempPdf(Order $order): string
    {
        $tempFilePath = tempnam(sys_get_temp_dir(), 'einvoice_');
        if ($tempFilePath === false) {
            throw new RuntimeException('Failed to allocate temporary PDF path.');
        }

        file_put_contents($tempFilePath, $this->renderPdfBinary($order));

        return $tempFilePath;
    }
}
