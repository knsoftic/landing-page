<?php

namespace Tests\Feature;

use App\Builder\Document;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PixelTest extends TestCase
{
    use RefreshDatabase;

    private const SHOP = 'https://my-shop.hiringpost.site';

    private const PIXEL = 'C4TESTTESTTESTTEST00';

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->site = User::factory()->create()->sites()->create(['subdomain' => 'my-shop', 'store' => Site::STORE]);
        $this->site->products()->create(['name' => 'Mug', 'slug' => 'mug', 'price' => 95050, 'stock' => 5]);
        $this->publish(self::PIXEL);
    }

    private function publish(string $pixel): void
    {
        $this->site->draft = $this->site->published = Document::clean(['settings' => ['tiktok' => $pixel], 'pages' => [['title' => 'Home']]], $this->site->id);
        $this->site->published_at = now();
        $this->site->save();
    }

    private function policy(TestResponse $page): string
    {
        return $page->headers->get('Content-Security-Policy');
    }

    public function test_visitors_of_the_published_website_get_the_pixel(): void
    {
        foreach (['/', '/shop', '/shop/mug', '/cart'] as $path) {
            $page = $this->get(self::SHOP.$path)->assertOk()->assertSee('data-tiktok="'.self::PIXEL.'"', false)->assertSee('/js/pixel.js', false);
            $this->assertMatchesRegularExpression('~script-src [^;]*/js/pixel\.js https://analytics\.tiktok\.com;~', $this->policy($page));
            $this->assertStringContainsString("connect-src 'self' https://analytics.tiktok.com https://analytics-ipv6.tiktokw.us;", $this->policy($page));
        }
        $this->get(self::SHOP.'/shop/mug')->assertSee('data-price="95050"', false)->assertSee('data-currency="PKR"', false);
    }

    public function test_without_an_id_nothing_of_tiktok_is_there(): void
    {
        $this->publish('');

        $page = $this->get(self::SHOP.'/')->assertOk()->assertDontSee('pixel.js', false);
        $this->assertStringNotContainsString('tiktok', $this->policy($page));
    }

    public function test_the_builder_the_preview_and_wrong_addresses_have_no_pixel(): void
    {
        $this->actingAs($this->site->user);
        $builder = config('app.url')."/services/{$this->site->id}/builder";

        foreach (["{$builder}/canvas" => 200, config('app.url').'/services/'.$this->site->id.'/preview' => 200, self::SHOP.'/nothing-here' => 404] as $address => $status) {
            $page = $this->get($address)->assertStatus($status)->assertDontSee('pixel.js', false);
            $this->assertStringNotContainsString('tiktok', $this->policy($page), $address);
        }
    }

    public function test_an_order_is_counted_but_its_page_stays_private(): void
    {
        $order = $this->postJson(self::SHOP.'/_checkout', [
            'items' => [['id' => 1, 'choices' => [], 'quantity' => 2]], 'total' => 190100,
            'name' => 'Sana', 'phone' => '0300 1234567', 'address' => 'House 1', 'city' => 'Lahore', 'payment' => 'cod',
        ])->assertCreated()->assertJson(['number' => 1001, 'total' => 190100, 'items' => [['product_id' => 1, 'name' => 'Mug', 'price' => 95050, 'quantity' => 2]]]);

        $page = $this->get(self::SHOP.$order->json('page'))->assertOk()->assertSee('Sana')->assertDontSee('pixel.js', false)
            ->assertHeader('Referrer-Policy', 'strict-origin');
        $this->assertStringNotContainsString('tiktok', $this->policy($page));
    }

    #[DataProvider('typed')]
    public function test_only_an_id_is_kept(string $typed, string $id): void
    {
        $this->assertSame($id, Document::clean(['settings' => ['tiktok' => $typed]], 1)['settings']['tiktok']);
    }

    public static function typed(): array
    {
        return [
            'an id' => [self::PIXEL, self::PIXEL],
            'spaces and small letters' => ['  c4testtesttesttest00 ', self::PIXEL],
            'the whole code' => ["<script>!function (w, d, t) { w.TiktokAnalyticsObject=t; n.src=r+\"?sdkid=\"+e;\n  ttq.load('C4TESTTESTTESTTEST00');\n  ttq.page(); }(window, document, 'ttq');</script>", self::PIXEL],
            'too short' => ['C4TEST', ''],
            'a script' => ['"><script>alert(1)</script>', ''],
            'code with something else in it' => ["ttq.load('\"><script>')", ''],
        ];
    }

    public function test_websites_saved_before_the_pixel_get_the_field(): void
    {
        $old = $this->site->published;
        unset($old['settings']['tiktok']);
        Site::whereKey($this->site->id)->update(['draft' => json_encode($old), 'published' => json_encode($old)]);
        $this->get(self::SHOP.'/')->assertOk()->assertDontSee('pixel.js', false);

        (require database_path('migrations/2026_12_26_000008_refresh_website_documents_for_pixels.php'))->up();

        $this->assertSame('', $this->site->fresh()->published['settings']['tiktok']);
        $this->assertFalse($this->site->fresh()->hasUnpublishedChanges());
        $this->assertSame($old['pages'], $this->site->fresh()->published['pages']);
    }
}
