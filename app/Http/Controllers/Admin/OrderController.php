<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\FileService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders, private FileService $files) {}

    public function index(Request $request): Response
    {
        $status = $request->input('status', OrderStatus::MenungguVerifikasi->value);
        $request->validate(['status' => ['nullable', Rule::in([...OrderStatus::values(), 'semua'])]]);

        return Inertia::render('admin/Orders', [
            'status' => $status,
            'statuses' => OrderStatus::options(),
            'orders' => Order::query()->with('user:id,name,email', 'product:id,title')
                ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
                ->when($request->filled('q'), fn ($q) => $q->where('invoice_number', 'like', '%'.$request->string('q').'%'))
                ->latest()->paginate(25)->withQueryString()
                ->through(fn (Order $o) => [
                    'id' => $o->id,
                    'invoice_number' => $o->invoice_number,
                    'user' => $o->user->name,
                    'email' => $o->user->email,
                    'product' => $o->product->title,
                    'amount' => $o->amount,
                    'status' => $o->status->value,
                    'status_label' => $o->status->label(),
                    'proof_url' => $this->files->url($o->proof_path),
                    'proof_is_pdf' => $o->proof_path && str_ends_with($o->proof_path, '.pdf'),
                    'created_at' => $o->created_at,
                    'reject_note' => $o->reject_note,
                ]),
        ]);
    }

    public function verify(Request $request, Order $order): RedirectResponse
    {
        $this->orders->verify($request->user(), $order);
        $this->toast('Pembayaran diverifikasi. Akses peserta sudah aktif.');

        return back();
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $note = $request->validate(['note' => ['required', 'string', 'max:2000']], ['note.required' => 'Isi alasan penolakan.'])['note'];
        $this->orders->reject($request->user(), $order, $note);
        $this->toast('Pembayaran ditolak.');

        return back();
    }
}
