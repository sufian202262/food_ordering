@extends('frontend.layouts.master')

@section('content')
<section class="fp__breadcrumb" style="background: url({{ asset(config('settings.breadcrumb')) }});">
    <div class="fp__breadcrumb_overlay">
        <div class="container">
            <div class="fp__breadcrumb_text">
                <h1>Invoice</h1>
                <ul></ul>
            </div>
        </div>
    </div>
</section>

<section class="mt_100 xs_mt_70 mb_100 xs_mb_70">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-1">Invoice #{{ $order->invoice_id ?? $order->id }}</h3>
                <div>Date: {{ $order->created_at?->format('d M Y, h:i A') }}</div>
                <div>Status: {{ ucfirst($order->order_status) }}</div>
            </div>
            <div>
                <a href="{{ route('invoice.download', $order) }}" class="common_btn">Download PDF</a>
                <button onclick="window.print()" class="common_btn" style="margin-left:10px;">Print</button>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <h5>Billing To</h5>
                @php($addr = $order->userAddress)
                @if($addr)
                    <div>{{ trim(($addr->first_name.' '.($addr->last_name ?? ''))) }}</div>
                    <div>{{ $addr->address }}</div>
                    <div>{{ $addr->deliveryArea->area_name ?? '' }}</div>
                    <div>{{ $addr->phone }}</div>
                    <div>{{ $addr->email }}</div>
                @else
                    <div>{{ $order->user->name ?? 'Customer' }}</div>
                    <div>{{ $order->address }}</div>
                @endif
            </div>
            <div class="col-md-6 mb-3 text-md-end">
                <h5>Payment</h5>
                <div>Method: {{ $order->payment_method ?? 'N/A' }}</div>
                <div>Transaction: {{ $order->transaction_id ?? 'N/A' }}</div>
                <div>Payment Status: {{ ucfirst($order->payment_status ?? 'pending') }}</div>
            </div>
        </div>

        <div class="table-responsive mt-4">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th class="text-end">Unit Price</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->orderItems as $index => $item)
                        @php($size = $item->product_size ? json_decode($item->product_size, true) : null)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <div>{{ $item->product_name }}</div>
                                @if($size)
                                    <small>Size: {{ $size['name'] ?? '' }}</small>
                                @endif
                            </td>
                            <td class="text-end">{{ currencyPosition($item->unit_price) }}</td>
                            <td class="text-end">{{ $item->qty }}</td>
                            <td class="text-end">{{ currencyPosition($item->unit_price * $item->qty) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Subtotal</th>
                        <th class="text-end">{{ currencyPosition($order->subtotal) }}</th>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">Delivery</th>
                        <th class="text-end">{{ currencyPosition($order->delivery_charge) }}</th>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">Discount</th>
                        <th class="text-end">-{{ currencyPosition($order->discount) }}</th>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">Grand Total</th>
                        <th class="text-end">{{ currencyPosition($order->grand_total) }}</th>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">Paid Amount</th>
                        <th class="text-end">{{ currencyPosition($order->paid_amount ?? 0) }}</th>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">Due Amount</th>
                        @php($computedDue = ($order->due_amount ?? max($order->grand_total - ($order->paid_amount ?? 0), 0)))
                        <th class="text-end">{{ currencyPosition($computedDue) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-4">
            <small>Thank you for your order.</small>
        </div>
    </div>
</section>
@endsection
