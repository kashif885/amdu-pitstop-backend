<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QRCodeService
{
    /**
     * Generate a QR code PNG for the given string and store it to S3.
     *
     * @param  string  $value  The value to encode in the QR (e.g. badge number or challenge code)
     * @return string          Public URL of the stored QR image
     */
    public function generate(string $value): string
    {
        // Generate PNG bytes (requires imagemagick or imagick extension)
        $png = QrCode::format('png')
            ->size(300)
            ->errorCorrection('H')
            ->generate($value);

        $filename = 'qrcodes/' . $value . '.png';

        // Store to S3 (or local disk if S3 not configured)
        Storage::disk(config('filesystems.default'))->put($filename, $png, 'public');

        return Storage::disk(config('filesystems.default'))->url($filename);
    }
}