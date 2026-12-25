<?php

namespace Tests\Feature;

use App\Builder\Document;
use App\Builder\Templates;
use App\Models\Activity;
use App\Models\Site;
use App\Models\SiteEvent;
use App\Models\SubdomainRequest;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (Linux; Android 14; SM-A155F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36';

    private User $admin;

    private User $user;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->admin = User::factory()->admin()->create(['name' => 'Main Admin']);
        $this->user = User::factory()->create(['name' => 'Ayesha Khan', 'email' => 'ayesha@example.com', 'phone' => '+923001234567']);
        $this->site = $this->user->sites()->create(['subdomain' => 'ayesha-shop']);
    }

    /** @return list<string> */
    private function pages(): array
    {
        return ['/admin', '/admin/users', "/admin/users/{$this->user->id}", '/admin/websites', "/admin/websites/{$this->site->id}", '/admin/templates', '/admin/activity', '/admin/requests', '/admin/prices', '/admin/email'];
    }

    public function test_only_admins_can_use_it(): void
    {
        $actions = [
            ['post', "/admin/users/{$this->admin->id}/login-as"], ['post', "/admin/users/{$this->user->id}/disable"], ['post', "/admin/users/{$this->user->id}/enable"],
            ['post', "/admin/users/{$this->user->id}/reset-link"], ['put', "/admin/users/{$this->user->id}/admin"], ['put', "/admin/users/{$this->user->id}"], ['delete', "/admin/users/{$this->user->id}"],
            ['post', "/admin/websites/{$this->site->id}/disable"], ['post', "/admin/websites/{$this->site->id}/enable"], ['delete', "/admin/websites/{$this->site->id}"],
        ];
        foreach ($this->pages() as $page) {
            $this->get($page)->assertRedirect('/login');
        }
        $this->actingAs($this->user);
        foreach ($this->pages() as $page) {
            $this->get($page)->assertForbidden();
        }
        foreach ($actions as [$method, $url]) {
            $this->$method($url, ['admin' => 1, 'your_password' => 'password'])->assertForbidden();
        }
        $this->post('/back-to-admin')->assertForbidden();
        $this->assertFalse($this->user->fresh()->is_admin);
    }

    public function test_all_pages_open_with_and_without_data(): void
    {
        $this->actingAs($this->admin);
        foreach ($this->pages() as $page) {
            $this->get($page)->assertOk();
        }
        $this->post("/services/{$this->site->id}/builder", ['template' => 'reel'])->assertForbidden();
        $this->actingAs($this->user)->post("/services/{$this->site->id}/builder", ['template' => 'reel'])->assertRedirect();
        SubdomainRequest::factory()->for($this->user)->create(['subdomain' => 'second-name']);

        $this->actingAs($this->admin);
        foreach ($this->pages() as $page) {
            $this->get($page)->assertOk();
        }
        $this->get('/admin')->assertSee('App with video')->assertSee('request waits for your answer');
        $this->get('/admin/users?q=ayesha-sh')->assertSee('Ayesha Khan')->assertDontSee('>Main Admin</a>', false);
        $this->get('/admin/users?q=%25')->assertSee('Nobody matches');
        $this->get('/admin/users?show=off')->assertDontSee('Ayesha Khan');
        $this->get('/admin/users?sort=seen&show=websites')->assertSee('Ayesha Khan');
        $this->get('/admin/websites?template=reel')->assertSee('ayesha-shop');
        $this->get('/admin/websites?template=offer')->assertDontSee('ayesha-shop.hiringpost.site');
        foreach (['online', 'unpublished', 'stores', 'off'] as $filter) {
            $this->get("/admin/websites?show={$filter}")->assertOk();
        }
    }

    public function test_the_log_says_who_did_what_when_and_from_where(): void
    {
        $this->withHeader('User-Agent', self::PHONE);
        $this->post('/login', ['email' => 'ayesha@example.com', 'password' => 'wrong']);
        $this->post('/login', ['email' => 'ayesha@example.com', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->post("/services/{$this->site->id}/builder", ['template' => 'reel']);
        $site = $this->site->fresh();
        $this->assertSame('reel', $site->template);
        $this->assertTrue($site->template_at->isToday());
        foreach ([1, 2, 3] as $version) {
            $this->putJson("/services/{$site->id}/builder", ['document' => $site->draft, 'version' => $version, 'page' => $site->draft['pages'][0]['id']])->assertOk();
        }
        $this->postJson("/services/{$site->id}/publish", ['version' => 4])->assertOk();
        $this->post('/logout');

        $lines = $this->user->activities()->orderBy('id')->get();
        $this->assertSame(['login.failed', 'login', 'design.chosen', 'site.edited', 'site.published', 'logout'], $lines->pluck('type')->all());
        $this->assertSame(3, $lines[3]->times);
        $this->assertSame('Chose the design “App with video”', $lines[2]->text());
        $this->assertSame(['127.0.0.1', 'Phone, Chrome, Android'], [$lines[2]->ip, $lines[2]->from()]);
        $this->assertNull($lines[2]->admin_id);
        $this->assertSame('127.0.0.1', $this->user->fresh()->last_ip);

        $this->actingAs($this->admin);
        $this->get("/admin/users/{$this->user->id}")->assertSee('Chose the design “App with video”')->assertSee('Phone, Chrome, Android')->assertSee('3 times');
        $this->get('/admin/templates')->assertSee('Ayesha Khan')->assertSee('App with video');
        $this->get('/admin/activity?kind=design')->assertSee('Chose the design')->assertDontSee('Published the website');
        $this->get('/admin/activity?q=ayesha-shop')->assertSee('Published the website')->assertDontSee('Logged out');
        $today = now(config('sites.time_zone'));
        $this->get("/admin/activity?day={$today->toDateString()}")->assertSee('Logged in');
        $this->get("/admin/activity?day={$today->subDay()->toDateString()}")->assertSee('Nothing here yet');
        $this->get('/admin/activity?day=2026-99-99')->assertOk();
    }

    public function test_an_admin_uses_the_account_of_a_customer_and_goes_back(): void
    {
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->post("/admin/users/{$this->user->id}/login-as", ['site' => $this->site->id, 'open' => 'builder'])->assertRedirect("/services/{$this->site->id}/builder");
        $this->assertAuthenticatedAs($this->user);

        $this->get('/dashboard')->assertOk()->assertSee('Back to admin')->assertSee('Ayesha Khan');
        $this->post("/services/{$this->site->id}/builder", ['template' => 'offer'])->assertRedirect();
        $this->get("/services/{$this->site->id}/builder")->assertOk()->assertSee('Back to admin');
        $this->get('/admin')->assertForbidden();
        $this->assertNull($this->user->fresh()->last_seen_at);

        $line = Activity::firstWhere('type', 'design.chosen');
        $this->assertSame([$this->user->id, $this->admin->id], [$line->user_id, $line->admin_id]);

        // Both ways out lead to the own account.
        $this->post('/logout')->assertRedirect("/admin/users/{$this->user->id}");
        $this->assertAuthenticatedAs($this->admin);
        $this->get('/admin')->assertOk()->assertDontSee('Back to admin');
        $this->post("/admin/users/{$this->user->id}/login-as")->assertRedirect('/dashboard');
        $this->post('/back-to-admin')->assertRedirect("/admin/users/{$this->user->id}");
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/back-to-admin')->assertForbidden();
    }

    public function test_login_as_has_limits(): void
    {
        $other = User::factory()->admin()->create();
        $foreign = $other->sites()->create(['subdomain' => 'not-ayesha']);
        $this->actingAs($this->admin);
        $this->post("/admin/users/{$other->id}/login-as")->assertForbidden();
        $this->post("/admin/users/{$this->user->id}/login-as", ['site' => $foreign->id, 'open' => 'builder'])->assertSessionHasErrors('site');
        $this->assertAuthenticatedAs($this->admin);

        // An admin who loses the rights in the meantime is out of the customer's account, too.
        $this->post("/admin/users/{$this->user->id}/login-as")->assertRedirect('/dashboard');
        $this->admin->forceFill(['is_admin' => false])->save();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_an_account_is_switched_off_and_on(): void
    {
        $this->site->forceFill(['published' => $this->document(), 'published_at' => now()])->save();
        $this->get('https://ayesha-shop.hiringpost.site/')->assertOk();
        $this->actingAs($this->admin)->post("https://hiringpost.site/admin/users/{$this->user->id}/disable", ['note' => 'Did not pay'])->assertSessionHasNoErrors();
        $this->get("https://hiringpost.site/admin/users/{$this->user->id}")->assertSee('Did not pay')->assertSee('Switch the account on');
        $this->post("https://hiringpost.site/admin/users/{$this->user->id}/login-as")->assertForbidden();
        $this->post("https://hiringpost.site/admin/users/{$this->admin->id}/disable")->assertForbidden();

        $this->get('https://ayesha-shop.hiringpost.site/')->assertStatus(503)->assertSee('not available at the moment')->assertDontSee('Did not pay');
        $this->withHeader('User-Agent', self::PHONE)->postJson('https://ayesha-shop.hiringpost.site/_events', ['type' => 'view', 'page' => '/'])->assertNoContent();
        $this->assertSame(0, SiteEvent::count());

        // Somebody who is still logged in is out with the next page, and cannot come back.
        $this->actingAs($this->user->fresh())->get('https://hiringpost.site/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('https://hiringpost.site/login', ['email' => $this->user->email, 'password' => 'wrong'])->assertSessionHasErrors(['email' => 'The email or password is not correct.']);
        $this->post('https://hiringpost.site/login', ['email' => $this->user->email, 'password' => 'password'])->assertSessionHasErrors(['email' => User::CLOSED]);
        $this->assertGuest();

        $this->actingAs($this->admin)->post("https://hiringpost.site/admin/users/{$this->user->id}/enable");
        $this->get('https://ayesha-shop.hiringpost.site/')->assertOk();
        $this->post('https://hiringpost.site/logout');
        $this->post('https://hiringpost.site/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_one_website_is_taken_offline(): void
    {
        $this->site->forceFill(['published' => $this->document(), 'published_at' => now()])->save();
        $this->actingAs($this->admin)->post("https://hiringpost.site/admin/websites/{$this->site->id}/disable");
        $this->get('https://ayesha-shop.hiringpost.site/')->assertStatus(503);
        $this->get("https://hiringpost.site/admin/websites/{$this->site->id}")->assertSee('an admin switched it off');
        $this->actingAs($this->user)->get('https://hiringpost.site/services')->assertOk()->assertSee('We have taken this website offline');
        $this->actingAs($this->admin)->post("https://hiringpost.site/admin/websites/{$this->site->id}/enable");
        $this->get('https://ayesha-shop.hiringpost.site/')->assertOk();
    }

    public function test_deleting_needs_the_typed_name_and_removes_everything(): void
    {
        Storage::fake('media');
        Storage::fake('local');
        Storage::disk('media')->put("{$this->site->id}/a.webp", 'x');
        Storage::disk('media')->put('999/b.webp', 'x');
        Storage::disk('local')->put('receipts/r.webp', 'x');
        $order = SubdomainRequest::factory()->for($this->user)->create();
        $order->payments()->create(['amount' => 400000, 'currency' => 'PKR', 'method' => 'JazzCash', 'reference' => 'T1234', 'sender' => 'Ayesha', 'receipt' => 'receipts/r.webp', 'status' => 'accepted']);
        $second = $this->user->sites()->create(['subdomain' => 'second-shop']);

        $this->actingAs($this->admin);
        $this->delete("/admin/websites/{$second->id}", ['confirm_name' => 'something'])->assertSessionHasErrorsIn('delete', 'confirm_name');
        $this->delete("/admin/websites/{$second->id}", ['confirm_name' => 'second-shop'])->assertRedirect("/admin/users/{$this->user->id}");
        $this->assertModelMissing($second);

        $this->delete("/admin/users/{$this->user->id}", ['confirm_email' => ''])->assertSessionHasErrorsIn('delete', 'confirm_email');
        $this->delete("/admin/users/{$this->admin->id}", ['confirm_email' => $this->admin->email])->assertForbidden();
        $this->assertModelExists($this->user);
        $this->delete("/admin/users/{$this->user->id}", ['confirm_email' => 'Ayesha@example.com'])->assertRedirect('/admin/users');

        $this->assertModelMissing($this->user);
        $this->assertSame([0, 0, 0], [Site::count(), SubdomainRequest::count(), DB::table('payments')->count()]);
        $this->assertSame(['999/b.webp'], Storage::disk('media')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->get('/admin/activity')->assertSee('Deleted the account Ayesha Khan (ayesha@example.com), websites: ayesha-shop, had paid Rs');
    }

    public function test_details_rights_and_password_link(): void
    {
        $this->actingAs($this->admin);
        $url = "/admin/users/{$this->user->id}";
        $this->put($url, ['name' => 'Ayesha', 'email' => $this->admin->email])->assertSessionHasErrors('email');
        $this->put($url, ['name' => 'Ayesha Bibi', 'email' => 'New@Example.com', 'phone' => ''])->assertSessionHasNoErrors();
        $this->user->refresh();
        $this->assertSame(['Ayesha Bibi', 'new@example.com', null, false], [$this->user->name, $this->user->email, $this->user->phone, $this->user->hasVerifiedEmail()]);
        Notification::assertSentTo($this->user, VerifyEmail::class);

        $this->put("{$url}/admin", ['admin' => 1, 'your_password' => 'password'])->assertSessionHasErrorsIn('rights', 'your_password');
        $this->post("{$url}/confirm");
        $this->put("{$url}/admin", ['admin' => 1, 'your_password' => 'wrong'])->assertSessionHasErrorsIn('rights', 'your_password');
        $this->assertFalse($this->user->fresh()->is_admin);

        $this->post("{$url}/reset-link")->assertSessionHasNoErrors();
        Notification::assertSentTo($this->user, ResetPassword::class);

        $this->put("{$url}/admin", ['admin' => 1, 'your_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue($this->user->fresh()->is_admin);
        $this->delete($url, ['confirm_email' => 'new@example.com'])->assertForbidden();
        $this->put("{$url}/admin", ['admin' => 0, 'your_password' => 'password']);
        $this->assertFalse($this->user->fresh()->is_admin);
        $this->put("/admin/users/{$this->admin->id}/admin", ['admin' => 0, 'your_password' => 'password'])->assertForbidden();
    }

    private function document(): array
    {
        return Document::clean(Templates::build('offer', 'Ayesha'), $this->site->id);
    }
}
