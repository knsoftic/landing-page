<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\Site;
use App\Models\SubdomainRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RequestAddressTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $changes = []): array
    {
        return array_merge([
            'subdomain' => 'my-shop',
            'purpose' => 'Online shop',
            'name' => 'Sara',
            'email' => 'Sara@Example.com',
            'phone' => '+92 300 1234567',
            'password' => 'long-enough',
        ], $changes);
    }

    public function test_the_home_page_shows_the_request_form(): void
    {
        $this->get('/')->assertOk()->assertSee('Choose your address')->assertSee('Create a password');
    }

    public function test_a_visitor_gets_an_account_and_a_pending_request(): void
    {
        $this->post('/requests', $this->form(['subdomain' => ' My-Shop.hiringpost.site ']))->assertRedirect('/dashboard');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('sara@example.com', $user->email);
        $this->assertFalse($user->fresh()->is_admin);

        $request = SubdomainRequest::sole();
        $this->assertSame('my-shop', $request->subdomain);
        $this->assertSame(RequestStatus::Pending, $request->status);
        $this->assertSame(0, Site::count());

        $this->get('/dashboard')->assertSee('my-shop.hiringpost.site')->assertSee('Waiting for review');
    }

    public function test_the_form_cannot_make_someone_an_admin(): void
    {
        $this->post('/requests', $this->form(['is_admin' => '1', 'status' => 'approved']));

        $this->assertFalse(User::sole()->is_admin);
        $this->assertSame(RequestStatus::Pending, SubdomainRequest::sole()->status);
    }

    #[DataProvider('badNames')]
    public function test_bad_names_are_refused(string $name): void
    {
        $this->post('/requests', $this->form(['subdomain' => $name]))->assertSessionHasErrors('subdomain');
        $this->assertSame(0, User::count());

        $this->getJson('/availability?name='.urlencode($name))->assertOk()->assertJson(['available' => false]);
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

    public function test_a_name_that_is_taken_or_waiting_is_refused(): void
    {
        SubdomainRequest::factory()->create(['subdomain' => 'waiting']);
        Site::create(['user_id' => User::factory()->create()->id, 'subdomain' => 'taken']);

        foreach (['waiting', 'taken'] as $name) {
            $this->post('/requests', $this->form(['subdomain' => $name]))->assertSessionHasErrors('subdomain');
        }
        $this->getJson('/availability?name=free-name')->assertJson(['available' => true]);
    }

    public function test_the_live_name_check_does_not_use_up_form_errors(): void
    {
        $this->from('/')->post('/requests', $this->form(['phone' => '12']))->assertRedirect('/');
        $this->getJson('/availability?name=my-shop')->assertOk()->assertCookieMissing(config('session.cookie'));

        $this->get('/')->assertSee('Enter a phone number with at least 7 digits.')->assertSee('value="Sara"', false);
    }

    public function test_an_existing_email_must_log_in_first(): void
    {
        User::factory()->create(['email' => 'sara@example.com']);

        $this->post('/requests', $this->form())->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(0, SubdomainRequest::count());
    }

    public function test_one_person_can_have_one_waiting_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/requests', ['subdomain' => 'first-one', 'purpose' => 'Shop'])->assertRedirect('/dashboard');
        $this->actingAs($user)->post('/requests', ['subdomain' => 'second-one', 'purpose' => 'Shop'])->assertSessionHasErrors('subdomain');

        $this->assertSame(1, SubdomainRequest::count());
        $this->get('/')->assertSee('Your request is waiting for review');
    }

    public function test_the_dashboard_needs_login_and_shows_only_your_own_requests(): void
    {
        SubdomainRequest::factory()->create(['subdomain' => 'someone-else']);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertDontSee('someone-else');
    }
}
