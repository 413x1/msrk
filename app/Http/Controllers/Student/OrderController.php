<?php

namespace App\Http\Controllers\Student;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\FileService;
use App\Services\OrderService;
use App\Support\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders, private FileService $files) {}

    public function index(Request $request): Response
    {
        return Inertia::render('student/Orders', [
            'orders' => $request->user()->orders()->with('product')->latest()->paginate(20)->through(fn (Order $o) => $this->present($o)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);
        $order = $this->orders->create($request->user(), Product::findOrFail($request->integer('product_id')));
        $this->toast('Pesanan dibuat. Silakan transfer dan unggah bukti dalam 1 jam.');

        return redirect()->route('orders.show', $order);
    }

    public function show(Request $request, Order $order): Response
    {
        $this->authorizeOrder($request, $order);
        $order->load('product', 'bankAccount');

        // Expire lazily so the page never shows an upload form for a stale order.
        if ($order->status === OrderStatus::MenungguBukti && $order->expires_at->isPast()) {
            $order->update(['status' => OrderStatus::Kedaluwarsa]);
        }

        return Inertia::render('student/Order', [
            'order' => [
                ...$this->present($order),
                'bank' => $order->bankAccount->only('bank_name', 'account_number', 'holder_name'),
                'proof_url' => $this->files->url($order->proof_path),
                'server_now' => now()->toIso8601String(),
            ],
        ]);
    }

    public function uploadProof(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.FileService::MAX_KB],
        ], ['proof.max' => 'Ukuran file maksimal 2 MB.']);

        $this->orders->uploadProof($order, $request->file('proof'));
        $this->toast('Bukti transfer terkirim. Admin akan memverifikasi pembayaran Anda.');

        return back();
    }

    public function invoice(Request $request, Order $order): \Illuminate\Http\Response
    {
        $this->authorizeOrder($request, $order);
        abort_unless($order->status === OrderStatus::Diverifikasi, 404);

        return response(Invoice::pdf($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$order->invoice_number.'.pdf"',
        ]);
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Order $o): array
    {
        return [
            'id' => $o->id,
            'invoice_number' => $o->invoice_number,
            'product' => $o->product->title,
            'amount' => $o->amount,
            'status' => $o->status->value,
            'status_label' => $o->status->label(),
            'expires_at' => $o->expires_at,
            'created_at' => $o->created_at,
            'verified_at' => $o->verified_at,
            'reject_note' => $o->reject_note,
        ];
    }
}
