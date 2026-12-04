<?php

namespace App\Support\Documents;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Picqer\Barcode\BarcodeGeneratorSVG;

class PrintCodeService
{
    public function orderCode(int|string|null $id): string
    {
        return str_pad((string) ($id ?: 0), 10, '0', STR_PAD_LEFT);
    }

    public function displayId(int|string|null $id): string
    {
        return '#' . str_pad((string) ($id ?: 0), 7, '0', STR_PAD_LEFT);
    }

    public function barcode(?string $externalBarcode, int|string|null $id): string
    {
        $externalBarcode = trim((string) $externalBarcode);

        return $externalBarcode !== ''
            ? $externalBarcode
            : $this->orderCode($id);
    }

    public function manifestCode(int|string|null $id): string
    {
        return 'MAN-' . str_pad((string) ($id ?: 0), 6, '0', STR_PAD_LEFT);
    }

    public function paymentCode(int|string|null $id): string
    {
        return 'PAY-' . str_pad((string) ($id ?: 0), 6, '0', STR_PAD_LEFT);
    }

    public function barcodeSvg(string $value, int $height = 44, int $scale = 2): string
    {
        $value = trim($value) !== '' ? trim($value) : '0000000000';

        $generator = new BarcodeGeneratorSVG();

        return $generator->getBarcode(
            $value,
            BarcodeGeneratorSVG::TYPE_CODE_128,
            max(1, $scale),
            max(30, $height)
        );
    }

    public function qrSvg(string $payload, int $size = 118): string
    {
        $payload = trim($payload) !== '' ? trim($payload) : 'Wassili Route';

        $qrCode = new QrCode(
            data: $payload,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 0,
            foregroundColor: new Color(17, 24, 39),
            backgroundColor: new Color(255, 255, 255)
        );

        return (new SvgWriter())->write($qrCode)->getString();
    }
}