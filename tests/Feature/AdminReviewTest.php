<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\Site;
use App\Models\SubdomainRequest;
use App\Models\User;
use App\Notifications\AddressReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_or_use_the_admin_panel(): void
    {
        $request = SubdomainRequest::factory()->create();
        $urls = ["/admin/requests/{$request->id}/approve", "/admin/requests/{$request->id}/reject"];

        $this->get('/admin/requests')->assertRedirect('/login');
        foreach ($urls as $url) {
            $this->post($url)->assertRedirect('/login');
        }

        $this->actingAs($request->user);
        $this->get('/admin/requests')->assertForbidden();
        foreach ($urls as $url) {
            $this->post($url)->assertForbidden();
        }

        $this->assertSame(RequestStatus::Pending, $request->fresh()->status);
    }

    public function test_approving_gives_the_address_to_the_person_who_asked(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $request = SubdomainRequest::factory()->create(['subdomain' => 'my-shop']);

        $this->actingAs($admin)->get('/admin/requests')->assertSee('my-shop.hiringpost.site')->assertSee($request->user->email);
        $this->post("/admin/requests/{$request->id}/approve")->assertSessionHasNoErrors();

        $site = Site::sole();
        $this->assertSame('my-shop', $site->subdomain);
        $this->assertTrue($site->user->is($request->user));

        $request->refresh();
        $this->assertSame(RequestStatus::Approved, $request->status);
        $this->assertTrue($request->reviewer->is($admin));
        $this->assertTrue($request->site->is($site));

        $this->actingAs($request->user)->get('/services')->assertSee('Active')->assertSee('https://my-shop.hiringpost.site');
        Notification::assertSentTo($request->user, AddressReviewed::class,
            fn ($notice) => $notice->toMail($request->user)->subject === 'my-shop.hiringpost.site is yours');
    }

    public function test_rejecting_shows_the_reason_and_frees_the_name(): void
    {
        Notification::fake();
        $request = SubdomainRequest::factory()->create(['subdomain' => 'my-shop']);

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/requests/{$request->id}/reject", ['reason' => 'Please pick your own brand name.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(RequestStatus::Rejected, $request->fresh()->status);
        $this->assertSame(0, Site::count());
        $this->getJson('/availability?name=my-shop')->assertJson(['available' => true]);

        Notification::assertSentTo($request->user, AddressReviewed::class,
            fn ($notice) => in_array('Reason: Please pick your own brand name.', $notice->toMail($request->user)->introLines));

        $this->actingAs($request->user)->get('/services')->assertSee('Please pick your own brand name.');
        $this->post('/services', ['subdomain' => 'my-shop', 'purpose' => 'Again'])->assertRedirect('/services');
    }

    public function test_a_request_is_reviewed_only_once(): void
    {
        $request = SubdomainRequest::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post("/admin/requests/{$request->id}/approve")->assertSessionHasNoErrors();
        $this->post("/admin/requests/{$request->id}/approve")->assertSessionHasErrors('review');
        $this->post("/admin/requests/{$request->id}/reject")->assertSessionHasErrors('review');

        $this->assertSame(RequestStatus::Approved, $request->fresh()->status);
        $this->assertSame(1, Site::count());
    }

    public function test_an_address_that_has_an_owner_is_not_given_away_again(): void
    {
        $request = SubdomainRequest::factory()->create(['subdomain' => 'my-shop']);
        $owner = User::factory()->create();
        Site::create(['user_id' => $owner->id, 'subdomain' => 'my-shop']);

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/requests/{$request->id}/approve")->assertSessionHasErrors('review');

        $this->assertTrue(Site::sole()->user->is($owner));
        $this->assertSame(RequestStatus::Pending, $request->fresh()->status);
    }

    public function test_the_list_filters_by_status_and_search(): void
    {
        $sara = User::factory()->create(['name' => 'Sara Malik']);
        SubdomainRequest::factory()->for($sara)->create(['subdomain' => 'flowers']);
        SubdomainRequest::factory()->create(['subdomain' => 'car_wash-x']);
        SubdomainRequest::factory()->create(['subdomain' => 'old-one', 'status' => RequestStatus::Rejected, 'reviewed_at' => now()]);
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/requests')->assertSee('flowers')->assertSee('car_wash-x')->assertDontSee('old-one');
        $this->get('/admin/requests?status=rejected')->assertSee('old-one')->assertDontSee('flowers');
        $this->get('/admin/requests?q=malik')->assertSee('flowers')->assertDontSee('car_wash-x');
        $this->get('/admin/requests?q=_')->assertSee('car_wash-x')->assertDontSee('flowers.');
        $this->get('/admin/requests?status=nonsense')->assertOk();
    }

    public function test_text_from_visitors_is_escaped(): void
    {
        SubdomainRequest::factory()->create(['purpose' => '<script>alert(1)</script>']);

        $this->actingAs(User::factory()->admin()->create())->get('/admin/requests')
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
