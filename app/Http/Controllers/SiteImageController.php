<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Site;
use App\Models\SiteImage;
use App\Support\Picture;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SiteImageController extends Controller
{
    private const MAX_IMAGES = 300;

    public function store(Request $request, Site $site): JsonResponse
    {
        $request->validate(
            ['image' => ['required', 'file', 'max:10240', 'mimes:jpg,png,webp,gif', 'dimensions:max_width=4000,max_height=4000']],
            [
                'image.mimes' => 'Use a JPG, PNG, WebP or GIF picture.',
                'image.max' => 'This picture is larger than 10 MB.',
                'image.dimensions' => 'This picture is larger than 4000 pixels.',
                'image.uploaded' => 'This picture is too large.',
            ],
        );
        if ($site->images()->count() >= self::MAX_IMAGES) {
            throw ValidationException::withMessages(['image' => 'You have '.self::MAX_IMAGES.' pictures. Delete some you do not use.']);
        }

        $path = $site->id.'/'.Str::lower(Str::random(20)).'.webp';
        $size = Picture::store($request->file('image')->getRealPath(), $path);
        if (! $size) {
            throw ValidationException::withMessages(['image' => 'This picture could not be read. Try another one.']);
        }

        Activity::record('picture.added', $site->user, $site, together: true);

        return response()->json(self::describe($site->images()->create(['path' => $path] + $size)), 201);
    }

    public function destroy(Site $site, SiteImage $image): JsonResponse
    {
        // Compares the file name, because slashes are written differently inside the stored document.
        $name = basename($image->path);
        if ($site->products()->where('images', 'like', "%{$name}%")->exists()) {
            return response()->json(['message' => 'A product of your store shows this picture. Remove it there first.'], 422);
        }
        if (str_contains($site->getRawOriginal('draft').$site->getRawOriginal('published'), $name)) {
            return response()->json(['message' => 'This picture is still on your website. Remove it there and publish first.'], 422);
        }

        $image->delete();

        return response()->json(null, 204);
    }

    /** @return array{id: int, url: string, small: string, remove: string} */
    public static function describe(SiteImage $image): array
    {
        return [
            'id' => $image->id,
            'url' => $image->url(),
            'small' => SiteImage::small($image->url()),
            'remove' => route('builder.images.destroy', [$image->site_id, $image]),
        ];
    }
}
