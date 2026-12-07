<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Зображення сторінки «Про нас»: квадратні фото людей і тварин та логотипи партнерів.
 * Як і фото тварин, файли перекодовуються без метаданих EXIF (геолокація з телефона не публікується).
 */
class AboutImages
{
    /** Фото для картки: квадрат 600×600, обрізаний по центру. */
    public function storePhoto(UploadedFile $file): string
    {
        $image = Image::decodePath($file->getRealPath())->orient()->cover(600, 600);
        $path = 'about/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, (string) $image->encode(new JpegEncoder(quality: 82, strip: true)));

        return $path;
    }

    /** Логотип: не більше 480×240 зі збереженням пропорцій і прозорості (WebP). */
    public function storeLogo(UploadedFile $file): string
    {
        $image = Image::decodePath($file->getRealPath())->scaleDown(480, 240);
        $path = 'partners/'.Str::uuid().'.webp';
        Storage::disk('public')->put($path, (string) $image->encode(new WebpEncoder(quality: 90, strip: true)));

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
