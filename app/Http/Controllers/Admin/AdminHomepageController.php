<?php

namespace App\Http\Controllers\Admin;

use App\Models\HomepageItem;
use App\Models\SiteSetting;
use App\Support\HomepageLink;
use App\Support\HomepageMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AdminHomepageController
{
    public function layout(SiteSetting $site): View
    {
        return view('admin.homepage.layout', [
            'site' => $site,
            'copy' => $site->homepageCopy(),
            'groups' => config('homepage.copy'),
            'sections' => config('homepage.sections'),
        ]);
    }

    public function saveLayout(Request $request, HomepageMedia $media): RedirectResponse
    {
        $keys = array_keys(app(SiteSetting::class)->homepageCopy());
        $sections = array_keys(config('homepage.sections'));
        $rules = [
            'copy' => ['required', 'array:'.implode(',', $keys), 'required_array_keys:'.implode(',', $keys)],
            'sections' => ['required', 'array:'.implode(',', $sections), 'required_array_keys:'.implode(',', $sections)],
            'sections.*' => 'required|boolean',
            'poster' => [...HomepageMedia::IMAGE_RULES, 'prohibits:restore_poster'],
            'approach' => [...HomepageMedia::IMAGE_RULES, 'prohibits:restore_approach'],
            'restore_poster' => 'sometimes|accepted',
            'restore_approach' => 'sometimes|accepted',
        ];
        foreach ($keys as $key) {
            $rules['copy.'.$key] = str_ends_with($key, '_url')
                ? ['required', 'string', 'max:500', new HomepageLink]
                : ['required', 'string', 'max:'.(str_ends_with($key, '_intro') || $key === 'coverage_places' ? 650 : 180)];
        }

        $data = $request->validate($rules);
        $new = [];
        try {
            foreach (['poster', 'approach'] as $field) {
                if ($upload = $request->file($field)) {
                    $new[$field] = $media->storeImage($upload, $field);
                } elseif (isset($data['restore_'.$field])) {
                    $new[$field] = null;
                }
            }

            $previous = DB::transaction(function () use ($data, $new): array {
                $site = SiteSetting::query()->lockForUpdate()->findOrFail(SiteSetting::ID);
                $photos = $site->setting('homepage_photos') ?? [];
                $site->update(['content' => array_replace($site->content, [
                    'homepage_copy' => $data['copy'],
                    'homepage_sections' => $data['sections'],
                    'homepage_photos' => array_replace($photos, $new),
                ])]);

                return array_intersect_key($photos, $new);
            }, 3);
        } catch (Throwable $error) {
            foreach ($new as $path) {
                $media->remove($path);
            }
            throw $error;
        }

        foreach ($previous as $path) {
            $media->remove($path);
        }

        return back()->with('status', 'Homepage layout published.');
    }

    public function index(string $type): View
    {
        return view('admin.homepage.index', [
            'type' => $type,
            'items' => HomepageItem::where('type', $type)->orderBy('position')->orderBy('id')->paginate(15),
        ]);
    }

    public function edit(string $type, ?HomepageItem $item = null): View
    {
        abort_if($item && $item->type !== $type, 404);

        return view('admin.homepage.edit', [
            'type' => $type,
            'item' => $item ?? new HomepageItem(['position' => 10]),
        ]);
    }

    public function save(Request $request, HomepageMedia $media, string $type, ?HomepageItem $item = null): RedirectResponse
    {
        abort_if($item && $item->type !== $type, 404);
        $rules = [
            'title' => 'required|string|max:150',
            'position' => 'required|integer|min:1|max:999',
            'published' => 'required|boolean',
            'publish_from' => 'nullable|date_format:Y-m-d\TH:i',
            'publish_until' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($request->filled('publish_from'), 'after:publish_from')],
        ];
        if ($type !== 'scene') {
            $rules['summary'] = [$type === 'faq' ? 'required' : 'nullable', 'string', 'max:650'];
        }
        if (in_array($type, ['banner', 'update', 'photo'], true)) {
            $rules['url'] = ['nullable', 'string', 'max:500', new HomepageLink];
        }
        if (in_array($type, ['banner', 'update'], true)) {
            $rules['label'] = 'nullable|string|max:50';
        }
        if (in_array($type, ['banner', 'photo'], true)) {
            $rules['link_label'] = 'nullable|required_with:url|string|max:50';
        }
        if (in_array($type, ['banner', 'update', 'photo', 'scene'], true)) {
            $rules['image_upload'] = HomepageMedia::IMAGE_RULES;
            $rules['image_alt'] = 'nullable|required_with:image_upload|string|max:180';
        }
        if ($type === 'update') {
            $rules['event_date'] = 'nullable|date_format:Y-m-d';
        }
        if ($type === 'scene') {
            $rules['video_upload'] = 'nullable|file|mimetypes:video/mp4|max:24576';
            $rules['seconds'] = 'required|integer|min:3|max:25';
        }

        $data = $request->validate($rules);
        if ($type === 'scene' && ! $item?->video && ! $request->hasFile('video_upload')) {
            throw ValidationException::withMessages(['video_upload' => 'Choose an MP4 video for this scene.']);
        }
        if ($type === 'photo' && ! $item?->image && ! $request->hasFile('image_upload')) {
            throw ValidationException::withMessages(['image_upload' => 'Choose a photo for this story.']);
        }

        $data = Arr::except($data, ['image_upload', 'video_upload']);
        foreach (['publish_from', 'publish_until'] as $field) {
            $data[$field] = isset($data[$field])
                ? Carbon::createFromFormat('!Y-m-d\TH:i', $data[$field], config('homepage.timezone'))->utc()
                : null;
        }

        $new = [];
        try {
            if ($image = $request->file('image_upload')) {
                $new['image'] = $media->storeImage($image, 'image_upload');
            }
            if ($video = $request->file('video_upload')) {
                $new['video'] = $media->storeVideo($video);
            }

            [$saved, $previous] = DB::transaction(function () use ($item, $data, $new, $type): array {
                $record = $item ? HomepageItem::query()->lockForUpdate()->findOrFail($item->id) : new HomepageItem(['type' => $type]);
                $previous = array_intersect_key($record->only(['image', 'video']), $new);
                $record->fill($data + $new)->save();

                return [$record, $previous];
            }, 3);
        } catch (Throwable $error) {
            foreach ($new as $path) {
                $media->remove($path);
            }
            throw $error;
        }

        foreach ($previous as $path) {
            $media->remove($path);
        }

        return redirect()->route('admin.homepage.edit', [$type, $saved])->with('status', 'Homepage item saved.');
    }

    public function delete(HomepageMedia $media, string $type, HomepageItem $item): RedirectResponse
    {
        abort_unless($item->type === $type, 404);
        $paths = DB::transaction(function () use ($item): array {
            $item = HomepageItem::query()->lockForUpdate()->findOrFail($item->id);
            $paths = $item->only(['image', 'video']);
            $item->delete();

            return $paths;
        }, 3);

        foreach ($paths as $path) {
            $media->remove($path);
        }

        return redirect()->route('admin.homepage.items', $type)->with('status', 'Homepage item removed.');
    }
}
