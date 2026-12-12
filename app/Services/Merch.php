<?php

namespace App\Services;

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

final class Merch
{
    private const DPI = 300;
    private const PRINT_WIDTH_MM = 210;
    private const PRINT_HEIGHT_MM = 297;

    // Print layout: 300 DPI → pixels
    private static function mmToPx(float $mm): int
    {
        return (int) round($mm * self::DPI / 25.4);
    }

    public static function summary(object $product): array
    {
        return [
            'id' => $product->id,
            'kind' => $product->product_type,
            'price' => $product->price_eur,
            'mockup_url' => $product->mockup_url ? url(Storage::disk(config('media.disk'))->url($product->mockup_url)) : null,
            'dpi' => $product->dpi_verified ? self::DPI : null,
        ];
    }

    // Generate artwork, mockup and print-ready PDF.
    public static function generate(string $kind, array $design, object $release): array
    {
        $manager = new ImageManager(new Driver());

        // Artwork for print (high-res, 300 DPI)
        $printWidth = self::mmToPx(self::PRINT_WIDTH_MM);
        $printHeight = self::mmToPx(self::PRINT_HEIGHT_MM);
        $artwork = $manager->create($printWidth, $printHeight)->fill($design['color']);

        // Add text centered
        $text = $design['text'] ?? $release->title;
        $fontPath = base_path('resources/fonts/Allison.ttf') ?: null;
        $artwork->text($text, $printWidth / 2, $printHeight / 2, function ($txt) use ($fontPath) {
            $txt->size(120);
            $txt->color('#ffffff');
            $txt->align('center');
            $txt->valign('middle');
            if ($fontPath) $txt->font($fontPath);
        });

        $artworkData = $artwork->toPng()->toString();

        // Mockup: 1200x800 preview
        $mockup = $manager->create(1200, 800)->fill('#f5f5f5');
        $mockupArtwork = $manager->read($artworkData)->resize(400, 500);
        $mockup->placeImage($mockupArtwork, 'center', 'center');
        $mockupData = $mockup->toPng()->toString();

        // Print-ready: 72 DPI JPEG for simulated PDF
        $printThumb = $manager->read($artworkData)->resize(800, 1000);
        $printData = $printThumb->toJpeg(90)->toString();

        return [
            'artwork' => $artworkData,
            'mockup' => $mockupData,
            'print' => $printData, // In production, embed in real PDF via mPDF or wkhtmltopdf
        ];
    }
}
