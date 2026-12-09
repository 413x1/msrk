<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Collection<int, Order>  $orders
     */
    public function __construct(private Collection $orders) {}

    /**
     * @return Collection<int, Order>
     */
    public function collection(): Collection
    {
        return $this->orders;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['Invoice', 'Tanggal verifikasi', 'Peserta', 'Email', 'Produk', 'Cara beli', 'Nominal (Rp)'];
    }

    /**
     * @param  Order  $order
     * @return array<int, mixed>
     */
    public function map($order): array
    {
        return [
            $order->invoice_number,
            $order->verified_at?->setTimezone(config('app.timezone'))->format('Y-m-d H:i'),
            $order->user->name,
            $order->user->email,
            $order->product->title,
            $order->product->type->label(),
            $order->amount,
        ];
    }
}
