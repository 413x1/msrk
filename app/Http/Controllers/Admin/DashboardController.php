<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\ContentStatus;
use App\Enums\OrderStatus;
use App\Enums\PriceStatus;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\Question;
use App\Models\TeacherApplication;
use App\Models\TestSet;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** FR-ADMIN-01: task dashboard. */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/Dashboard', [
            'tasks' => [
                'orders' => Order::where('status', OrderStatus::MenungguVerifikasi)->count(),
                'applications' => TeacherApplication::where('status', ApplicationStatus::Menunggu)->count(),
                'materials' => Material::where('status', ContentStatus::Menunggu)->count(),
                'questions' => Question::where('status', ContentStatus::Menunggu)->count(),
                'testSets' => TestSet::where('status', ContentStatus::Menunggu)->count(),
                'prices' => Product::where('price_status', PriceStatus::Menunggu)->whereNotNull('proposed_price')->count(),
                'failedJobs' => DB::table('failed_jobs')->count(),
            ],
            'latestOrders' => Order::where('status', OrderStatus::MenungguVerifikasi)->with('user:id,name', 'product:id,title')->oldest()->limit(5)->get()
                ->map(fn ($o) => ['id' => $o->id, 'invoice_number' => $o->invoice_number, 'user' => $o->user->name, 'product' => $o->product->title, 'amount' => $o->amount, 'created_at' => $o->created_at]),
        ]);
    }
}
