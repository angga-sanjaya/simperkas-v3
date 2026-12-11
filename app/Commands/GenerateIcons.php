<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * GenerateIcons — buat ikon PWA placeholder (192/512 + maskable 512) via GD.
 * Ikon digambar: kotak bulat teal di atas latar slate-900 bertuliskan "S".
 *
 * Jalankan: php spark icons:generate
 */
class GenerateIcons extends BaseCommand
{
    protected $group       = 'SIMPERKAS';
    protected $name        = 'icons:generate';
    protected $description = 'Generate ikon PWA placeholder (192/512/maskable) dengan GD.';
    protected $usage       = 'icons:generate';

    public function run(array $params)
    {
        if (! extension_loaded('gd')) {
            CLI::error('Ekstensi GD tidak tersedia.');
            return;
        }

        $outDir = ROOTPATH . 'public/icons';
        if (! is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        $this->makeIcon(192, $outDir . '/icon-192.png', false);
        $this->makeIcon(512, $outDir . '/icon-512.png', false);
        $this->makeIcon(512, $outDir . '/maskable-512.png', true);

        CLI::write('Ikon PWA dibuat di ' . $outDir . ':', 'green');
        foreach (glob($outDir . '/*.png') as $f) {
            CLI::write('  ' . basename($f) . ' = ' . filesize($f) . ' bytes');
        }
    }

    private function makeIcon(int $size, string $path, bool $maskable): void
    {
        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        $bg   = imagecolorallocate($img, 15, 23, 42);   // slate-900
        $teal = imagecolorallocate($img, 20, 184, 166); // teal-500
        $white = imagecolorallocate($img, 255, 255, 255);

        imagefill($img, 0, 0, $bg);

        $cx = (int) ($size / 2);
        $cy = (int) ($size / 2);
        $r  = (int) ($size * ($maskable ? 0.40 : 0.46));
        imagefilledellipse($img, $cx, $cy, $r * 2, $r * 2, $teal);

        $font = 'C:/Windows/Fonts/arialbd.ttf';
        $fontSize = (int) ($size * 0.5);
        if (is_file($font)) {
            $bbox = imagettfbbox($fontSize, 0, $font, 'S');
            $w = $bbox[2] - $bbox[0];
            $h = $bbox[1] - $bbox[5];
            imagettftext(
                $img,
                $fontSize,
                0,
                (int) (($size - $w) / 2 - $bbox[0]),
                (int) (($size - $h) / 2 - $bbox[5]),
                $white,
                $font,
                'S'
            );
        } else {
            imagefilledellipse($img, $cx, $cy, (int) ($size * 0.2), (int) ($size * 0.2), $white);
        }

        imagepng($img, $path, 9);
        imagedestroy($img);
    }
}