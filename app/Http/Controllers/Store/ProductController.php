<?php

namespace App\Http\Controllers\Store;

use App\Builder\Document;
use App\Builder\Stock;
use App\Http\Controllers\Controller;
use App\Http\Controllers\SiteImageController;
use App\Models\Activity;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Site;
use App\Models\SiteImage;
use App\Support\Money;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const MAX_PRODUCTS = 1000;

    public function index(Request $request, Site $site): View
    {
        $search = trim((string) $request->query('q'));

        return view('store.products', [
            'site' => $site,
            'search' => $search,
            'currency' => $site->storeSettings()['currency'],
            'samples' => $site->products()->where('is_sample', true)->count(),
            'categories' => $site->categories()->withCount('products')->orderBy('name')->get(),
            'products' => $site->products()->with('category')
                ->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(Site $site): View
    {
        return $this->form($site, new Product);
    }

    public function edit(Site $site, Product $product): View
    {
        return $this->form($site, $product);
    }

    public function store(Request $request, Site $site): RedirectResponse
    {
        if ($site->products()->count() >= self::MAX_PRODUCTS) {
            throw ValidationException::withMessages(['name' => 'Your store has '.self::MAX_PRODUCTS.' products. Delete some you do not sell any more.']);
        }
        $data = $this->validated($request, $site);
        $site->products()->create($data + ['slug' => Product::freeSlug($site, $data['name'])]);
        Activity::record('product.added', $site->user, $site, $data['name']);

        return redirect()->route('store.products.index', $site)->with('status', "“{$data['name']}” is in your store.");
    }

    /** The address of a product stays the same, because people may have shared it. */
    public function update(Request $request, Site $site, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $site) + ['is_sample' => false]);
        Activity::record('product.changed', $site->user, $site, $product->name);

        return redirect()->route('store.products.index', $site)->with('status', "“{$product->name}” is saved.");
    }

    public function destroy(Site $site, Product $product): RedirectResponse
    {
        $product->delete();
        Activity::record('product.deleted', $site->user, $site, $product->name);

        return redirect()->route('store.products.index', $site)->with('status', "“{$product->name}” is deleted.");
    }

    public function renameCategory(Request $request, Site $site, ProductCategory $category): RedirectResponse
    {
        // Every row of the list has its own form, so the message goes to the top of the page.
        $name = Str::squish((string) $request->input('name'));
        if ($name === '' || mb_strlen($name) > 60) {
            return back()->withErrors(['review' => 'A category needs a name with up to 60 letters.']);
        }
        $category->update(['name' => $name]);

        return back()->with('status', 'Saved.');
    }

    public function destroyCategory(Site $site, ProductCategory $category): RedirectResponse
    {
        $category->delete();

        return back()->with('status', "The category “{$category->name}” is gone. Its products are still in your store.");
    }

    private function form(Site $site, Product $product): View
    {
        return view('store.product', [
            'site' => $site,
            'product' => $product,
            'sign' => Money::CURRENCIES[$site->storeSettings()['currency']][0],
            'categories' => $site->categories()->orderBy('name')->pluck('name'),
            'pictures' => [
                'own' => $site->images()->latest('id')->get()->map(SiteImageController::describe(...)),
                'ready' => collect(Stock::pictures())->map(fn (string $label, string $url) => ['url' => $url, 'small' => SiteImage::small($url), 'label' => $label])->values(),
                'upload' => route('builder.images.store', $site),
                'most' => Product::MAX_IMAGES,
            ],
        ]);
    }

    private function validated(Request $request, Site $site): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', ...Money::RULES],
            'old_price' => ['nullable', ...Money::RULES, function (string $field, mixed $value, Closure $fail) use ($request) {
                if (Money::parse($value) <= Money::parse($request->input('price'))) {
                    $fail('The old price must be higher than the price. Leave it empty when there is no offer.');
                }
            }],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:5000'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'images' => ['nullable', 'array', 'max:'.Product::MAX_IMAGES],
            'images.*' => ['string', fn (string $field, string $value, Closure $fail) => Document::isPicture($value, $site->id) || $fail('Choose this picture again.')],
            'options' => ['nullable', 'array', 'max:'.Product::MAX_OPTIONS],
            'options.*.name' => ['nullable', 'string', 'max:40'],
            'options.*.values' => ['nullable', 'string', 'max:600'],
        ], Money::MESSAGES);

        return [
            'name' => $data['name'],
            'price' => Money::parse($data['price']),
            'old_price' => filled($data['old_price'] ?? null) ? Money::parse($data['old_price']) : null,
            'description' => $data['description'] ?? null,
            'stock' => $data['stock'] ?? null,
            'images' => array_values(array_unique($data['images'] ?? [])),
            'options' => $this->options($data['options'] ?? []),
            'is_active' => $request->boolean('is_active'),
            'product_category_id' => $this->category($site, Str::squish($data['category'] ?? '')),
        ];
    }

    /** "Small, Medium, Large" becomes a list. */
    private function options(array $rows): array
    {
        $options = [];
        foreach ($rows as $index => $row) {
            $name = Str::squish($row['name'] ?? '');
            $values = collect(preg_split('/[,،\n]+/u', $row['values'] ?? ''))->map(fn (string $value) => Str::limit(Str::squish($value), 40, ''))
                ->filter(fn (string $value) => $value !== '')->unique()->take(30)->values()->all();
            if ($name === '' && ! $values) {
                continue;
            }
            if ($name === '' || ! $values) {
                throw ValidationException::withMessages(["options.{$index}" => 'Write a name, for example Size, and the choices with commas between them.']);
            }
            $options[] = compact('name', 'values');
        }

        return $options;
    }

    private function category(Site $site, string $name): ?int
    {
        if ($name === '') {
            return null;
        }
        $known = $site->categories()->get()->first(fn (ProductCategory $category) => mb_strtolower($category->name) === mb_strtolower($name));
        if ($known) {
            return $known->id;
        }

        $slug = $base = Str::limit(Str::slug($name), 60, '') ?: 'category';
        for ($number = 2; $site->categories()->where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $site->categories()->create(compact('name', 'slug'))->id;
    }
}
