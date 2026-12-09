<?php

namespace App\Http\Controllers\Student;

use App\Enums\AccessCategory;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\ExamCategory;
use App\Models\Product;
use App\Models\TestSet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** FR-JUAL-01: public catalog, visible without login. */
class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $category = $request->integer('kategori') ?: null;

        $products = Product::query()->purchasable()
            ->with('items.item')
            ->latest()
            ->get()
            ->filter(fn (Product $p) => $category === null || $p->isSubscription()
                || $p->items->contains(fn ($i) => $i->item && $i->item->getAttribute('exam_category_id') === $category))
            ->values()
            ->map(fn (Product $p) => $this->productCard($p));

        $free = fn (Builder $q) => $q->where('category', AccessCategory::Gratis->value);

        return Inertia::render('catalog/Index', [
            'categories' => ExamCategory::orderBy('sort_order')->get(['id', 'name']),
            'selectedCategory' => $category,
            'products' => $products,
            'freeCourses' => Course::published()->whereHas('accessCategories', $free)
                ->when($category, fn ($q) => $q->where('exam_category_id', $category))
                ->with('examCategory')->get()
                ->map(fn (Course $c) => ['id' => $c->id, 'title' => $c->title, 'description' => $c->description, 'category' => $c->examCategory->name]),
            'freeTestSets' => TestSet::published()->whereHas('accessCategories', $free)
                ->when($category, fn ($q) => $q->where('exam_category_id', $category))
                ->with('examCategory')->get()
                ->map(fn (TestSet $t) => ['id' => $t->id, 'title' => $t->title, 'type' => $t->type->label(), 'category' => $t->examCategory->name]),
        ]);
    }

    public function show(Product $product): Response
    {
        abort_unless($product->isPurchasable(), 404);
        $product->load('items.item');

        return Inertia::render('catalog/Show', [
            'product' => [
                ...$this->productCard($product),
                'items' => $product->items->filter(fn ($i) => $i->item && $i->item->getAttribute('status') === ContentStatus::Terbit)->map(fn ($i) => [
                    'type' => $i->item_type,
                    'id' => $i->item_id,
                    'title' => $i->item->getAttribute('title'),
                    'description' => $i->item->getAttribute('description'),
                ])->values(),
            ],
            'subscriptionNote' => match ($product->type->value) {
                'monthly' => 'Membuka semua konten berkategori langganan bulanan selama 1 bulan.',
                'yearly' => 'Membuka semua konten berkategori langganan tahunan selama 1 tahun.',
                default => 'Akses selama 1 bulan sejak pembayaran diverifikasi.',
            },
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function productCard(Product $p): array
    {
        return [
            'id' => $p->id,
            'title' => $p->title,
            'description' => $p->description,
            'type' => $p->type->value,
            'type_label' => $p->type->label(),
            'price' => $p->price,
            'item_count' => $p->items->count(),
        ];
    }
}
