<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class ImageOptimizerService
{
    /**
     * Guarda una imagen subida optimizándola a formato WebP y redimensionándola
     * si excede el ancho/alto máximo. Si GD/WebP falla o no está disponible,
     * guarda el archivo original sin interrumpir el flujo.
     *
     * @return string Nombre del archivo guardado dentro de $directory
     */
    public static function storeUploadedImage(
        UploadedFile $file,
        string $directory,
        string $baseName,
        int $maxDimension = 1400,
        int $quality = 80
    ): string {
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $originalExt = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $sourcePath = $file->getRealPath();

        // No convertir GIFs para preservar posibles animaciones
        if ($originalExt !== 'gif' && $sourcePath && self::supportsWebp()) {
            $webpName = $baseName . '.webp';
            $destPath = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $webpName;

            if (self::convertToWebp($sourcePath, $destPath, $maxDimension, $quality)) {
                return $webpName;
            }
        }

        $fallbackName = $baseName . '.' . $originalExt;
        $file->move($directory, $fallbackName);

        return $fallbackName;
    }

    /**
     * Guarda datos binarios (por ejemplo decodificados desde base64) optimizándolos
     * a WebP si es posible, o como JPEG si no.
     *
     * @return string Nombre del archivo guardado dentro de $directory
     */
    public static function storeBinaryImage(
        string $binaryData,
        string $directory,
        string $baseName,
        int $maxDimension = 1400,
        int $quality = 80,
        string $fallbackExt = 'jpg'
    ): string {
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'sm_img_');
        if ($tmpPath !== false) {
            file_put_contents($tmpPath, $binaryData);
            try {
                if (self::supportsWebp()) {
                    $webpName = $baseName . '.webp';
                    $destPath = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $webpName;

                    if (self::convertToWebp($tmpPath, $destPath, $maxDimension, $quality)) {
                        return $webpName;
                    }
                }
            } finally {
                @unlink($tmpPath);
            }
        }

        $fallbackName = $baseName . '.' . $fallbackExt;
        file_put_contents(rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $fallbackName, $binaryData);

        return $fallbackName;
    }

    /**
     * Convierte y redimensiona un archivo de imagen a WebP usando PHP GD nativo.
     */
    public static function convertToWebp(
        string $sourcePath,
        string $destPath,
        int $maxDimension = 1400,
        int $quality = 80,
        bool $onlyIfSmaller = false
    ): bool {
        if (!self::supportsWebp() || !is_file($sourcePath)) {
            return false;
        }

        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo || empty($imageInfo[0]) || empty($imageInfo[1])) {
            return false;
        }

        $srcWidth = (int) $imageInfo[0];
        $srcHeight = (int) $imageInfo[1];
        $mime = $imageInfo['mime'] ?? '';

        $srcImage = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default => false,
        };

        if (!$srcImage) {
            return false;
        }

        // Corregir orientación EXIF para fotos tomadas desde celular (JPEG)
        if (($mime === 'image/jpeg' || $mime === 'image/jpg') && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => @imagerotate($srcImage, 180, 0),
                6 => @imagerotate($srcImage, -90, 0),
                8 => @imagerotate($srcImage, 90, 0),
                default => false,
            };
            if ($rotated) {
                imagedestroy($srcImage);
                $srcImage = $rotated;
                $srcWidth = imagesx($srcImage);
                $srcHeight = imagesy($srcImage);
            }
        }

        // Convertir imágenes con paleta (PNG-8) a TrueColor para poder exportar a WebP con transparencia
        if (!imageistruecolor($srcImage)) {
            imagepalettetotruecolor($srcImage);
        }
        imagealphablending($srcImage, true);
        imagesavealpha($srcImage, true);

        // Calcular dimensiones destino manteniendo proporción (nunca agrandar)
        $targetWidth = $srcWidth;
        $targetHeight = $srcHeight;

        if ($maxDimension > 0 && ($srcWidth > $maxDimension || $srcHeight > $maxDimension)) {
            $scale = min($maxDimension / $srcWidth, $maxDimension / $srcHeight);
            $targetWidth = max(1, (int) round($srcWidth * $scale));
            $targetHeight = max(1, (int) round($srcHeight * $scale));
        }

        if ($targetWidth !== $srcWidth || $targetHeight !== $srcHeight) {
            $dstImage = imagecreatetruecolor($targetWidth, $targetHeight);
            if (!$dstImage) {
                imagedestroy($srcImage);
                return false;
            }

            imagealphablending($dstImage, false);
            imagesavealpha($dstImage, true);
            $transparent = imagecolorallocatealpha($dstImage, 0, 0, 0, 127);
            imagefilledrectangle($dstImage, 0, 0, $targetWidth, $targetHeight, $transparent);

            imagecopyresampled(
                $dstImage,
                $srcImage,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $srcWidth,
                $srcHeight
            );

            imagedestroy($srcImage);
            $outputImage = $dstImage;
        } else {
            $outputImage = $srcImage;
        }

        $destDir = dirname($destPath);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $saved = @imagewebp($outputImage, $destPath, $quality);
        imagedestroy($outputImage);

        if (!$saved || !is_file($destPath) || filesize($destPath) === 0) {
            @unlink($destPath);
            return false;
        }

        if ($onlyIfSmaller && filesize($destPath) >= filesize($sourcePath)) {
            @unlink($destPath);
            return false;
        }

        return true;
    }

    public static function supportsWebp(): bool
    {
        return extension_loaded('gd') && function_exists('imagewebp');
    }
}
