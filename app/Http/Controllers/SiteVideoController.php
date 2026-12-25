<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Site;
use App\Models\SiteVideo;
use App\Support\Film;
use App\Support\Picture;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SiteVideoController extends Controller
{
    public const MAX_MEGABYTES = 40;

    private const MAX_VIDEOS = 10;

    /** The browser sends the video together with a picture of its beginning, because the server has no video program. */
    public function store(Request $request, Site $site): JsonResponse
    {
        $request->validate([
            'video' => ['required', 'file', 'max:'.self::MAX_MEGABYTES * 1024, 'mimetypes:video/mp4,video/x-m4v,video/quicktime,video/3gpp,video/webm'],
            'poster' => ['required', 'file', 'max:5120', 'mimes:jpg,png,webp', 'dimensions:max_width=2000,max_height=2000'],
        ], [
            'video.max' => 'This video is larger than '.self::MAX_MEGABYTES.' MB. Make it shorter or smaller first.',
            'video.uploaded' => 'This video is larger than '.self::MAX_MEGABYTES.' MB. Make it shorter or smaller first.',
            'video.mimetypes' => 'Use an MP4 or WebM video.',
            'poster.*' => 'This video could not be read. Try an MP4 video.',
        ]);
        $file = $request->file('video');
        if (Film::isHevc($file->getRealPath())) {
            throw ValidationException::withMessages(['video' => 'This video is in the iPhone format HEVC, which many phones cannot play. Send it to yourself on WhatsApp and use that copy.']);
        }
        if ($site->videos()->count() >= self::MAX_VIDEOS) {
            throw ValidationException::withMessages(['video' => 'You have '.self::MAX_VIDEOS.' videos. Delete one you do not use.']);
        }
        $poster = Picture::convert($request->file('poster')->getRealPath()) ?? throw ValidationException::withMessages(['poster' => 'This video could not be read. Try an MP4 video.']);
        [$width, $height] = getimagesizefromstring($poster);

        $name = Str::lower(Str::random(20))."-{$width}x{$height}.".($file->getMimeType() === 'video/webm' ? 'webm' : 'mp4');
        $path = Storage::disk('media')->putFileAs((string) $site->id, $file, $name);
        Storage::disk('media')->put(SiteVideo::poster($path), $poster);

        Activity::record('video.added', $site->user, $site);

        return response()->json(self::describe($site->videos()->create(['path' => $path, 'bytes' => $file->getSize()])), 201);
    }

    public function destroy(Site $site, SiteVideo $video): JsonResponse
    {
        if (str_contains($site->getRawOriginal('draft').$site->getRawOriginal('published'), basename($video->path))) {
            return response()->json(['message' => 'This video is still on your website. Remove it there and publish first.'], 422);
        }
        $video->delete();

        return response()->json(null, 204);
    }

    /** @return array{id: int, url: string, poster: string, remove: string} */
    public static function describe(SiteVideo $video): array
    {
        return [
            'id' => $video->id,
            'url' => $video->url(),
            'poster' => SiteVideo::poster($video->url()),
            'remove' => route('builder.videos.destroy', [$video->site_id, $video]),
        ];
    }
}
