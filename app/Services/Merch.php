<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

final class Merch
{
    private const DPI = 300;
    private const PRINT_WIDTH_MM = 210;
    private const PRINT_HEIGHT_MM = 297;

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
            'mockup_url' => $product->mockup_url ? Storage::disk(config('media.disk'))->url($product->mockup_url) : null,
            'dpi' => $product->dpi_verified ? self::DPI : null,
        ];
    }

    public static function generate(string $kind, array $design, object $release): array
    {
        $manager = new ImageManager(new Driver());

        $printWidth = self::mmToPx(self::PRINT_WIDTH_MM);
        $printHeight = self::mmToPx(self::PRINT_HEIGHT_MM);
        $artwork = $manager->create($printWidth, $printHeight)->fill($design['color']);

        $text = $design['text'] ?? $release->title;
        $artwork->text($text, $printWidth / 2, $printHeight / 2, function ($txt) {
            $txt->size(120)->color('#ffffff')->align('center')->valign('middle');
        });

        $artworkData = $artwork->toPng()->toString();

        $mockup = $manager->create(1200, 800)->fill('#f5f5f5');
        $mockupArtwork = $manager->read($artworkData)->resize(400, 500);
        $mockup->placeImage($mockupArtwork, 'center', 'center');
        $mockupData = $mockup->toPng()->toString();

        $printThumb = $manager->read($artworkData)->resize(800, 1000);
        $printData = $printThumb->toJpeg(90)->toString();

        return [
            'artwork' => $artworkData,
            'mockup' => $mockupData,
            'print' => $printData,
        ];
    }
}
