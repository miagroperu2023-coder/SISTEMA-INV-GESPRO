<?php

namespace App\Services;

use RuntimeException;

class OptimizadorImagen
{
    // lado máximo (px) y calidad de cada versión
    private const PRINCIPAL_PX = 1000;
    private const PRINCIPAL_CALIDAD = 75;
    private const MINIATURA_PX = 480;
    private const MINIATURA_CALIDAD = 70;

    // Lee una foto (JPG, PNG o WebP) y guarda dos versiones WebP: principal y miniatura.
    public static function guardarVersiones(string $origen, string $destinoPrincipal, string $destinoMiniatura): void
    {
        @ini_set('memory_limit', '256M');

        $info = @getimagesize($origen);

        if ($info === false) {
            throw new RuntimeException('El archivo no es una imagen válida.');
        }

        [$ancho, $alto, $tipo] = $info;

        // protege al servidor de fotos gigantes (más de ~40 megapíxeles)
        if ($ancho * $alto > 40000000) {
            throw new RuntimeException('La foto es demasiado grande.');
        }

        $imagen = match ($tipo) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($origen),
            IMAGETYPE_PNG => @imagecreatefrompng($origen),
            IMAGETYPE_WEBP => @imagecreatefromwebp($origen),
            default => false,
        };

        if (!$imagen) {
            throw new RuntimeException('Formato de imagen no soportado.');
        }

        // las fotos de celular guardan la rotación en datos EXIF: se corrige aquí
        if ($tipo === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($origen);
            $orientacion = $exif['Orientation'] ?? 1;

            $angulo = match ($orientacion) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angulo !== 0) {
                $rotada = imagerotate($imagen, $angulo, 0);

                if ($rotada) {
                    $imagen = $rotada;
                }
            }
        }

        self::reducirYGuardar($imagen, $destinoPrincipal, self::PRINCIPAL_PX, self::PRINCIPAL_CALIDAD);
        self::reducirYGuardar($imagen, $destinoMiniatura, self::MINIATURA_PX, self::MINIATURA_CALIDAD);
    }

    private static function reducirYGuardar(\GdImage $imagen, string $destino, int $maxLado, int $calidad): void
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);

        // nunca agranda: si la foto ya es más chica, se queda igual
        $escala = min($maxLado / $ancho, $maxLado / $alto, 1);
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

        // conserva la transparencia (PNG o WebP con fondo transparente)
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagefill($lienzo, 0, 0, imagecolorallocatealpha($lienzo, 255, 255, 255, 127));

        imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        if (!imagewebp($lienzo, $destino, $calidad)) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }
    }
}