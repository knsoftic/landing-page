<?php

namespace Tests\Feature;

use App\Builder\Templates;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_shows_every_design(): void
    {
        $page = $this->get('/')->assertOk()->assertSee('30 finished designs')->assertSee('Create my account')->assertDontSee('What a name costs');
        foreach (Templates::all() as $key => $design) {
            $key === 'blank' ? $page->assertDontSee('/designs/blank') : $page->assertSee("/designs/{$key}\"", false)->assertSee($design['label']);
            $this->assertFileExists(public_path("img/designs/{$key}.webp"));
        }
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('Order this name')->assertSee('My panel');
    }

    public function test_the_pictures_behind_the_glass_exist(): void
    {
        preg_match_all('#/img/home/[a-z]+\.webp#', $this->get('/')->getContent(), $found);
        $this->assertCount(9, array_unique($found[0]));
        foreach ($found[0] as $picture) {
            $this->assertFileExists(public_path($picture));
        }
        $this->get('/register?name=ayesha')->assertSee('<b data-your-name>ayesha</b>', false);
        $this->get('/register?name=<script>')->assertSee('<b data-your-name>yourname</b>', false);
        $this->get('/register?name[]=x')->assertOk();
    }

    public function test_everybody_can_look_at_a_design_with_the_own_name(): void
    {
        foreach (array_keys(Templates::all()) as $key) {
            $this->travel(1)->minutes();
            $this->get("/designs/{$key}/ayesha-shop")->assertOk()->assertSee('Ayesha Shop')->assertSee('noindex')
                ->assertHeader('Content-Security-Policy')->assertCookieMissing(config('session.cookie'));
        }
        $this->get('/designs/fashion')->assertOk()->assertSee('Your Name');
        $this->get('/designs/fashion/ayesha-shop/shop')->assertRedirect('/designs/fashion/ayesha-shop');
        $this->get('/designs/none')->assertNotFound();
        $this->get('/designs/fashion/A<b>')->assertNotFound();
        $this->get('/designs/fashion/'.str_repeat('a', 31))->assertNotFound();
    }
}
