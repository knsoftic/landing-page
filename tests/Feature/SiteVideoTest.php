<?php

namespace Tests\Feature;

use App\Builder\Document;
use App\Builder\Renderer;
use App\Builder\Stock;
use App\Models\Site;
use App\Models\SiteVideo;
use App\Models\User;
use App\Support\Film;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteVideoTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        $this->site = User::factory()->create()->sites()->create(['subdomain' => 'films']);
        $this->actingAs($this->site->user);
    }

    /** The smallest file that looks like an MP4 video with this kind of track. */
    private function mp4(string $track = 'avc1'): string
    {
        $box = fn (string $type, string $inside) => pack('N', strlen($inside) + 8).$type.$inside;

        // The words in the picture data must not count, only the ones in the index.
        return $box('ftyp', 'isom'.pack('N', 512).'isomiso2mp41').$box('mdat', str_repeat('hvc1', 20)).$box('moov', $box('trak', $track.str_repeat("\0", 40)));
    }

    /** A real file, because Laravel's fake ones report the kind that fits their name. */
    private function file(string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'film');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, 'my film.mp4', 'video/mp4', null, true);
    }

    private function upload(string $content, array $change = [])
    {
        return $this->postJson("/services/{$this->site->id}/videos", $change + [
            'video' => $this->file($content),
            'poster' => UploadedFile::fake()->image('poster.png', 640, 360),
        ]);
    }

    private function save(string $file, int $version)
    {
        $document = Document::clean(['pages' => [['sections' => [['columns' => [['blocks' => [['type' => 'video', 'file' => $file]]]]]]]]], $this->site->id);

        return $this->putJson("/services/{$this->site->id}/builder", ['document' => $document, 'version' => $version, 'page' => $document['pages'][0]['id']]);
    }

    public function test_a_person_uploads_shows_and_deletes_a_video(): void
    {
        $this->post("/services/{$this->site->id}/builder", ['template' => 'blank'])->assertRedirect();
        $video = $this->upload($this->mp4())->assertCreated()->json();
        $this->assertMatchesRegularExpression("~\\A/media/{$this->site->id}/[a-z0-9]{20}-640x360\\.mp4\\z~", $video['url']);
        Storage::disk('media')->assertExists([substr($video['url'], 7), substr($video['poster'], 7)]);
        $this->get("/services/{$this->site->id}/builder")->assertOk()->assertSee(basename($video['url']));

        $answer = $this->save($video['url'], 1)->assertOk();
        $this->assertStringContainsString($video['url'], $answer->json('html'));
        $this->deleteJson($video['remove'])->assertUnprocessable();

        // Other people cannot delete it, and other websites cannot show it.
        $other = User::factory()->create()->sites()->create(['subdomain' => 'other']);
        $this->actingAs($other->user)->deleteJson($video['remove'])->assertForbidden();
        $this->deleteJson("/services/{$other->id}/videos/{$video['id']}")->assertNotFound();
        $this->assertFalse(Document::isVideo($video['url'], $other->id));

        $this->actingAs($this->site->user);
        $this->save('', 2)->assertOk();
        $this->deleteJson($video['remove'])->assertNoContent();
        $this->assertSame([], Storage::disk('media')->allFiles());
        $this->assertSame(0, SiteVideo::count());
    }

    public function test_files_that_are_not_good_videos_are_refused(): void
    {
        $this->upload('<?php echo 1;')->assertUnprocessable();
        $this->upload('<html><video></html>')->assertUnprocessable();
        $this->upload($this->mp4(), ['poster' => UploadedFile::fake()->createWithContent('a.png', 'no picture')])->assertUnprocessable();
        $this->upload($this->mp4(), ['poster' => null])->assertUnprocessable();
        $this->upload($this->mp4(), ['video' => UploadedFile::fake()->create('big.mp4', 41 * 1024, 'video/mp4')])->assertUnprocessable()->assertJsonFragment(['message' => 'This video is larger than 40 MB. Make it shorter or smaller first.']);
        foreach (['hvc1', 'hev1'] as $track) {
            $this->assertStringContainsString('WhatsApp', $this->upload($this->mp4($track))->assertUnprocessable()->json('message'));
        }
        $this->assertSame([], Storage::disk('media')->allFiles());

        for ($i = 0; $i < 10; $i++) {
            $this->site->videos()->create(['path' => "{$this->site->id}/{$i}-1x1.mp4", 'bytes' => 1]);
        }
        $this->upload($this->mp4())->assertUnprocessable();
    }

    public function test_broken_video_files_do_not_stop_the_server(): void
    {
        foreach (['', 'abc', pack('N', 1).'moov', pack('N', 0).'free', pack('N', 4).'free', pack('N', 1).'mdat'.pack('J', 9), pack('N', 99999999).'moov'] as $content) {
            $this->assertFalse(Film::isHevc($this->file($content)->getRealPath()));
        }
    }

    public function test_ready_videos_exist_and_nothing_else_is_shown(): void
    {
        foreach (Stock::videos() as $url => $about) {
            $this->assertFileExists(public_path($url));
            $this->assertFileExists(public_path(SiteVideo::poster($url)));
            $this->assertSame([720, 720], SiteVideo::size($url));
            $this->assertTrue(Document::isVideo($url, 1));
        }
        foreach (['/stock/none-1x1.mp4', 'https://example.com/a-1x1.mp4', '/media/1/../2/a-1x1.mp4', '/media/1/a.mp4', '/media/12/a-1x1.mp4', "/media/1/a-1x1.mp4\n", '/media/1/a-1x1.mp4"onerror="x'] as $wrong) {
            $this->assertFalse(Document::isVideo($wrong, 1), $wrong);
        }
    }

    public function test_how_a_video_is_shown(): void
    {
        $show = function (array $block, bool $editing = false, string $language = 'en') {
            $document = Document::clean(['settings' => ['language' => $language], 'pages' => [['sections' => [['columns' => [['blocks' => [['type' => 'video'] + $block]]]]]]]], 1);
            app()->setLocale($language);

            return view('site.page', ['r' => new Renderer($document, $document['pages'][0], $editing)])->render();
        };
        $file = Stock::video('film-phone');

        $html = $show(['file' => $file, 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'title' => 'My "film"', 'glow' => true]);
        $this->assertStringContainsString('autoplay muted loop', $html);
        $this->assertStringContainsString('aria-label="My &quot;film&quot;"', $html);
        $this->assertStringContainsString('--w:720;--h:720', $html);
        $this->assertStringContainsString('film--glow', $html);
        $this->assertStringNotContainsString('youtube-nocookie', $html);

        $html = $show(['file' => $file, 'auto' => false, 'ratio' => '9-16']);
        $this->assertStringContainsString(' controls', $html);
        $this->assertStringNotContainsString('autoplay', $html);
        $this->assertStringContainsString('--w:9;--h:16', $html);

        $this->assertStringContainsString('aria-label="آواز"', $show(['file' => $file], false, 'ur'));
        $this->assertStringContainsString('Choose a video', $show([], true));
        $this->assertStringNotContainsString('<video', $show([]));
    }
}
