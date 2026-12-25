<?php

namespace Tests\Feature;

use App\Builder\Document;
use App\Models\Site;
use App\Models\SiteEvent;
use App\Models\User;
use App\Support\Report;
use App\Support\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (Linux; Android 14; SM-A155F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';

    private const COMPUTER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0';

    private User $owner;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->site = $this->owner->sites()->create(['subdomain' => 'my-shop']);
        $this->site->published = Document::clean(['pages' => [['title' => 'Home']]], $this->site->id);
        $this->site->published_at = now();
        $this->site->save();
    }

    private function send(array $event, string $agent = self::PHONE, string $ip = '203.0.113.7', string $site = 'my-shop'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->withHeader('User-Agent', $agent)
            ->postJson("https://{$site}.hiringpost.site/_events", $event + ['page' => '/', 'zone' => 'Asia/Karachi']);
    }

    public function test_a_visit_and_a_click_are_counted(): void
    {
        $this->send(['type' => 'view', 'source' => 'instagram.com'])->assertNoContent()->assertCookieMissing(config('session.cookie'));
        $this->send(['type' => 'click', 'label' => "Order\n  now", 'target' => 'https://wa.me/923001234567']);

        $view = SiteEvent::firstWhere('type', 'view');
        $this->assertSame(['instagram.com', 'PK', '203.0.113.7', 'Phone', 'Chrome', 'Android'], [$view->source, $view->country, $view->ip, $view->device, $view->browser, $view->system]);
        $click = SiteEvent::firstWhere('type', 'click');
        $this->assertSame('Order now', $click->label);
        $this->assertSame($view->visitor, $click->visitor);

        $this->actingAs($this->owner)->get("https://hiringpost.site/services/{$this->site->id}/analytics")->assertOk()
            ->assertSee('Order now')->assertSee('https://wa.me/923001234567')->assertSee('Pakistan')->assertSee('203.0.113.7')->assertSee('instagram.com');
    }

    public function test_robots_wrong_notes_and_unknown_websites_are_ignored(): void
    {
        $this->send(['type' => 'view'], 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')->assertNoContent();
        $this->send(['type' => 'order', 'label' => 'fake'])->assertNoContent();
        $this->send(['type' => 'view', 'page' => 'https://evil.example'])->assertNoContent();
        $this->send(['type' => ['view'], 'page' => ['/']])->assertNoContent();
        $this->send(['type' => 'view'], site: 'nobody')->assertNoContent();
        $this->assertSame(0, SiteEvent::count());

        $this->send(['type' => 'click', 'label' => str_repeat('a', 5000), 'target' => '<script>', 'zone' => 'Nowhere/Else', 'page' => '/'.str_repeat('b', 900)]);
        $event = SiteEvent::sole();
        $this->assertSame([120, 120, null], [strlen($event->label), strlen($event->page), $event->country]);
        $this->actingAs($this->owner)->get("https://hiringpost.site/services/{$this->site->id}/analytics")->assertOk()->assertDontSee('<script>"', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_only_published_pages_report_what_happens(): void
    {
        $this->site->draft = $this->site->published;
        $this->site->save();

        $this->get('https://my-shop.hiringpost.site/')->assertSee('data-events="/_events"', false)
            ->assertHeader('Content-Security-Policy', $this->get('https://my-shop.hiringpost.site/')->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("connect-src 'self'", $this->get('https://my-shop.hiringpost.site/')->headers->get('Content-Security-Policy'));
        $this->get('https://my-shop.hiringpost.site/nothing')->assertNotFound()->assertDontSee('data-events', false);
        $this->actingAs($this->owner)->get("https://hiringpost.site/services/{$this->site->id}/preview")->assertOk()->assertDontSee('data-events', false);
    }

    public function test_the_numbers_are_right(): void
    {
        $this->travelTo('2026-12-20 20:30:00'); // Already the 21st in Pakistan.
        $this->send(['type' => 'view']);
        $this->send(['type' => 'view', 'page' => '/about']);
        $this->send(['type' => 'view'], self::COMPUTER, '203.0.113.8');
        $this->travelTo('2026-12-25 10:00:00');
        $this->send(['type' => 'view']);
        $this->send(['type' => 'click', 'label' => 'Call', 'target' => 'tel:+923001234567']);
        $this->send(['type' => 'click', 'label' => 'Call', 'target' => 'tel:+923001234567'], self::COMPUTER, '203.0.113.8');

        $report = new Report($this->site, 7);
        $this->assertSame([2, 4, 2], array_column($report->totals(), 'value'));
        $days = $report->daily()->keyBy(fn (array $row) => $row['day']->toDateString());
        $this->assertCount(7, $days);
        $this->assertSame([2, 3, 0], [$days['2026-12-21']['visitors'], $days['2026-12-21']['views'], $days['2026-12-21']['clicks']]);
        $this->assertSame([2, 1, 2], [$days['2026-12-25']['visitors'], $days['2026-12-25']['views'], $days['2026-12-25']['clicks']]);
        $this->assertSame(0, $days['2026-12-20']['views']);
        $this->assertSame([2, 2], [$report->buttons()[0]->times, $report->buttons()[0]->people]);
        $this->assertSame(['Phone' => 1, 'Computer' => 1], $report->top('device')->pluck('people', 'name')->sortKeysDesc()->all());

        // Seven days later the same numbers are the time before.
        $this->travelTo('2027-01-01 10:00:00');
        $this->send(['type' => 'view']);
        $this->assertSame([-50, -75, -100], array_column((new Report($this->site, 7))->totals(), 'change'));

        $this->travelTo('2027-04-15 10:00:00');
        SiteEvent::old()->delete();
        $this->assertSame(0, SiteEvent::count());
    }

    public function test_only_the_owner_sees_the_page(): void
    {
        $this->get("/services/{$this->site->id}/analytics")->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get("/services/{$this->site->id}/analytics")->assertForbidden();
        $this->actingAs($this->owner)->get("/services/{$this->site->id}/analytics?days=12&only=x")->assertOk()->assertSee('Nobody has opened your website in the last 30 days');
        $this->get('/services')->assertSee("/services/{$this->site->id}/analytics");
    }

    public function test_browsers_countries_and_the_scale(): void
    {
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
        $this->assertSame(['Phone', 'Safari', 'iOS'], [Visitor::device($iphone), Visitor::browser($iphone), Visitor::system($iphone)]);
        $this->assertSame(['Computer', 'Edge', 'Windows'], [Visitor::device(self::COMPUTER), Visitor::browser(self::COMPUTER), Visitor::system(self::COMPUTER)]);
        $this->assertSame('Instagram app', Visitor::browser($iphone.' Instagram 350.0'));
        $this->assertSame(['India', 'Germany', 'Unknown', 'Unknown'], array_map(fn ($zone) => Visitor::countryName(Visitor::country($zone)), ['Asia/Calcutta', 'Europe/Berlin', 'UTC', '../etc']));
        $this->assertSame([4, 4, 6, 10, 20, 200, 1000], array_map(Report::ceiling(...), [0, 4, 5, 7, 11, 101, 999]));
    }
}
