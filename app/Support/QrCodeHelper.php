<?php

namespace App\Support;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeHelper
{
    /**
     * Generate a local offline SVG QR code data URI compatible with DomPDF and browsers.
     * Avoids blocking external HTTP calls (e.g. api.qrserver.com) during PDF generation.
     */
    public static function svgDataUri(string $content, int $size = 150, int $margin = 1): string
    {
        // Silence third-party PHP 8.4 implicit-nullable deprecation notices from bacon-qr-code / simple-qrcode
        $previousHandler = set_error_handler(static function (int $severity, string $message, string $file = ''): bool {
            if ($severity === E_DEPRECATED && (str_contains($file, 'bacon-qr-code') || str_contains($file, 'simple-qrcode'))) {
                return true;
            }

            return false;
        });

        try {
            $svg = QrCode::format('svg')
                ->size($size)
                ->margin($margin)
                ->generate($content);

            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        } catch (\Throwable $e) {
            return '';
        } finally {
            restore_error_handler();
        }
    }
}

