<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class PwaIcons extends BaseCommand
{
    protected $group       = 'Cuti';
    protected $name        = 'pwa:icons';
    protected $description = 'Membuat ikon PWA 192/512 dan maskable.';

    public function run(array $params)
    {
        if (! extension_loaded('gd')) {
            CLI::error('Ekstensi GD tidak tersedia. Aktifkan GD lalu jalankan ulang.');

            return EXIT_ERROR;
        }

        $dir = FCPATH . 'assets/img/pwa';

        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            CLI::error('Folder ikon tidak dapat dibuat: ' . $dir);

            return EXIT_ERROR;
        }

        foreach ([192, 512] as $size) {
            $this->render($dir . '/icon-' . $size . '.png', $size, false);
        }

        $this->render($dir . '/icon-512-maskable.png', 512, true);

        CLI::write('Ikon PWA dibuat di ' . $dir, 'green');

        return EXIT_SUCCESS;
    }

    private function render(string $path, int $size, bool $maskable): void
    {
        $image = imagecreatetruecolor($size, $size);
        $background = imagecolorallocate($image, 203, 12, 159); // #cb0c9f
        $white      = imagecolorallocate($image, 255, 255, 255);

        imagefilledrectangle($image, 0, 0, $size, $size, $background);

        $margin = (int) round($size * ($maskable ? 0.22 : 0.16));
        $left   = $margin;
        $top    = $margin;
        $right  = $size - $margin;
        $bottom = $size - $margin;

        // Badan kalender.
        imagefilledrectangle($image, $left, $top, $right, $bottom, $white);

        // Header kalender.
        $headerHeight = (int) round(($bottom - $top) * 0.22);
        imagefilledrectangle($image, $left, $top, $right, $top + $headerHeight, $background);

        // Dua tab di atas.
        $tabWidth = (int) round(($right - $left) * 0.14);
        $tabTop   = max(0, $top - (int) round($size * 0.04));

        imagefilledrectangle(
            $image,
            $left + (int) round($size * 0.16),
            $tabTop,
            $left + (int) round($size * 0.16) + $tabWidth,
            $top + $headerHeight,
            $white
        );

        imagefilledrectangle(
            $image,
            $right - (int) round($size * 0.16) - $tabWidth,
            $tabTop,
            $right - (int) round($size * 0.16),
            $top + $headerHeight,
            $white
        );

        // Centang magenta di badan kalender putih.
        imagesetthickness($image, max(3, (int) round($size * 0.05)));

        $bodyTop = $top + $headerHeight;
        $centerX = (int) round(($left + $right) / 2);
        $centerY = (int) round($bodyTop + (($bottom - $bodyTop) / 2));

        imageline(
            $image,
            $centerX - (int) round($size * 0.12),
            $centerY,
            $centerX - (int) round($size * 0.03),
            $centerY + (int) round($size * 0.09),
            $background
        );

        imageline(
            $image,
            $centerX - (int) round($size * 0.03),
            $centerY + (int) round($size * 0.09),
            $centerX + (int) round($size * 0.14),
            $centerY - (int) round($size * 0.11),
            $background
        );

        imagepng($image, $path);
        imagedestroy($image);
    }
}