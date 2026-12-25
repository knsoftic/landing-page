<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    private const SMTP = ['host' => 'smtp.example.com', 'port' => 587, 'username' => 'me@example.com', 'password' => 'mail-secret', 'from' => 'me@example.com'];

    public function test_other_people_cannot_open_them(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs(User::factory()->create());

        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/email')->assertForbidden();
        $this->put('/admin/email', [])->assertForbidden();
        $this->post("/admin/users/{$user->id}/confirm")->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_admin_confirms_a_person_but_not_an_admin(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($admin = User::factory()->admin()->unverified()->create());

        $this->get('/admin/users')->assertOk()->assertSee($user->email)->assertSee('Confirm by hand');
        $this->post("/admin/users/{$user->id}/confirm")->assertSessionHasNoErrors();
        $this->post("/admin/users/{$admin->id}/confirm")->assertForbidden();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($admin->fresh()->hasVerifiedEmail());
    }

    public function test_an_smtp_account_is_checked_before_it_is_saved(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->put('/admin/email', ['host' => '127.0.0.1', 'port' => 2525, 'username' => 'x', 'smtp_password' => 'y', 'from' => 'a@example.com'])
            ->assertSessionHasErrors('host');
        $this->put('/admin/email', ['host' => 'smtp.example.com', 'port' => 25] + self::SMTP)->assertSessionHasErrors(['port', 'smtp_password']);
        $this->assertSame([], Setting::read('smtp'));
    }

    public function test_the_saved_password_stays_secret(): void
    {
        Setting::create(['key' => 'smtp', 'value' => self::SMTP]);
        $this->actingAs(User::factory()->admin()->create());

        $this->assertStringNotContainsString('mail-secret', DB::table('settings')->value('value'));
        $this->get('/admin/email')->assertOk()->assertSee('smtp.example.com')->assertDontSee('mail-secret');
        $this->put('/admin/email', ['host' => 'evil.example', 'port' => 587, 'username' => 'me@example.com', 'from' => 'me@example.com'])
            ->assertSessionHasErrors('smtp_password');
    }

    public function test_emails_use_the_saved_account(): void
    {
        Setting::create(['key' => 'smtp', 'value' => self::SMTP]);
        $transport = Mail::mailer('server')->getSymfonyTransport();

        $this->assertSame('smtp://smtp.example.com:587', (string) $transport);
        $this->assertSame('me@example.com', $transport->getUsername());
        $this->assertSame('me@example.com', config('mail.from.address'));
    }
}
