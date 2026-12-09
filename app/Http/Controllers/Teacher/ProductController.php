<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\AccessCategory;
use App\Enums\PriceStatus;
use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Product;
use App\Models\TestSet;
use App\Services\ApprovalService;
use App\Support\ContentEditing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Products, bundles and prices (BR-43, BR-44). Subscriptions are admin-only.
 */
class ProductController extends Controller
{
    public function __construct(private ApprovalService $approval) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('teacher/Products', [
            'products' => Product::query()->with('items.item', 'creator:id,name')
                ->when(! $user->isAdmin(), fn ($q) => $q->where('created_by', $user->id))
                ->latest()->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'description' => $p->description,
                    'type' => $p->type->value,
                    'type_label' => $p->type->label(),
                    'price' => $p->price,
                    'proposed_price' => $p->proposed_price,
                    'price_status' => $p->price_status->value,
                    'price_status_label' => $p->price_status->label(),
                    'is_active' => $p->is_active,
                    'creator' => $p->creator->name,
                    'items' => $p->items->map(fn ($i) => ['key' => $i->item_type.':'.$i->item_id, 'title' => $i->item?->getAttribute('title')]),
                ]),
            'types' => collect(ProductType::options())
                ->filter(fn ($t) => $user->isAdmin() || in_array($t['value'], ['single', 'bundle'], true))->values(),
            'itemOptions' => $this->itemOptions($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);
        DB::transaction(function () use ($user, $data) {
            $product = Product::create([
                'type' => $data['type'],
                'title' => $data['title'],
                'description' => ContentEditing::clean($data['description'] ?? null),
                'created_by' => $user->id,
                'is_active' => true,
                'price_status' => PriceStatus::Menunggu,
            ]);
            $this->syncItems($product, $data['items'] ?? []);
            $this->approval->setPrice($user, $product, (int) $data['price']);
        });
        $this->toast($user->isAdmin() ? 'Produk dibuat.' : 'Produk dibuat. Harga berlaku setelah disetujui admin.');

        return back();
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);
        $user = $request->user();
        $data = $this->validated($request, $product);
        DB::transaction(function () use ($user, $product, $data) {
            $product->update([
                'title' => $data['title'],
                'description' => ContentEditing::clean($data['description'] ?? null),
                'is_active' => (bool) ($data['is_active'] ?? $product->is_active),
            ]);
            $this->syncItems($product, $data['items'] ?? []);
            if ((int) $data['price'] !== $product->price) {
                $this->approval->setPrice($user, $product, (int) $data['price']);
            }
        });
        $this->toast('Produk disimpan.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Product $product = null): array
    {
        $user = $request->user();
        $types = $user->isAdmin() ? ProductType::values() : ['single', 'bundle'];
        $data = $request->validate([
            'type' => [$product ? 'nullable' : 'required', Rule::in($types)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'is_active' => ['boolean'],
            'items' => ['array'],
            'items.*' => ['string', 'regex:/^(course|test_set):\d+$/'],
        ]);
        $data['type'] = $product?->type->value ?? $data['type'];

        $items = array_values(array_unique($data['items'] ?? []));
        if (in_array($data['type'], ['monthly', 'yearly'], true)) {
            $data['items'] = []; // subscriptions open content by access category, not by item
        } else {
            if ($data['type'] === 'single' && count($items) !== 1) {
                throw ValidationException::withMessages(['items' => 'Produk satuan berisi tepat satu konten.']);
            }
            if ($data['type'] === 'bundle' && count($items) < 2) {
                throw ValidationException::withMessages(['items' => 'Bundling berisi minimal dua konten.']);
            }
            $allowed = array_column($this->itemOptions($request), 'value');
            if (array_diff($items, $allowed)) {
                // BR-44: teachers only bundle their own test sets.
                throw ValidationException::withMessages(['items' => 'Guru hanya bisa menjual test set miliknya.']);
            }
            $data['items'] = $items;
        }

        return $data;
    }

    /**
     * @param  array<int, string>  $items
     */
    private function syncItems(Product $product, array $items): void
    {
        $product->items()->delete();
        $category = $product->type === ProductType::Bundle ? AccessCategory::Bundling : AccessCategory::Satuan;
        foreach ($items as $key) {
            [$type, $id] = explode(':', $key);
            $product->items()->create(['item_type' => $type, 'item_id' => (int) $id]);
            // The item becomes sellable under this access category (BR-40).
            $model = $type === 'course' ? Course::find($id) : TestSet::find($id);
            $model?->accessCategories()->firstOrCreate(['category' => $category->value]);
        }
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function itemOptions(Request $request): array
    {
        $user = $request->user();
        $options = [];
        if ($user->isAdmin()) {
            foreach (Course::orderBy('title')->get() as $c) {
                $options[] = ['value' => 'course:'.$c->id, 'label' => 'Kursus: '.$c->title];
            }
        }
        foreach (TestSet::query()->when(! $user->isAdmin(), fn ($q) => $q->where('owner_id', $user->id))->orderBy('title')->get() as $t) {
            $options[] = ['value' => 'test_set:'.$t->id, 'label' => $t->type->label().': '.$t->title];
        }

        return $options;
    }
}
