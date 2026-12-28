<?php

namespace App\Http\Controllers;

use App\Models\HomepageItem;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HomepageController
{
    public function show(SiteSetting $site): View
    {
        return $this->render($site);
    }

    public function preview(string $type, HomepageItem $item, SiteSetting $site): View
    {
        abort_unless($item->type === $type, 404);

        return $this->render($site, $item);
    }

    private function render(SiteSetting $site, ?HomepageItem $preview = null): View
    {
        $items = HomepageItem::query()->live()->orderBy('position')->orderBy('id')->get()->groupBy('type');
        if ($preview) {
            $matching = $items->get($preview->type, collect())->reject(fn (HomepageItem $item) => $item->is($preview));
            $items->put($preview->type, $matching->prepend($preview));
        }

        return view('pages.home', [
            'site' => $site,
            'items' => $items,
            'copy' => $site->homepageCopy(),
            'preview' => $preview,
        ]);
    }

    public function update(HomepageItem $item): View
    {
        abort_unless($item->type === 'update' && $item->publicationStatus() === 'Published', 404);

        return view('pages.update', ['update' => $item]);
    }

    public function media(HomepageItem $item, string $field, string $file): BinaryFileResponse
    {
        $admin = request()->user()?->is_admin;
        $path = $item->{$field};
        abort_unless(($admin || $item->publicationStatus() === 'Published') && $path === 'home-content/'.$file, 404);
        if ($field === 'video' && ! $admin) {
            abort_unless(app(SiteSetting::class)->setting('video_enabled'), 404);
        }
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $field === 'image' ? 'image/webp' : 'video/mp4',
            'Cache-Control' => $admin ? 'private, no-store' : 'public, no-cache',
        ]);
    }

    public function photo(SiteSetting $site, string $field, string $file): BinaryFileResponse
    {
        $path = 'home-content/'.$file;
        abort_unless(($site->setting('homepage_photos')[$field] ?? null) === $path, 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=120',
        ]);
    }
}
