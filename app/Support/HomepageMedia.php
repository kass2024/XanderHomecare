<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HomepageMedia
{
    public const IMAGE_RULES = [
        'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=4500,max_height=4500',
    ];

    public function storeImage(UploadedFile $upload, string $field): string
    {
        $image = @imagecreatefromstring(file_get_contents($upload->getPathname()));
        if (! $image) {
            throw ValidationException::withMessages([$field => 'Select a readable JPEG, PNG, or WebP photo.']);
        }

        if ($upload->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($upload->getPathname())['Orientation'] ?? 1;
            if (in_array($orientation, [2, 4, 5, 7])) {
                imageflip($image, in_array($orientation, [2, 5, 7]) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
            }
            if (in_array($orientation, [3, 5, 6, 7, 8])) {
                $image = imagerotate($image, match ($orientation) {
                    3 => 180, 5, 8 => 90, default => 270,
                }, 0);
            }
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = min(1, 1600 / max($width, $height));
        if ($ratio < 1) {
            $image = imagescale($image, max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));
        }
        $disk = Storage::disk('local');
        $disk->makeDirectory('home-content');
        $path = 'home-content/'.Str::uuid().'.webp';

        if (! $image || ! @imagewebp($image, $disk->path($path), 86) || ! $disk->exists($path) || ! $disk->size($path)) {
            $disk->delete($path);
            throw ValidationException::withMessages([$field => 'The photo could not be saved. Please try again.']);
        }

        return $path;
    }

    public function storeVideo(UploadedFile $upload): string
    {
        $path = $upload->storeAs('home-content', Str::uuid().'.mp4', 'local');
        if (! $path) {
            throw ValidationException::withMessages(['video_upload' => 'The video could not be saved. Please try again.']);
        }

        return $path;
    }

    public function remove(?string $path): void
    {
        if ($path && str_starts_with($path, 'home-content/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
