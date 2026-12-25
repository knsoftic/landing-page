<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Site;
use App\Models\SubdomainRequest;
use App\Models\User;
use App\Notifications\AddressRequested;
use App\Notifications\AddressReviewed;
use App\Notifications\PaymentNotFound;
use App\Support\NamePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaidNamesTest extends TestCase
{
    use RefreshDatabase;

    private const PAID = ['method' => 'JazzCash', 'reference' => 'tid 1234 5678', 'sender' => 'Ali Khan'];

    private function sell(array $change = []): void
    {
        Setting::updateOrCreate(['key' => 'prices'], ['value' => $change + [
            'on' => true, 'currency' => 'PKR', 'steps' => NamePrice::STEPS,
            'methods' => [['name' => 'JazzCash', 'holder' => 'Test Holder', 'number' => '0300-0000000', 'note' => '']],
        ]]);
    }

    private function order(string $name = 'shop', ?User $user = null): SubdomainRequest
    {
        $this->actingAs($user ?? User::factory()->create())->post('/services', ['subdomain' => $name, 'purpose' => 'Shop'])->assertSessionHasNoErrors();

        return SubdomainRequest::latest('id')->first();
    }

    public function test_short_names_cost_more_than_long_ones(): void
    {
        $this->assertSame(0, NamePrice::of('abc'));
        $this->sell();

        $prices = array_map(fn (int $length) => NamePrice::of(str_repeat('a', $length)), range(3, 30));
        $sorted = $prices;
        rsort($sorted);
        $this->assertSame($sorted, $prices);
        $this->assertSame([1000000, 600000, 400000, 250000, 250000, 150000], array_slice($prices, 0, 6));
        $this->assertSame(0, NamePrice::of(str_repeat('a', 13)));
        $this->assertSame(['3 letters', '4 letters', '5 letters', '6 to 7 letters', '8 to 9 letters', '10 to 12 letters', '13 letters and more'], array_keys(NamePrice::list()));

        $this->get('/')->assertSee('What a name costs')->assertSee("Rs\u{00A0}10,000");
        $this->actingAs(User::factory()->create());
        $this->getJson('/availability?name=abcd')->assertJson(['message' => "abcd.hiringpost.site is available for Rs\u{00A0}6,000."]);
        $this->getJson('/availability?name=a-very-long-name')->assertJson(['message' => 'a-very-long-name.hiringpost.site is available at no cost.']);
        $this->get('/domains?name=abcd')->assertSee("Rs\u{00A0}6,000")->assertSee('paid once');
    }

    public function test_an_admin_sets_prices_and_accounts(): void
    {
        $steps = [3 => '5,000', 4 => '3000', 5 => '', 6 => '0', 8 => '0', 10 => '0', 13 => '0'];
        $form = ['on' => '1', 'currency' => 'PKR', 'steps' => $steps, 'methods' => [['name' => 'Easypaisa', 'holder' => 'Test', 'number' => '123', 'note' => ''], ['name' => '', 'holder' => '', 'number' => '', 'note' => '']]];

        $this->actingAs(User::factory()->create())->get('/admin/prices')->assertForbidden();
        $this->put('/admin/prices', $form)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/prices')->assertOk()->assertSee('6 to 7 letters');
        $this->put('/admin/prices', ['methods' => []] + $form)->assertSessionHasErrors('on');
        $this->put('/admin/prices', ['steps' => [3 => 'many'] + $steps] + $form)->assertSessionHasErrors('steps.3');
        $this->put('/admin/prices', ['methods' => [['name' => 'Bank', 'number' => '']]] + $form)->assertSessionHasErrors('methods.0');
        $this->assertSame(0, Setting::count());

        $this->put('/admin/prices', $form)->assertSessionHasNoErrors();
        $this->assertSame([500000, 300000, 0], [NamePrice::of('abc'), NamePrice::of('abcd'), NamePrice::of('abcde')]);
        $this->assertCount(1, NamePrice::settings()['methods']);
        $this->assertStringNotContainsString('Easypaisa', Setting::toBase()->value('value'));
        $this->get('/admin/prices')->assertSee('Easypaisa');
    }

    public function test_a_customer_pays_and_an_admin_approves(): void
    {
        Notification::fake();
        Storage::fake('local');
        $this->sell();
        $admin = User::factory()->admin()->create();
        $order = $this->order();
        $user = $order->user;

        $this->assertSame([RequestStatus::Unpaid, 600000, 'PKR'], [$order->status, $order->price, $order->currency]);
        Notification::assertNothingSent();
        $this->get("/orders/{$order->id}")->assertOk()->assertSee('0300-0000000')->assertSee("Rs\u{00A0}6,000");
        foreach (['/services', '/dashboard', '/services/new'] as $page) {
            $this->get($page)->assertSee("Pay Rs\u{00A0}6,000");
        }

        $this->post("/orders/{$order->id}", self::PAID + ['amount' => 1, 'status' => 'accepted', 'receipt' => UploadedFile::fake()->image('receipt.png', 300, 500)])
            ->assertSessionHasNoErrors()->assertRedirect('/services');
        $payment = Payment::sole();
        $this->assertSame(['TID12345678', 600000, 'waiting'], [$payment->reference, $payment->amount, $payment->status]);
        $this->assertSame(RequestStatus::Pending, $order->fresh()->status);
        $this->get('/services')->assertSee('We are checking your payment');
        $this->assertSame(0, Site::count());
        Notification::assertSentTo($admin, AddressRequested::class, fn ($notice) => str_contains(implode(' ', $notice->toMail($admin)->introLines), 'JazzCash'));

        // The receipt is private.
        Storage::disk('local')->assertExists($payment->receipt);
        $this->get("/admin/payments/{$payment->id}/receipt")->assertForbidden();

        $this->actingAs($admin)->get("/admin/payments/{$payment->id}/receipt")->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/admin/requests?q=TID1234')->assertSee('TID12345678')->assertSee('Payment received, approve');
        $this->post("/admin/requests/{$order->id}/approve")->assertSessionHasNoErrors();
        $this->assertTrue(Site::sole()->user->is($user));
        $this->assertSame('accepted', $payment->fresh()->status);
        $this->get('/admin/requests?status=approved')->assertSee('Received so far')->assertSee("Rs\u{00A0}6,000");
        Notification::assertSentTo($user, AddressReviewed::class);
    }

    public function test_a_missing_payment_goes_back_to_the_customer(): void
    {
        Notification::fake();
        $this->sell();
        $admin = User::factory()->admin()->create();
        $order = $this->order();
        $user = $order->user;
        $this->post("/orders/{$order->id}", self::PAID)->assertSessionHasNoErrors();

        $this->actingAs($admin)->post("/admin/requests/{$order->id}/ask-again", ['note' => 'Wrong number'])->assertSessionHasNoErrors();
        $this->assertSame([RequestStatus::Unpaid, 'refused'], [$order->fresh()->status, Payment::sole()->status]);
        Notification::assertSentTo($user, PaymentNotFound::class);
        $this->post("/admin/requests/{$order->id}/ask-again")->assertSessionHasErrors('review');

        $this->actingAs($user)->get("/orders/{$order->id}")->assertSee('We could not find your payment')->assertSee('Wrong number');
        // The same number may be sent again, because the first try was refused.
        $this->post("/orders/{$order->id}", self::PAID)->assertSessionHasNoErrors();
        $this->assertSame(2, Payment::count());
        $this->actingAs($admin)->post("/admin/requests/{$order->id}/reject", ['reason' => 'No'])->assertSessionHasNoErrors();
        $this->assertSame(['refused', 'refused'], Payment::pluck('status')->all());
        $this->assertSame(0, Site::count());
    }

    public function test_one_transaction_pays_for_one_name(): void
    {
        $this->sell();
        $first = $this->order('abcd');
        $this->post("/orders/{$first->id}", self::PAID)->assertSessionHasNoErrors();

        $second = $this->order('efgh');
        $this->post("/orders/{$second->id}", ['reference' => 'TID12345678'] + self::PAID)->assertSessionHasErrors('reference');
        $this->assertSame([RequestStatus::Unpaid, 1], [$second->fresh()->status, Payment::count()]);
        $this->assertNotNull($second->fresh()->pay_until);

        foreach ([['method' => 'Bitcoin'], ['reference' => ''], ['reference' => '<b>1234</b>'], ['sender' => ''], ['receipt' => UploadedFile::fake()->create('a.pdf', 10)]] as $wrong) {
            $this->post("/orders/{$second->id}", $wrong + ['reference' => 'OTHER-99'] + self::PAID)->assertSessionHasErrors(array_key_first($wrong));
        }
        $this->assertSame(1, Payment::count());
    }

    public function test_only_the_customer_can_open_pay_or_cancel_the_order(): void
    {
        $this->sell();
        $order = $this->order();

        $this->actingAs(User::factory()->create());
        $this->get("/orders/{$order->id}")->assertNotFound();
        $this->post("/orders/{$order->id}", self::PAID)->assertNotFound();
        $this->delete("/orders/{$order->id}")->assertNotFound();
        $this->post('/services', ['subdomain' => 'shop', 'purpose' => 'Shop'])->assertSessionHasErrors('subdomain');
        $this->assertSame(RequestStatus::Unpaid, $order->fresh()->status);

        $this->actingAs($order->user)->delete("/orders/{$order->id}")->assertRedirect('/services');
        $this->get('/services')->assertDontSee('shop.hiringpost.site</');
        $this->get("/orders/{$order->id}")->assertRedirect('/services');
        $this->post("/orders/{$order->id}", self::PAID)->assertSessionHasErrors('review');
        $this->assertSame([RequestStatus::Cancelled, 0], [$order->fresh()->status, Payment::count()]);
        $this->order('shop');
        $this->actingAs(User::factory()->admin()->create())->get('/admin/requests?status=cancelled')->assertSee('by the customer');
    }

    public function test_an_unpaid_name_is_free_again_after_two_days(): void
    {
        $this->sell();
        $order = $this->order();

        $this->travel(NamePrice::HOLD_DAYS)->days();
        $this->travel(1)->minutes();
        $this->post("/orders/{$order->id}", self::PAID)->assertSessionHasErrors('review');
        $this->get('/services')->assertSee('did not arrive within 2 days');
        $this->assertSame(RequestStatus::Cancelled, $order->fresh()->status);

        $this->assertSame($order->user_id, $this->order('other', $order->user)->user_id);
        $this->assertSame(RequestStatus::Unpaid, $this->order('shop')->status);
    }

    public function test_names_without_a_price_skip_the_payment(): void
    {
        $this->sell();
        $order = $this->order('my-very-long-name');

        $this->assertSame([RequestStatus::Pending, 0], [$order->status, $order->price]);
        $this->get("/orders/{$order->id}")->assertRedirect('/services');
        $this->actingAs(User::factory()->admin()->create())->post("/admin/requests/{$order->id}/ask-again")->assertSessionHasErrors('review');
        $this->post("/admin/requests/{$order->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame('my-very-long-name', Site::sole()->subdomain);
    }

    public function test_a_new_price_does_not_change_open_orders(): void
    {
        $this->sell();
        $order = $this->order();
        $this->sell(['currency' => 'USD', 'steps' => [4 => 100] + NamePrice::STEPS]);

        $this->get("/orders/{$order->id}")->assertSee("Rs\u{00A0}6,000");
        $this->post("/orders/{$order->id}", self::PAID)->assertSessionHasNoErrors();
        $this->assertSame([600000, 'PKR'], [Payment::sole()->amount, Payment::sole()->currency]);
    }
}
