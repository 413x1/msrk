@php use App\Support\Format; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Invoice {{ $order->invoice_number }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
    h1 { font-size: 22px; margin: 0 0 4px; }
    .muted { color: #666; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { padding: 8px; border-bottom: 1px solid #ddd; text-align: left; }
    .right { text-align: right; }
    .status { display: inline-block; padding: 2px 8px; border: 1px solid #7C3AED; color: #7C3AED; }
</style>
</head>
<body>
    <h1>MSRK</h1>
    <div class="muted">Invoice {{ $order->invoice_number }}</div>
    <p>
        Kepada: <strong>{{ $order->user->name }}</strong><br>
        {{ $order->user->email }}<br>
        Tanggal pesanan: {{ Format::dateTime($order->created_at) }}<br>
        @if ($order->verified_at)
            Diverifikasi: {{ Format::dateTime($order->verified_at) }}<br>
        @endif
        Status: <span class="status">{{ $order->status->label() }}</span>
    </p>
    <table>
        <thead><tr><th>Produk</th><th>Jenis</th><th class="right">Harga</th></tr></thead>
        <tbody>
            <tr>
                <td>{{ $order->product->title }}</td>
                <td>{{ $order->product->type->label() }}</td>
                <td class="right">{{ Format::rupiah($order->amount) }}</td>
            </tr>
            <tr><th colspan="2" class="right">Total</th><th class="right">{{ Format::rupiah($order->amount) }}</th></tr>
        </tbody>
    </table>
    <p class="muted">Pembayaran melalui transfer ke {{ $order->bankAccount->bank_name }} {{ $order->bankAccount->account_number }} a.n. {{ $order->bankAccount->holder_name }}.</p>
</body>
</html>
