<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\SubdomainRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Site::create(['user_id' => User::factory()->create()->id, 'subdomain' => 'my-shop']);
    }

    public function test_an_approved_address_opens_without_a_session(): void
    {
        $this->get('https://my-shop.hiringpost.site/')
            ->assertOk()
            ->assertSee('This website is being built')
            ->assertCookieMissing(config('session.cookie'));
        $this->get('https://My-Shop.HiringPost.site/')->assertOk();
    }

    public function test_an_address_without_an_owner_is_not_found(): void
    {
        SubdomainRequest::factory()->create(['subdomain' => 'waiting']);

        $this->get('https://waiting.hiringpost.site/')->assertNotFound()->assertSee('There is no website here');
        $this->get('https://nobody.hiringpost.site/')->assertNotFound();
    }

    public function test_login_and_admin_do_not_exist_on_a_subdomain(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['login', 'admin/requests', 'dashboard', 'availability'] as $path) {
            $this->get("https://my-shop.hiringpost.site/{$path}")->assertNotFound()->assertSee('This page does not exist');
        }
        $this->post('https://my-shop.hiringpost.site/requests')->assertNotFound();
    }

    public function test_www_goes_to_the_main_site(): void
    {
        $this->get('https://www.hiringpost.site/login')->assertRedirect('https://hiringpost.site/login');
    }

    public function test_the_main_site_still_answers(): void
    {
        $this->get('https://hiringpost.site/')->assertOk()->assertSee('Which name do you want?');
    }
}
