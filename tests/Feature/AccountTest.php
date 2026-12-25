<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['name' => 'Sara', 'email' => 'Sara@Example.com', 'phone' => '+92 300 1234567', 'password' => 'long-enough'];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_someone_registers_confirms_the_email_and_orders_the_name_they_picked(): void
    {
        $this->get('/')->assertSee('Create my account');
        $this->get('/register?name=my-shop')->assertSee('my-shop.hiringpost.site');
        $this->post('/register', self::FORM + ['is_admin' => '1'])->assertRedirect('/confirm-email');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('sara@example.com', $user->email);
        $this->assertFalse($user->is_admin);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->get('/confirm-email')->assertSee('sara@example.com');

        $link = null;
        Notification::assertSentTo($user, VerifyEmail::class, function ($notice) use ($user, &$link) {
            $link = $notice->toMail($user)->actionUrl;

            return true;
        });
        $this->assertStringStartsWith('https://hiringpost.site/confirm-email/', $link);

        $this->get($link.'x')->assertForbidden();
        $this->get($link)->assertRedirect('/services/new');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/services/new')->assertSee('value="my-shop"', false);
    }

    public function test_a_confirmation_link_does_not_work_for_another_account(): void
    {
        $user = User::factory()->unverified()->create();
        $link = (new VerifyEmail)->toMail($user)->actionUrl;

        $this->get($link)->assertRedirect('/login');
        $this->actingAs($other = User::factory()->unverified()->create())->get($link)->assertForbidden();
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_an_email_can_have_one_account(): void
    {
        User::factory()->create(['email' => 'sara@example.com']);

        $this->post('/register', self::FORM)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_pressing_create_account_twice_makes_one_account_and_no_error(): void
    {
        // The first press saves the account after the second one was checked, but before it is saved.
        User::creating(function (User $user) {
            User::withoutEvents(fn () => User::factory()->unverified()->create(['email' => $user->email, 'password' => self::FORM['password']]));
        });

        $this->post('/register', self::FORM)->assertRedirect('/confirm-email');
        $this->assertAuthenticatedAs(User::sole());

        $this->post('/logout');
        User::query()->delete();
        $this->post('/register', ['password' => 'another-one'] + self::FORM)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_changing_the_email_needs_the_password_and_a_new_confirmation(): void
    {
        $user = User::factory()->create();
        User::factory()->create(['email' => 'used@example.com']);
        $this->actingAs($user);

        $this->put('/account/email', ['email' => 'new@example.com', 'your_password' => 'wrong'])->assertSessionHasErrors('your_password');
        $this->put('/account/email', ['email' => 'used@example.com', 'your_password' => 'password'])->assertSessionHasErrors('email');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->put('/account/email', ['email' => 'New@Example.com', 'your_password' => 'password'])->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
        $this->get('/account')->assertSee('Confirm your email');
    }

    public function test_changing_the_password_logs_out_other_devices_only(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')->assertOk();
        $otherDevice = session()->all();

        $this->put('/account/password', ['current_password' => 'wrong', 'password' => 'brand-new-one', 'password_confirmation' => 'brand-new-one'])
            ->assertSessionHasErrors('current_password');
        $this->put('/account/password', ['current_password' => 'password', 'password' => 'brand-new-one', 'password_confirmation' => 'other'])
            ->assertSessionHasErrors('password');
        $this->put('/account/password', ['current_password' => 'password', 'password' => 'brand-new-one', 'password_confirmation' => 'brand-new-one'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brand-new-one', $user->fresh()->password));
        $this->get('/dashboard')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withSession($otherDevice)->get('/dashboard')->assertRedirect('/login');
    }

    public function test_a_forgotten_password_is_replaced_with_the_emailed_link(): void
    {
        $user = User::factory()->create();
        $answer = fn (string $email) => $this->post('/forgot-password', ['email' => $email])->assertSessionHasNoErrors()->getSession()->get('status');

        $this->assertStringContainsString('If nobody@example.com has an account', $answer('nobody@example.com'));
        $this->assertStringContainsString("If {$user->email} has an account", $answer($user->email));

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notice) use (&$token) {
            $token = $notice->token;

            return true;
        });

        $this->get("/reset-password/{$token}?email=".urlencode($user->email))->assertOk()->assertSee($user->email);
        $form = ['email' => $user->email, 'password' => 'brand-new-one', 'password_confirmation' => 'brand-new-one'];
        $this->post('/reset-password', $form + ['token' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/reset-password', $form + ['token' => $token])->assertRedirect('/login');
        $this->assertTrue(Hash::check('brand-new-one', $user->fresh()->password));
        $this->post('/reset-password', $form + ['token' => $token])->assertSessionHasErrors('email');
    }

    public function test_an_admin_with_an_unconfirmed_email_gets_no_reset_link(): void
    {
        $admin = User::factory()->admin()->unverified()->create();
        $this->post('/forgot-password', ['email' => $admin->email])->assertSessionHasNoErrors();
        Notification::assertNothingSent();

        $admin->markEmailAsVerified();
        $this->travel(2)->minutes();
        $this->post('/forgot-password', ['email' => $admin->email]);
        Notification::assertSentTo($admin, ResetPassword::class);
    }

    public function test_an_admin_with_an_unconfirmed_email_can_still_work(): void
    {
        $this->actingAs(User::factory()->admin()->unverified()->create());

        $this->get('/admin/requests')->assertOk();
        $this->get('/account')->assertOk()->assertSee('is not confirmed yet');
    }

    public function test_mail_from_the_server_is_signed(): void
    {
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048, 'config' => base_path('tests/openssl.cnf')]), $key, null, ['config' => base_path('tests/openssl.cnf')]);
        $file = tempnam(sys_get_temp_dir(), 'dkim');
        file_put_contents($file, $key);
        config(['mail.mailers.server.dkim_key' => $file]);

        config(['mail.from.address' => 'no-reply@hiringpost.site']);
        $transport = Mail::mailer('server')->getSymfonyTransport();
        $this->assertInstanceOf(EsmtpTransport::class, $transport);

        $dispatcher = (new \ReflectionProperty(AbstractTransport::class, 'dispatcher'))->getValue($transport);
        $email = (new Email)->from('no-reply@hiringpost.site')->to('sara@example.com')->subject('Hi')->text('Hello');
        $event = new MessageEvent($email, new Envelope(new Address('no-reply@hiringpost.site'), [new Address('sara@example.com')]), 'smtp');
        $dispatcher->dispatch($event);
        unlink($file);

        $this->assertMatchesRegularExpression('/DKIM-Signature:.*d=hiringpost\.site.*s=hp1/s', (new SentMessage($event->getMessage(), $event->getEnvelope()))->toString());
    }
}
