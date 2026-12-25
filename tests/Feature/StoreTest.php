<?php

namespace Tests\Feature;

use App\Builder\Document;
use App\Builder\Templates;
use App\Models\Order;
use App\Models\Product;
use App\Models\Site;
use App\Models\SiteEvent;
use App\Models\User;
use App\Notifications\OrderReceived;
use App\Store\Samples;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    private const SHOP = 'https://my-shop.hiringpost.site';

    private User $owner;

    private Site $site;

    private Product $mug;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->owner = User::factory()->create();
        $this->site = $this->owner->sites()->create(['subdomain' => 'my-shop', 'store' => Site::STORE]);
        $this->publish();
        $this->mug = $this->site->products()->create(['name' => 'Mug', 'slug' => 'mug', 'price' => 95000, 'stock' => 5]);
    }

    private function publish(array $document = []): void
    {
        $this->site->published = Document::clean($document + ['pages' => [['title' => 'Home', 'sections' => [['columns' => [['blocks' => [['type' => 'products']]]]]]]]], $this->site->id);
        $this->site->published_at = now();
        $this->site->save();
    }

    private function settings(array $change): void
    {
        $this->site->update(['store' => $change + $this->site->storeSettings()]);
    }

    private function admin(string $path = ''): string
    {
        return "https://hiringpost.site/services/{$this->site->id}/store{$path}";
    }

    private function cart(array $items, string $code = ''): TestResponse
    {
        return $this->postJson(self::SHOP.'/_cart', compact('items', 'code'));
    }

    private function order(array $change = []): TestResponse
    {
        return $this->postJson(self::SHOP.'/_checkout', $change + [
            'items' => [['id' => $this->mug->id, 'choices' => [], 'quantity' => 2]], 'total' => 190000,
            'name' => 'Sana', 'phone' => '0300 1234567', 'address' => 'House 1', 'city' => 'Lahore', 'payment' => 'cod', 'zone' => 'Asia/Karachi',
        ]);
    }

    public function test_visitors_see_products_and_nothing_that_is_hidden(): void
    {
        $this->site->products()->create(['name' => 'Secret bowl', 'slug' => 'secret-bowl', 'price' => 100, 'is_active' => false]);

        $this->get(self::SHOP)->assertOk()->assertSee('Mug')->assertSee("Rs\u{00A0}950")->assertSee('/js/shop.js')->assertDontSee('Secret bowl');
        $this->get(self::SHOP.'/shop')->assertOk()->assertSee('href="/shop/mug"', false)->assertDontSee('Secret bowl');
        $this->get(self::SHOP.'/shop/mug')->assertOk()->assertSee('Add to cart');
        $this->get(self::SHOP.'/shop/secret-bowl')->assertNotFound();
        $this->get(self::SHOP.'/cart')->assertOk()->assertSee('Cash on delivery')->assertDontSee('Bank transfer');

        $this->settings(['open' => false]);
        $this->get(self::SHOP)->assertOk()->assertDontSee('Mug')->assertDontSee('/js/shop.js');
        $this->get(self::SHOP.'/shop')->assertNotFound();
        $this->cart([])->assertNotFound();
        $this->order()->assertNotFound();
    }

    public function test_categories_filter_the_shop(): void
    {
        $kitchen = $this->site->categories()->create(['name' => 'Kitchen', 'slug' => 'kitchen']);
        $light = $this->site->categories()->create(['name' => 'Light', 'slug' => 'light']);
        $this->mug->update(['product_category_id' => $kitchen->id]);
        $this->site->products()->create(['name' => 'Lamp', 'slug' => 'lamp', 'price' => 100, 'product_category_id' => $light->id]);

        $this->get(self::SHOP.'/shop?category=light')->assertSee('Lamp')->assertDontSee('/shop/mug');
        $this->get(self::SHOP.'/shop')->assertSee('Lamp')->assertSee('/shop/mug');
    }

    public function test_the_cart_uses_the_prices_of_the_shop(): void
    {
        $this->settings(['delivery' => 20000, 'free_from' => 400000]);

        $this->cart([['id' => $this->mug->id, 'choices' => [], 'quantity' => 2, 'price' => 1]])
            ->assertOk()->assertJson(['count' => 2, 'total' => 210000])->assertCookieMissing(config('session.cookie'));
        // Only 5 are there, and delivery is free for a large order.
        $answer = $this->cart([['id' => $this->mug->id, 'choices' => [], 'quantity' => 9]])->assertJson(['count' => 5, 'total' => 475000]);
        $this->assertStringContainsString('We changed your cart', $answer->json('html'));
        // Unknown products, wrong types and products of other shops are left out.
        $other = $this->owner->sites()->create(['subdomain' => 'other', 'store' => Site::STORE])->products()->create(['name' => 'Else', 'slug' => 'else', 'price' => 5]);
        $this->cart([['id' => $other->id], ['id' => 999], ['id' => ['x']], 'x', ['id' => $this->mug->id, 'quantity' => 'many']])->assertOk()->assertJson(['count' => 1]);
        $this->postJson(self::SHOP.'/_cart', ['items' => 'x', 'code' => ['x']])->assertOk()->assertJson(['count' => 0, 'total' => 0]);
    }

    public function test_options_have_to_be_chosen(): void
    {
        $this->mug->update(['options' => [['name' => 'Color', 'values' => ['Red', 'Blue']]]]);

        $this->get(self::SHOP.'/shop/mug')->assertSee('Color')->assertSee('value="Blue"', false);
        $this->cart([['id' => $this->mug->id, 'choices' => [], 'quantity' => 1]])->assertJson(['count' => 0]);
        $this->cart([['id' => $this->mug->id, 'choices' => ['Green'], 'quantity' => 1]])->assertJson(['count' => 0]);
        $this->order(['items' => [['id' => $this->mug->id, 'choices' => ['Blue'], 'quantity' => 2]]])->assertCreated();
        $this->assertSame('Blue', Order::sole()->items->sole()->option);
    }

    public function test_a_visitor_orders_and_the_owner_is_told(): void
    {
        $page = $this->order()->assertCreated()->assertCookieMissing(config('session.cookie'))->json('page');

        $order = Order::sole();
        $this->assertSame([1001, 'new', 190000, 190000, 'PKR'], [$order->number, $order->status, $order->subtotal, $order->total, $order->currency]);
        $this->assertSame(3, $this->mug->fresh()->stock);
        $this->assertSame('#1001 for Rs 1,900', SiteEvent::firstWhere('type', 'order')->label);
        $this->app->terminate();
        Notification::assertSentTo($this->owner, OrderReceived::class, fn ($note) => str_contains($note->toMail($this->owner)->actionUrl, "/store/orders/{$order->id}"));

        $this->get(self::SHOP.$page)->assertOk()->assertSee('Thank you, Sana')->assertSee('#1001')->assertSee('noindex', false);
        $this->get(self::SHOP.'/order/'.str_repeat('a', 32))->assertNotFound();
        $this->order(['items' => [['id' => $this->mug->id, 'choices' => [], 'quantity' => 1]], 'total' => 95000])->assertCreated();
        $this->assertSame(1002, Order::latest('id')->first()->number);
    }

    public function test_an_order_that_does_not_fit_is_refused(): void
    {
        $this->order(['phone' => 'abc', 'city' => '', 'payment' => 'transfer', 'email' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['phone', 'city', 'payment', 'email']);
        $this->order(['total' => 100])->assertJsonValidationErrors('cart');
        $this->order(['items' => []])->assertJsonValidationErrors('cart');
        $this->order(['items' => [['id' => $this->mug->id, 'choices' => [], 'quantity' => 6]], 'total' => 570000])->assertJsonValidationErrors('cart');
        $this->order(['website' => 'https://spam.example'])->assertUnprocessable();

        $this->assertSame(0, Order::count());
        $this->assertSame(5, $this->mug->fresh()->stock);
        Notification::assertNothingSent();
    }

    public function test_discount_codes(): void
    {
        $this->actingAs($this->owner)->post($this->admin('/discounts'), ['code' => 'eid10', 'type' => 'percent', 'value' => '10', 'minimum' => '1,000', 'limit' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post($this->admin('/discounts'), ['code' => 'EID10', 'type' => 'percent', 'value' => '120'])->assertSessionHasErrors(['code', 'value']);
        $two = [['id' => $this->mug->id, 'choices' => [], 'quantity' => 2]];

        $this->cart($two, ' eid10 ')->assertJson(['total' => 171000, 'code' => 'EID10']);
        $this->cart([['id' => $this->mug->id, 'choices' => [], 'quantity' => 1]], 'EID10')->assertJson(['total' => 95000, 'code' => '']);
        $this->cart($two, 'NOPE')->assertJson(['total' => 190000, 'code' => '']);

        $this->order(['code' => 'EID10', 'total' => 171000])->assertCreated();
        $this->assertSame([19000, 'EID10'], [Order::sole()->discount, Order::sole()->discount_code]);
        // It works once.
        $this->cart($two, 'EID10')->assertJson(['total' => 190000]);

        $discount = $this->site->discounts()->sole();
        $discount->update(['limit' => null, 'ends_on' => now()->subDays(2)]);
        $this->cart($two, 'EID10')->assertJson(['total' => 190000]);
        $discount->update(['ends_on' => now()->addDay()]);
        $this->cart($two, 'EID10')->assertJson(['total' => 171000]);
        $this->put($this->admin("/discounts/{$discount->id}"));
        $this->cart($two, 'EID10')->assertJson(['total' => 190000]);
        $this->get($this->admin('/discounts'))->assertOk()->assertSee('EID10')->assertSee('Off');
        $this->delete($this->admin("/discounts/{$discount->id}"));
        $this->assertSame(0, $this->site->discounts()->count());
    }

    public function test_the_shop_speaks_the_language_of_the_website(): void
    {
        $this->publish(['settings' => ['language' => 'ur']]);

        $this->get(self::SHOP.'/shop/mug')->assertSee('ٹوکری میں ڈالیں')->assertSee('dir="rtl"', false);
        $this->order(['city' => ''])->assertJsonPath('errors.city.0', 'یہ بھریں۔');

        $words = json_decode(file_get_contents(base_path('lang/ur.json')), true);
        $used = [];
        foreach ([...glob(resource_path('views/site/shop/*.php')), app_path('Store/Checkout.php')] as $file) {
            preg_match_all("/(?:say|__)\('([^']+)'/", file_get_contents($file), $found);
            array_push($used, ...$found[1]);
        }
        $this->assertGreaterThan(40, count($used));
        $this->assertSame([], array_values(array_diff($used, array_keys($words))));
    }

    public function test_the_owner_opens_a_store_once(): void
    {
        $site = $this->owner->sites()->create(['subdomain' => 'fresh']);
        $path = "https://hiringpost.site/services/{$site->id}/store";

        $this->actingAs($this->owner)->get($path)->assertOk()->assertSee('Open my store');
        $this->get("{$path}/orders")->assertRedirect($path);
        $this->post($path, ['currency' => 'XXX'])->assertSessionHasErrors('currency');
        $this->post($path, ['currency' => 'AED', 'samples' => 'bakery'])->assertRedirect($path);
        $this->post($path, ['currency' => 'USD', 'samples' => 'home']);

        $this->assertSame('AED', $site->fresh()->storeSettings()['currency']);
        $this->assertSame(6, $site->products()->count());
        $this->get($path)->assertOk()->assertSee('are samples');
        $this->delete("{$path}/samples");
        $this->assertSame([0, 0], [$site->products()->count(), $site->categories()->count()]);
        foreach (['', '/orders', '/products', '/products/create', '/discounts', '/customers', '/settings'] as $page) {
            $this->get($path.$page)->assertOk();
        }
    }

    public function test_the_owner_manages_products(): void
    {
        $this->actingAs($this->owner)->post($this->admin('/products'), [
            'name' => 'Table lamp', 'price' => '6,500', 'old_price' => '7900.50', 'category' => ' Light ', 'description' => "Warm\nlight", 'stock' => '3', 'is_active' => '1',
            'images' => ['/stock/lamp.webp'], 'options' => [['name' => 'Size', 'values' => 'Small, Large, ,Small'], ['name' => '', 'values' => '']],
        ])->assertSessionHasNoErrors()->assertRedirect($this->admin('/products'));

        $lamp = $this->site->products()->firstWhere('slug', 'table-lamp');
        $this->assertSame([650000, 790050, 3, ['/stock/lamp.webp'], 'Light'], [$lamp->price, $lamp->old_price, $lamp->stock, $lamp->images, $lamp->category->name]);
        $this->assertSame([['name' => 'Size', 'values' => ['Small', 'Large']]], $lamp->options);

        $this->get($this->admin("/products/{$lamp->id}/edit"))->assertOk()->assertSee('7900.50')->assertSee('Small, Large');
        $this->post($this->admin('/products'), ['name' => 'Table lamp', 'price' => '10', 'category' => 'LIGHT'])->assertSessionHasNoErrors();
        $this->assertTrue($this->site->products()->where('slug', 'table-lamp-2')->where('product_category_id', $lamp->product_category_id)->where('is_active', false)->exists());

        $this->post($this->admin('/products'), ['name' => '', 'price' => 'ten', 'stock' => -1, 'images' => ['https://evil.example/x.png'], 'options' => [['name' => 'Size', 'values' => '']]])
            ->assertSessionHasErrors(['name', 'price', 'stock', 'images.0']);
        $this->post($this->admin('/products'), ['name' => 'A', 'price' => '10', 'old_price' => '9'])->assertSessionHasErrors('old_price');
        $this->post($this->admin('/products'), ['name' => 'A', 'price' => '10', 'options' => [['name' => 'Size', 'values' => ' , ']]])->assertSessionHasErrors('options.0');

        $this->put($this->admin("/products/{$lamp->id}"), ['name' => 'Desk lamp', 'price' => '6000'])->assertSessionHasNoErrors();
        $this->assertSame(['Desk lamp', 'table-lamp', false], [$lamp->fresh()->name, $lamp->fresh()->slug, $lamp->fresh()->is_active]);

        $category = $this->site->categories()->sole();
        $this->put($this->admin("/categories/{$category->id}"), ['name' => 'Lamps']);
        $this->assertSame('Lamps', $category->fresh()->name);
        $this->delete($this->admin("/categories/{$category->id}"));
        $this->delete($this->admin("/products/{$lamp->id}"));
        $this->assertSame(2, $this->site->products()->count());
    }

    public function test_the_owner_works_through_orders(): void
    {
        $this->order();
        $this->order(['items' => [['id' => $this->mug->id, 'choices' => [], 'quantity' => 1]], 'total' => 95000, 'name' => 'Sana Khan']);
        $order = Order::first();
        $this->actingAs($this->owner);

        $this->get($this->admin())->assertOk()->assertSee("Rs\u{00A0}2,850")->assertSee('#1002');
        $this->get('https://hiringpost.site/services')->assertSee('2 new orders');
        $this->get($this->admin('/orders?q=%231001'))->assertSee('#1001')->assertDontSee('#1002');
        $this->get($this->admin('/orders?status=sent'))->assertSee('No orders with this status');
        $this->get($this->admin("/orders/{$order->id}"))->assertOk()->assertSee('House 1')->assertSee('wa.me/923001234567')->assertSee('Confirm order')->assertSee('1 other order');
        $this->get($this->admin('/customers'))->assertOk()->assertSee('Sana Khan')->assertSee("Rs\u{00A0}2,850");

        $this->put($this->admin("/orders/{$order->id}"), ['status' => 'cancelled']);
        $this->assertSame(4, $this->mug->fresh()->stock);
        $this->put($this->admin("/orders/{$order->id}"), ['status' => 'confirmed']);
        $this->assertSame(2, $this->mug->fresh()->stock);
        $this->put($this->admin("/orders/{$order->id}"), ['status' => 'delivered']);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->put($this->admin("/orders/{$order->id}"), ['paid' => '0']);
        $this->assertNull($order->fresh()->paid_at);
        $this->put($this->admin("/orders/{$order->id}"), ['status' => 'eaten'])->assertSessionHasErrors('status');
    }

    public function test_settings_change_how_people_pay(): void
    {
        $this->actingAs($this->owner);
        $this->put($this->admin('/settings'), ['open' => 1, 'currency' => 'PKR', 'delivery' => '200'])->assertSessionHasErrors('cod');
        $this->put($this->admin('/settings'), ['open' => 1, 'currency' => 'PKR', 'delivery' => '200', 'free_from' => '5000', 'transfer' => 'Bank 123', 'whatsapp' => '+92 300 1234567', 'note' => 'Two days'])->assertSessionHasNoErrors();
        $this->get($this->admin('/settings'))->assertOk()->assertSee('Bank 123')->assertSee('5000');

        $this->get(self::SHOP.'/shop/mug')->assertSee('Two days')->assertSee('wa.me/923001234567');
        $this->order(['total' => 210000])->assertJsonValidationErrors('payment');
        $page = $this->order(['total' => 210000, 'payment' => 'transfer'])->assertCreated()->json('page');
        $this->get(self::SHOP.$page)->assertSee('Bank 123')->assertSee("Rs\u{00A0}2,100");
        Notification::assertNothingSent();
    }

    public function test_nobody_reaches_the_store_of_someone_else(): void
    {
        $this->order();
        $stranger = User::factory()->create();
        $mine = $stranger->sites()->create(['subdomain' => 'mine', 'store' => Site::STORE]);
        $order = Order::sole();
        $discount = $this->site->discounts()->create(['code' => 'X', 'type' => 'percent', 'value' => 5]);
        $category = $this->site->categories()->create(['name' => 'K', 'slug' => 'k']);
        $this->actingAs($stranger);

        foreach (['', '/orders', '/products', '/customers', '/settings', "/orders/{$order->id}"] as $page) {
            $this->get($this->admin($page))->assertForbidden();
        }
        // The parts of another store do not open through the own website either.
        $own = "https://hiringpost.site/services/{$mine->id}/store";
        $this->get("{$own}/orders/{$order->id}")->assertNotFound();
        $this->get("{$own}/products/{$this->mug->id}/edit")->assertNotFound();
        $this->delete("{$own}/products/{$this->mug->id}")->assertNotFound();
        $this->put("{$own}/discounts/{$discount->id}")->assertNotFound();
        $this->delete("{$own}/categories/{$category->id}")->assertNotFound();
        $this->get("https://mine.hiringpost.site/order/{$order->token}")->assertNotFound();
        auth()->logout();
        $this->get($this->admin())->assertRedirect('https://hiringpost.site/login');
    }

    public function test_store_designs_bring_their_products(): void
    {
        $this->actingAs($this->owner);
        foreach (Templates::all() as $key => $template) {
            $this->assertSame($template['group'] === 'store', Templates::samples($key) !== null, $key);
        }
        foreach (['living', 'beauty', 'gadgets', 'fashion', 'bakery'] as $key) {
            $site = $this->owner->sites()->create(['subdomain' => "store-{$key}"]);
            $path = "https://hiringpost.site/services/{$site->id}";
            $first = Samples::show(Templates::samples($key))->first();
            $this->get("{$path}/builder/template/{$key}")->assertOk()->assertSee($first->name);

            $this->post("{$path}/builder", ['template' => $key])->assertRedirect();
            $this->assertNotNull($site->fresh()->store);
            $this->get("{$path}/builder/canvas")->assertOk()->assertSee($first->name);
            $this->get("{$path}/preview/shop/{$first->slug}")->assertOk()->assertSee('Add to cart')->assertDontSee('data-events', false);

            // Links to categories lead somewhere.
            preg_match_all('~/shop\?category=([a-z0-9-]+)~', json_encode($site->fresh()->draft, JSON_UNESCAPED_SLASHES), $links);
            $this->assertNotEmpty($links[1]);
            $this->assertSame([], array_values(array_diff($links[1], $site->categories()->pluck('slug')->all())), $key);
        }
    }

    public function test_a_picture_of_a_product_cannot_be_deleted(): void
    {
        $image = $this->site->images()->create(['path' => "{$this->site->id}/abc123.webp", 'width' => 10, 'height' => 10]);
        $this->mug->update(['images' => [$image->url()]]);

        $this->actingAs($this->owner)->deleteJson("https://hiringpost.site/services/{$this->site->id}/images/{$image->id}")->assertUnprocessable();
        $this->mug->update(['images' => []]);
        $this->deleteJson("https://hiringpost.site/services/{$this->site->id}/images/{$image->id}")->assertNoContent();
    }

    public function test_amounts(): void
    {
        $this->assertSame([150000, 14950, 0], [Money::parse('1,500'), Money::parse('149.5'), Money::parse('0')]);
        $this->assertSame(['1500', '149.50', ''], [Money::plain(150000), Money::plain(14950), Money::plain(null)]);
        $this->assertSame(["Rs\u{00A0}1,500", '$149.50'], [Money::format(150000, 'PKR'), Money::format(14950, 'USD')]);
    }
}
