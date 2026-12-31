<?php

namespace App\Support;

use GdImage;
use Illuminate\Validation\ValidationException;

/**
 * Re-encodes an uploaded photo as WebP: applies the EXIF orientation, scales
 * it down and drops every piece of metadata (EXIF, GPS, camera, comments),
 * because only the pixels are copied into the new file. Anything GD cannot
 * read as JPEG, PNG or WebP is rejected.
 */
class ImageSanitizer
{
    /** Refuse decompression bombs before decoding (width × height). */
    public const MAX_PIXELS = 50_000_000;

    private const QUALITY = 82;

    /**
     * @param  bool  $square  crop to a square (profile pictures)
     * @return array{data: string, width: int, height: int}
     */
    public function sanitize(string $path, int $maxSide, bool $square = false): array
    {
        $info = @getimagesize($path);
        $type = $info[2] ?? null;

        if ($info === false || ! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw $this->invalid();
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['image' => __('This photo is too large.')]);
        }

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            default => @imagecreatefromwebp($path),
        };
        if (! $image instanceof GdImage) {
            throw $this->invalid();
        }

        if ($type === IMAGETYPE_JPEG) {
            $image = $this->orient($image, $path);
        }

        if ($square) {
            $image = $this->crop($image);
        }

        $image = $this->scale($image, $maxSide);

        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, self::QUALITY);
        $data = (string) ob_get_clean();

        return ['data' => $data, 'width' => imagesx($image), 'height' => imagesy($image)];
    }

    /** Turns the pixels the way the camera meant, since the orientation tag is dropped. */
    private function orient(GdImage $image, string $path): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotate = fn (GdImage $img, int $angle): GdImage => imagerotate($img, $angle, 0) ?: $img;

        switch ($orientation) {
            case 2: imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 3: $image = $rotate($image, 180);
                break;
            case 4: imageflip($image, IMG_FLIP_VERTICAL);
                break;
            case 5: $image = $rotate($image, -90);
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 6: $image = $rotate($image, -90);
                break;
            case 7: $image = $rotate($image, 90);
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 8: $image = $rotate($image, 90);
                break;
        }

        return $image;
    }

    /** Largest square: centred, but a third from the top in portrait photos, where the face usually is. */
    private function crop(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $side = min($width, $height);

        $square = imagecrop($image, [
            'x' => intdiv($width - $side, 2),
            'y' => intdiv($height - $side, 3),
            'width' => $side,
            'height' => $side,
        ]);

        return $square instanceof GdImage ? $square : $image;
    }

    private function scale(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $maxSide) {
            return $image;
        }

        $factor = $maxSide / max($width, $height);
        $scaled = imagescale($image, max(1, (int) round($width * $factor)), max(1, (int) round($height * $factor)));

        return $scaled instanceof GdImage ? $scaled : $image;
    }

    private function invalid(): ValidationException
    {
        return ValidationException::withMessages(['image' => __('Choose a photo (JPEG, PNG or WebP).')]);
    }
}
