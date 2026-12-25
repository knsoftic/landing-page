<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\Site;
use App\Models\SubdomainRequest;
use App\Models\User;
use App\Notifications\AddressRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private function login(): User
    {
        $this->actingAs($user = User::factory()->create());

        return $user;
    }

    public function test_the_panel_needs_an_account_with_a_confirmed_email(): void
    {
        $pages = ['/dashboard', '/services', '/services/new', '/domains'];

        foreach ($pages as $page) {
            $this->get($page)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->unverified()->create());
        foreach ($pages as $page) {
            $this->get($page)->assertRedirect('/confirm-email');
        }
        $this->post('/services', ['subdomain' => 'my-shop', 'purpose' => 'Shop'])->assertRedirect('/confirm-email');
        $this->assertSame(0, SubdomainRequest::count());

        $this->login();
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_an_order_waits_for_review_and_confirmed_admins_get_an_email(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $unconfirmed = User::factory()->admin()->unverified()->create();
        $user = $this->login();

        $this->post('/services', ['subdomain' => ' My-Shop.hiringpost.site ', 'purpose' => 'Online shop', 'status' => 'approved'])
            ->assertRedirect('/services');

        $request = SubdomainRequest::sole();
        $this->assertSame('my-shop', $request->subdomain);
        $this->assertTrue($request->user->is($user));
        $this->assertSame(RequestStatus::Pending, $request->status);
        $this->assertSame(0, Site::count());
        foreach (['/services', '/dashboard'] as $page) {
            $this->get($page)->assertSee('my-shop.hiringpost.site')->assertSee('Waiting for review');
        }

        Notification::assertSentTo($admin, AddressRequested::class,
            fn ($notice) => str_contains($notice->toMail($admin)->subject, 'my-shop.hiringpost.site'));
        Notification::assertNotSentTo([$unconfirmed, $user], AddressRequested::class);
    }

    #[DataProvider('badNames')]
    public function test_bad_names_are_refused(string $name): void
    {
        $this->login();
        $this->post('/services', ['subdomain' => $name, 'purpose' => 'Shop'])->assertSessionHasErrors('subdomain');
        $this->assertSame(0, SubdomainRequest::count());

        $this->getJson('/availability?name='.urlencode($name))->assertOk()->assertJson(['available' => false]);
        $this->get('/domains?name='.urlencode($name))->assertOk()->assertDontSee('Order this name');
    }

    public static function badNames(): array
    {
        return [
            'empty' => [''],
            'too short' => ['ab'],
            'too long' => [str_repeat('a', 31)],
            'space' => ['my shop'],
            'dot' => ['a.b.c'],
            'starts with hyphen' => ['-shop'],
            'ends with hyphen' => ['shop-'],
            'punycode' => ['xn--shop'],
            'not english letters' => ['دکان'],
            'line break inside' => ["shop\nshop"],
            'reserved, live on the server' => ['pay'],
            'reserved in capitals' => ['ADMIN'],
        ];
    }

    public function test_the_domain_checker_offers_free_names(): void
    {
        $this->login();
        Site::create(['user_id' => User::factory()->create()->id, 'subdomain' => 'bakery']);
        SubdomainRequest::factory()->create(['subdomain' => 'my-bakery']);

        $this->get('/domains?name=bakery')->assertSee('already taken')
            ->assertSee('bakery-online.hiringpost.site')->assertDontSee('>my-bakery.hiringpost.site', false);
        $this->get('/domains?name=My+Shop')->assertSee('>my-shop.hiringpost.site', false);
        $this->get('/domains?name=fresh-bread')->assertSee('Order this name')->assertSee('/services/new?name=fresh-bread', false);
        $this->get('/services/new?name=fresh-bread')->assertSee('value="fresh-bread"', false);
        $this->get('/domains?name[]=x')->assertOk();
        $this->getJson('/availability?name[]=x')->assertOk();
    }

    public function test_a_name_that_is_taken_or_waiting_is_refused(): void
    {
        SubdomainRequest::factory()->create(['subdomain' => 'waiting']);
        Site::create(['user_id' => User::factory()->create()->id, 'subdomain' => 'taken']);
        $this->login();

        foreach (['waiting', 'taken'] as $name) {
            $this->post('/services', ['subdomain' => $name, 'purpose' => 'Shop'])->assertSessionHasErrors('subdomain');
        }
        $this->getJson('/availability?name=free-name')->assertJson(['available' => true]);
    }

    public function test_the_live_name_check_does_not_use_up_form_errors(): void
    {
        $this->login();
        $this->from('/services/new')->post('/services', ['subdomain' => 'my-shop', 'purpose' => ''])->assertRedirect('/services/new');
        $this->getJson('/availability?name=my-shop')->assertOk()->assertCookieMissing(config('session.cookie'));

        $this->get('/services/new')->assertSee('Tell us what the website is for.')->assertSee('value="my-shop"', false);
    }

    public function test_one_person_can_have_one_waiting_request(): void
    {
        $this->login();
        $this->post('/services', ['subdomain' => 'first-one', 'purpose' => 'Shop'])->assertRedirect('/services');
        $this->post('/services', ['subdomain' => 'second-one', 'purpose' => 'Shop'])->assertSessionHasErrors('subdomain');

        $this->assertSame(1, SubdomainRequest::count());
        $this->get('/services/new')->assertSee('Your last order is waiting for review');
    }

    public function test_people_see_only_their_own_services(): void
    {
        SubdomainRequest::factory()->create(['subdomain' => 'someone-else']);
        Site::create(['user_id' => User::factory()->create()->id, 'subdomain' => 'other-site']);
        $this->login();

        foreach (['/dashboard', '/services'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('someone-else')->assertDontSee('other-site');
        }
    }
}
