<?php

namespace App\Console\Commands;

use App\Services\ImageOptimizerService;
use Illuminate\Console\Command;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class OptimizeImagesCommand extends Command
{
    protected $signature = 'images:optimize
                            {--path=storage : Subcarpeta dentro de public/ a optimizar (por defecto storage)}
                            {--max=1400 : Dimensión máxima en píxeles (ancho o alto)}
                            {--quality=80 : Calidad WebP (1-100)}
                            {--force : Regenerar archivos .webp aunque ya existan}';

    protected $description = 'Genera versiones .webp optimizadas junto a las imágenes JPG/PNG existentes para que Apache (.htaccess) las sirva automáticamente con mucho menor ancho de banda.';

    public function handle(): int
    {
        if (!ImageOptimizerService::supportsWebp()) {
            $this->error('La extensión PHP GD con soporte WebP no está habilitada en este entorno.');
            return self::FAILURE;
        }

        $subPath = trim((string) $this->option('path'), '/\\');
        $targetDir = $subPath === '' ? public_path() : public_path($subPath);

        if (!is_dir($targetDir)) {
            $this->error("No existe el directorio: {$targetDir}");
            return self::FAILURE;
        }

        $maxDim = max(320, (int) $this->option('max'));
        $quality = max(40, min(95, (int) $this->option('quality')));
        $force = (bool) $this->option('force');

        $this->info("Optimizando imágenes en: {$targetDir} (max={$maxDim}px, calidad={$quality})");

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($targetDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        $processed = 0;
        $skipped = 0;
        $failed = 0;
        $totalOriginalBytes = 0;
        $totalOptimizedBytes = 0;

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $ext = strtolower($file->getExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                continue;
            }

            $sourcePath = $file->getPathname();
            $webpSibling = $sourcePath . '.webp';

            if (!$force && is_file($webpSibling)) {
                $skipped++;
                continue;
            }

            $origSize = filesize($sourcePath) ?: 0;
            $ok = ImageOptimizerService::convertToWebp($sourcePath, $webpSibling, $maxDim, $quality, true);

            if ($ok && is_file($webpSibling)) {
                $newSize = filesize($webpSibling) ?: 0;
                $totalOriginalBytes += $origSize;
                $totalOptimizedBytes += $newSize;
                $processed++;
            } else {
                // Si el WebP no resultó más pequeño o falló la lectura
                if (!is_file($webpSibling)) {
                    $skipped++;
                } else {
                    $failed++;
                }
            }
        }

        $savedBytes = max(0, $totalOriginalBytes - $totalOptimizedBytes);
        $pct = $totalOriginalBytes > 0 ? round(($savedBytes / $totalOriginalBytes) * 100, 1) : 0;

        $this->newLine();
        $this->info("Listo: {$processed} convertidas, {$skipped} omitidas, {$failed} fallidas.");
        $this->info(sprintf(
            'Peso original: %.2f MB -> WebP: %.2f MB (Ahorro: %.2f MB / %.1f%%)',
            $totalOriginalBytes / 1048576,
            $totalOptimizedBytes / 1048576,
            $savedBytes / 1048576,
            $pct
        ));

        return self::SUCCESS;
    }
}
