<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaStorage
{
    public function store(UploadedFile $file, ?string $alt): Media
    {
        $mime = $file->getMimeType();
        $width = null;
        $height = null;
        if (str_starts_with($mime, 'image/')) {
            $info = getimagesize($file->getPathname());
            if (! $info || $info[0] * $info[1] > 24000000) {
                throw ValidationException::withMessages(['files' => 'Images must be smaller than 24 megapixels.']);
            }
            $image = imagecreatefromstring(file_get_contents($file->getPathname()));
            if (! $image) {
                throw ValidationException::withMessages(['files' => 'This image could not be processed.']);
            }
            $scale = min(1, 2400 / max($info[0], $info[1]));
            $width = (int) round($info[0] * $scale);
            $height = (int) round($info[1] * $scale);
            $resized = imagecreatetruecolor($width, $height);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
            $format = function_exists('imagewebp') ? 'webp' : 'png';
            ob_start();
            try {
                $encoded = $format === 'webp'
                    ? imagewebp($resized, null, 85)
                    : imagepng($resized, null, 6);
                $bytes = ob_get_contents();
            } finally {
                ob_end_clean();
                imagedestroy($image);
                imagedestroy($resized);
            }
            if (! $encoded || ! is_string($bytes) || $bytes === '') {
                throw ValidationException::withMessages(['files' => 'This image could not be processed.']);
            }
            $path = 'media/'.Str::uuid().'.'.$format;
            Storage::disk('local')->put($path, $bytes);
            $mime = 'image/'.$format;
        } else {
            $path = $file->store('media', 'local');
        }
        try {
            return Media::create(['name' => mb_substr(basename($file->getClientOriginalName()), 0, 255), 'path' => $path, 'mime_type' => $mime, 'size' => Storage::disk('local')->size($path), 'width' => $width, 'height' => $height, 'alt' => $alt, 'disk' => 'local']);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }
}
