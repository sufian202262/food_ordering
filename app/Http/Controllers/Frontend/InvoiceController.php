<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    public function show(Order $order)
    {
        if (!Auth::check() || Auth::id() !== $order->user_id) {
            abort(403);
        }

        $order->load(['user', 'orderItems', 'userAddress.deliveryArea']);

        return view('frontend.pages.invoice', [
            'order' => $order,
            'isPdf' => false,
        ]);
    }

    public function download(Order $order)
    {
        if (!Auth::check() || Auth::id() !== $order->user_id) {
            abort(403);
        }

        $order->load(['user', 'orderItems', 'userAddress.deliveryArea']);

        if (class_exists('Barryvdh\\DomPDF\\Facade\\Pdf')) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('frontend.pages.invoice', [
                'order' => $order,
                'isPdf' => true,
            ]);

            return $pdf->download('invoice-' . ($order->invoice_id ?? $order->id) . '.pdf');
        }

        return new Response('PDF generator not installed. Please install barryvdh/laravel-dompdf.', 501);
    }
}
