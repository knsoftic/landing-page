<?php

namespace Tests\Feature;

use App\Builder\Document;
use App\Builder\Icons;
use App\Builder\Link;
use App\Builder\Presets;
use App\Builder\Renderer;
use App\Builder\RichText;
use App\Builder\Schema;
use App\Builder\Stock;
use App\Builder\Templates;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BuilderTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        $this->owner = User::factory()->create();
        $this->site = $this->owner->sites()->create(['subdomain' => 'my-shop']);
    }

    private function start(string $template = 'business'): array
    {
        $this->actingAs($this->owner)->post("/services/{$this->site->id}/builder", ['template' => $template])->assertRedirect();

        return $this->site->refresh()->draft;
    }

    private function save(array $document, int $version = 1)
    {
        return $this->putJson($this->main('/builder'), ['document' => $document, 'version' => $version, 'page' => $document['pages'][0]['id'] ?? 'x']);
    }

    /** The test client stays on the last host, so the main site needs its full address after a subdomain. */
    private function main(string $path): string
    {
        return config('app.url')."/services/{$this->site->id}{$path}";
    }

    public function test_only_the_owner_can_use_the_builder(): void
    {
        $this->start();
        $url = "/services/{$this->site->id}";

        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $other) {
            $this->actingAs($other);
            $this->get("{$url}/builder")->assertForbidden();
            $this->get("{$url}/builder/canvas")->assertForbidden();
            $this->get("{$url}/preview")->assertForbidden();
            $this->save($this->site->draft)->assertForbidden();
            $this->postJson("{$url}/publish", ['version' => 1])->assertForbidden();
            $this->delete("{$url}/changes")->assertForbidden();
            $this->postJson("{$url}/images", ['image' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        }

        $this->post('/logout');
        $this->get("{$url}/builder")->assertRedirect('/login');
        $this->assertSame(0, $this->site->images()->count());
    }

    public function test_a_person_picks_a_design_changes_it_and_publishes(): void
    {
        $this->actingAs($this->owner)->get("/services/{$this->site->id}/builder")->assertOk()->assertSee('Choose a design');
        $document = $this->start();
        $this->get("/services/{$this->site->id}/builder")->assertOk()->assertSee('builder-data', false);
        $this->get('https://my-shop.hiringpost.site/')->assertOk()->assertSee('This website is being built');

        $document['pages'][0]['sections'][0]['columns'][0]['blocks'][0]['text'] = 'Fresh cakes & bread';
        $this->save($document)->assertOk()->assertJson(['version' => 2, 'changed' => true])
            ->assertJsonPath('document.pages.0.sections.0.columns.0.blocks.0.text', 'Fresh cakes & bread');

        $this->get($this->main('/preview'))->assertOk()->assertSee('Fresh cakes & bread')->assertDontSee('data-id', false);
        $this->get('https://my-shop.hiringpost.site/')->assertDontSee('Fresh cakes');

        $this->postJson($this->main('/publish'), ['version' => 1])->assertConflict();
        $this->postJson($this->main('/publish'), ['version' => 2])->assertOk();

        $this->get('https://my-shop.hiringpost.site/')->assertOk()->assertSee('Fresh cakes & bread')
            ->assertDontSee('data-id', false)->assertDontSee('Choose a picture')->assertDontSee('noindex')
            ->assertCookieMissing(config('session.cookie'));
        $this->get(config('app.url').'/services')->assertSee('Online, last published');
    }

    public function test_an_older_window_cannot_overwrite_newer_changes(): void
    {
        $document = $this->start('blank');

        $this->save($document, 1)->assertOk();
        $this->save($document, 1)->assertConflict();
        $this->save($document, 2)->assertOk();

        // Starting again from a second window keeps the website.
        $this->start('food');
        $this->assertSame(3, $this->site->draft_version);
        $this->assertSame([], $this->site->draft['pages'][0]['sections']);
    }

    public function test_pages_of_a_website_have_their_own_address(): void
    {
        $this->start('portfolio');
        $this->postJson("/services/{$this->site->id}/publish", ['version' => 1])->assertOk();

        $this->get('https://my-shop.hiringpost.site/about')->assertOk()->assertSee('<title>About · My Shop</title>', false)->assertSee('href="/contact"', false);
        $this->get('https://my-shop.hiringpost.site/About/')->assertOk();
        $this->get('https://my-shop.hiringpost.site/nothing')->assertNotFound()->assertSee('This page does not exist')->assertSee('My Shop');
        $this->get($this->main('/preview/about'))->assertOk()->assertSee("href=\"/services/{$this->site->id}/preview/contact\"", false);
    }

    public function test_changes_can_be_dropped(): void
    {
        $document = $this->start();
        $this->postJson("/services/{$this->site->id}/publish", ['version' => 1])->assertOk();
        $document['header']['name'] = 'Wrong name';
        $this->save($document)->assertOk();
        $this->assertTrue($this->site->refresh()->hasUnpublishedChanges());

        $this->delete("/services/{$this->site->id}/changes")->assertRedirect();

        $this->assertFalse($this->site->refresh()->hasUnpublishedChanges());
        $this->assertSame(3, $this->site->draft_version);
        $this->assertSame('My Shop', $this->site->draft['header']['name']);
    }

    public function test_nothing_dangerous_gets_into_a_website(): void
    {
        $document = $this->start('blank');
        $bad = '"><script>alert(1)</script>';
        $document['theme']['accent'] = 'red;} body{display:none';
        $document['theme']['headingFont'] = $bad;
        $document['header'] = ['show' => true, 'name' => $bad, 'logo' => 'https://evil.example/a.png', 'links' => [['text' => 'x', 'link' => 'javascript:alert(1)']], 'background' => 'url(//evil.example)'];
        $document['settings'] = ['title' => $bad, 'icon' => '/media/999/abc.webp', 'language' => $bad];
        $document['pages'] = [['id' => $bad, 'title' => $bad, 'sections' => [['anchor' => $bad, 'layout' => 'x', 'columns' => [['blocks' => [
            ['type' => 'heading', 'level' => 'script', 'text' => $bad, 'color' => 'expression(1)'],
            ['type' => 'text', 'html' => "<img src=x onerror=alert(1)><p onclick=alert(1)>Hello</p>{$bad}<svg onload=alert(1)>"],
            ['type' => 'button', 'text' => 'Go', 'link' => " java\tscript:alert(1)"],
            ['type' => 'video', 'url' => 'https://evil.example/embed/aaaaaaaaaaa'],
            ['type' => '../../secret'],
            ['type' => 'icon', 'icon' => $bad],
            'not a block',
        ]]]]]]];

        $answer = $this->save($document)->assertOk();
        $blocks = $answer->json('document.pages.0.sections.0.columns.0.blocks');
        $page = $this->get("/services/{$this->site->id}/preview")->assertOk();

        $this->assertCount(5, $blocks);
        $this->assertSame('h2', $blocks[0]['level']);
        $this->assertSame('<p>Hello</p><p>&quot;&gt;</p>', $blocks[1]['html']);
        $this->assertSame('', $blocks[2]['link']);
        $this->assertSame('#4338ca', $answer->json('document.theme.accent'));
        $this->assertSame('', $answer->json('document.header.logo'));
        $this->assertSame('', $answer->json('document.settings.icon'));
        foreach (['<script>alert', 'onerror', 'onclick', 'onload', 'javascript:', 'evil.example', 'expression'] as $text) {
            $page->assertDontSee($text, false);
            $this->assertStringNotContainsString($text, $answer->json('html'));
        }
        $this->assertStringContainsString("default-src 'none'; script-src http", $page->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("script-src 'none'", $this->get("/services/{$this->site->id}/builder/canvas")->headers->get('Content-Security-Policy'));
        $this->get("/services/{$this->site->id}/builder")->assertDontSee('<script>alert', false);
    }

    public function test_wrong_data_does_not_break_the_builder(): void
    {
        $this->start('blank');

        foreach ([[], ['pages' => 'x'], ['pages' => [['sections' => [['columns' => 'x'], 5]]], 'theme' => 7], ['header' => ['links' => ['a', ['text' => ['b']]]]]] as $i => $document) {
            $this->putJson("/services/{$this->site->id}/builder", ['document' => $document ?: ['x' => 1], 'version' => $i + 1, 'page' => 'x'])->assertOk();
        }
        $this->putJson("/services/{$this->site->id}/builder", ['document' => ['x' => str_repeat('a', 1_600_000)], 'version' => 5, 'page' => 'x'])->assertStatus(413);
    }

    public function test_pictures_are_drawn_again_and_belong_to_one_website(): void
    {
        $document = $this->start('blank');
        $url = "/services/{$this->site->id}/images";

        $image = $this->postJson($url, ['image' => UploadedFile::fake()->image('photo.jpg', 2400, 1200)])->assertCreated()->json();
        $path = substr($image['url'], strlen('/media/'));
        $large = getimagesizefromstring(Storage::disk('media')->get($path));
        $small = getimagesizefromstring(Storage::disk('media')->get(str_replace('.webp', '-s.webp', $path)));
        $this->assertSame([1800, 900, 'image/webp'], [$large[0], $large[1], $large['mime']]);
        $this->assertSame([800, 400], [$small[0], $small[1]]);

        $this->postJson($url, ['image' => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])->assertUnprocessable();
        $this->postJson($url, ['image' => UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')])->assertUnprocessable();
        $this->postJson($url, ['image' => UploadedFile::fake()->image('big.png', 4100, 10)])->assertUnprocessable();

        // A picture in use stays, also when only the draft uses it.
        $document['header']['logo'] = $image['url'];
        $this->save($document)->assertOk()->assertJsonPath('document.header.logo', $image['url']);
        $this->deleteJson($image['remove'])->assertUnprocessable();

        $other = User::factory()->create()->sites()->create(['subdomain' => 'other']);
        $this->actingAs($other->user);
        $this->deleteJson("/services/{$other->id}/images/{$image['id']}")->assertNotFound();
        $this->assertSame('', Document::clean(['header' => ['logo' => $image['url']]], $other->id)['header']['logo']);

        $this->actingAs($this->owner);
        $document['header']['logo'] = '';
        $this->save($document, 2)->assertOk();
        $this->deleteJson($image['remove'])->assertNoContent();
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    public function test_every_template_and_block_can_be_shown(): void
    {
        foreach (Templates::all() as $key => $template) {
            $this->actingAs($this->owner)->get("/services/{$this->site->id}/builder/template/{$key}")->assertOk()->assertSee('My Shop');
            $built = Templates::build($key, 'My Shop');
            $document = Document::clean($built, 1);
            $this->assertSame($document, Document::clean($document, 1), 'Cleaning twice must change nothing.');
            $this->assertArrayHasKey($template['group'], Templates::GROUPS);
            $this->assertFileExists(public_path("img/designs/{$key}.webp"));

            // Nothing a template asks for may be lost: pictures, fonts, sections, links to a section.
            $wanted = json_encode($built, JSON_UNESCAPED_SLASHES);
            $kept = json_encode($document, JSON_UNESCAPED_SLASHES);
            foreach (['~"(?:src|image|file)":"[^"]+"~', '~"type":"[a-z]+"~', '~"(?:headingFont|bodyFont|layout|space|gap|look|icon|ratio)":"[^"]*"~'] as $pattern) {
                preg_match_all($pattern, $wanted, $matches);
                foreach (array_unique($matches[0]) as $part) {
                    $this->assertStringContainsString($part, $kept, $key);
                }
            }
            preg_match_all('~"link":"[^"#]*#([^"]+)"~', $kept, $matches);
            foreach (array_unique($matches[1]) as $anchor) {
                $this->assertStringContainsString('"anchor":"'.$anchor.'"', $kept, $key);
            }
        }
        $this->get("/services/{$this->site->id}/builder/template/none")->assertNotFound();

        $blocks = array_map(fn (string $type) => ['type' => $type], array_keys(Schema::blocks()));
        $blocks[] = ['type' => 'contact', 'phone' => '+92 300 1234567', 'whatsapp' => '+92 300 1234567', 'email' => 'me@example.com', 'address' => 'Lahore'];
        $blocks[] = ['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'];
        $document = Document::clean(['pages' => [['sections' => [['columns' => [['blocks' => $blocks]]]]]]], 1);
        foreach ([true, false] as $editing) {
            $html = view('site.page', ['r' => new Renderer($document, $document['pages'][0], $editing)])->render();
            $this->assertStringContainsString('href="tel:+923001234567"', $html);
            $this->assertStringContainsString('https://wa.me/923001234567', $html);
            $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
        }
        foreach (array_keys(Icons::SOCIAL) as $name) {
            $this->assertArrayHasKey($name, Icons::PATHS);
        }
    }

    public function test_ready_pictures_are_there_and_nothing_else_is_accepted(): void
    {
        foreach (Stock::PICTURES as $name => $about) {
            $this->assertFileExists(public_path("stock/{$name}.webp"));
            $this->assertFileExists(public_path("stock/{$name}-s.webp"));
        }
        $logo = fn (string $url) => Document::clean(['header' => ['logo' => $url]], 1)['header']['logo'];
        $this->assertSame('/stock/vase.webp', $logo('/stock/vase.webp'));
        $this->assertSame('', $logo('/stock/none.webp'));
        $this->assertSame('', $logo('/stock/../index.php'));
        $this->assertSame('', $logo('https://example.com/stock/vase.webp'));
    }

    public function test_countdown_and_header_on_top_of_a_picture(): void
    {
        $page = fn (string $until, array $section = []) => Document::clean(['header' => ['overlay' => true], 'pages' => [['sections' => [
            $section + ['columns' => [['blocks' => [['type' => 'countdown', 'until' => $until, 'done' => 'It is over']]]]],
        ]]]], 1);
        $show = fn (array $document) => view('site.page', ['r' => Renderer::find($document, '')])->render();

        $this->travelTo('2027-01-01 00:00:00');
        $html = $show($page('2027-01-03T01:00Z', ['image' => '/stock/view-dawn.webp']));
        $this->assertStringContainsString('data-until="2027-01-03T01:00Z"', $html);
        $this->assertStringContainsString('<strong data-unit="Days">02</strong>', $html);
        $this->assertStringContainsString('<strong data-unit="Hours">01</strong>', $html);
        $this->assertStringContainsString('top--overlay', $html);

        $html = $show($page('2026-01-03T01:00Z'));
        $this->assertStringContainsString('It is over', $html);
        $this->assertStringNotContainsString('top--overlay', $html, 'Without a picture or a color the header stays where it is.');

        foreach (['tomorrow', '2027-13-03T01:00Z', '"><script>', '2027-01-03T01:00Z x'] as $wrong) {
            $this->assertSame('', $page($wrong)['pages'][0]['sections'][0]['columns'][0]['blocks'][0]['until'], $wrong);
        }
    }

    public function test_websites_saved_before_an_update_get_the_new_fields(): void
    {
        $document = $this->start();
        unset($document['header']['overlay'], $document['pages'][0]['sections'][0]['columns'][0]['glass']);
        Site::whereKey($this->site->id)->update(['draft' => json_encode($document), 'published' => json_encode($document)]);

        (require database_path('migrations/2026_12_26_000001_refresh_website_documents.php'))->up();

        $site = $this->site->fresh();
        $this->assertArrayHasKey('overlay', $site->draft['header']);
        $this->assertArrayHasKey('glass', $site->published['pages'][0]['sections'][0]['columns'][0]);
        $this->assertSame($document['pages'][0]['id'], $site->draft['pages'][0]['id']);
    }

    public function test_links_to_a_section_work_from_every_page(): void
    {
        $document = Document::clean(['pages' => [
            ['sections' => [['anchor' => 'prices', 'columns' => []]]],
            ['slug' => 'about', 'sections' => []],
        ]], 1);

        $this->assertSame('#prices', Renderer::find($document, '')->href('#prices'));
        $this->assertSame('/#prices', Renderer::find($document, 'about')->href('#prices'));
        $this->assertSame('/p/#prices', Renderer::find($document, 'about', '/p')->href('#prices'));
        $this->assertSame('#nowhere', Renderer::find($document, 'about')->href('#nowhere'));
    }

    public function test_fewer_columns_keep_their_content(): void
    {
        $column = fn (string $text) => ['blocks' => [['type' => 'heading', 'text' => $text]]];
        $document = Document::clean(['pages' => [['sections' => [['layout' => '1-1', 'columns' => [$column('a'), $column('b'), $column('c')]]]]]], 1);

        $columns = $document['pages'][0]['sections'][0]['columns'];
        $this->assertSame([['a'], ['b', 'c']], array_map(fn ($column) => array_column($column['blocks'], 'text'), $columns));
    }

    public function test_page_addresses_are_unique_and_the_first_page_is_home(): void
    {
        $pages = array_map(fn (string $slug) => ['slug' => $slug], ['start', 'About Us', 'about-us', 'media', 'قیمت']);
        $slugs = array_column(Document::clean(['pages' => $pages], 1)['pages'], 'slug');

        $this->assertSame(['', 'about-us', 'about-us-2', 'media-2'], array_slice($slugs, 0, 4));
        $this->assertMatchesRegularExpression('/\A[a-z0-9-]+\z/', $slugs[4]);
    }

    #[DataProvider('links')]
    public function test_links(string $typed, string $link): void
    {
        $this->assertSame($link, Link::clean($typed));
    }

    public static function links(): array
    {
        return [
            ['example.com/a?b=1', 'https://example.com/a?b=1'],
            ['https://example.com', 'https://example.com'],
            ['/about', '/about'],
            ['/', '/'],
            ['#contact', '#contact'],
            ['me@example.com', 'mailto:me@example.com'],
            ['+92 300 1234567', 'tel:+923001234567'],
            ['//evil.example', ''],
            ['javascript:alert(1)', ''],
            ['JaVaScRiPt:alert(1)', ''],
            ['data:text/html,x', ''],
            ['https://a.example/"onclick="x', ''],
            ['about', ''],
        ];
    }

    public function test_formatted_text(): void
    {
        $this->assertSame('<p>One<br>two</p><ul><li><strong>a</strong></li></ul><p>تین</p>', RichText::clean('<div>One<br>two</div><ul><li><b style="x">a</b></li></ul>تین'));
        $this->assertSame('', RichText::clean('<p><br></p>'));
        $this->assertSame('<p>1 &lt; 2</p>', RichText::clean('1 &lt; 2'));
    }

    public function test_text_stays_readable_on_every_ready_color(): void
    {
        foreach (Presets::PALETTES as $name => $colors) {
            $this->assertGreaterThanOrEqual(7, Renderer::contrast($colors['text'], $colors['background']), $name);
            $this->assertGreaterThanOrEqual(7, Renderer::contrast($colors['text'], $colors['surface']), $name);
            $this->assertGreaterThanOrEqual(4.5, Renderer::contrast($colors['accent'], Renderer::on($colors['accent'])), $name);
        }
    }
}
