@extends('frontend.layouts.master')

@section('content')
<section class="fp__breadcrumb" style="background: url({{ asset(config('settings.breadcrumb')) }});">
    <div class="fp__breadcrumb_overlay">
        <div class="container">
            <div class="fp__breadcrumb_text">
                <h1>Nagad Payment</h1>
                <ul>
                    <li><a href="{{ url('/') }}">home</a></li>
                    <li><a href="javascript:;">Nagad</a></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="fp__payment_page mt_100 xs_mt_70 mb_100 xs_mb_70">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-3">Pay with Nagad</h4>
                        <p class="text-muted">Send the total amount to the following Nagad number and submit the transaction details.</p>
                        <ul>
                            <li><strong>Nagad Number:</strong> {{ config('gatewaySettings.nagad_number', '01XXXXXXXXX') }}</li>
                            <li><strong>Type:</strong> Personal</li>
                        </ul>

                        <form action="{{ route('nagad.submit') }}" method="POST" class="mt-3">
                            @csrf
                            <div class="form-group mb-3">
                                <label>Your Nagad Number</label>
                                <input type="text" name="nagad_number" class="form-control" placeholder="01XXXXXXXXX">
                            </div>
                            <div class="form-group mb-3">
                                <label>Transaction ID (TrxID)</label>
                                <input type="text" name="trx_id" class="form-control" placeholder="e.g., A1B2C3D4E5">
                            </div>
                            <div class="form-group mb-3">
                                <label>Amount (BDT)</label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="1" value="{{ session('grand_total') }}">
                            </div>
                            <button class="common_btn" type="submit">Submit Payment</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 mt_25">
                <div class="fp__cart_list_footer_button">
                    <h6>Note</h6>
                    <p class="mb-0">Your order will be marked as <strong>pending</strong> until we verify the payment. You will receive a confirmation once verified.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
