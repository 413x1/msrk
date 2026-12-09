<?php

namespace App\Support;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class Invoice
{
    public static function pdf(Order $order): string
    {
        $order->loadMissing('user', 'product', 'bankAccount');

        return Pdf::loadView('pdf.invoice', ['order' => $order])->setPaper('a4')->output();
    }
}
